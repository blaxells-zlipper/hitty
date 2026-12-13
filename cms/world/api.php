<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/website/global/global.php';
require_once __DIR__ . '/WorldService.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function worldReply(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

try {
    if (!$userManager->checkSessionPlayerId()) worldReply(['error' => 'Inicia sesión para entrar al mundo.'], 401);
    $userId = (int)$_COOKIE['session_player_id'];
    if ($securityManager->isAccountBanned($userId)) worldReply(['error' => 'Tu cuenta está suspendida.'], 403);
    if ((int)$userManager->getHWUserColumn($userId, '2fa_enabled') === 1 && (int)$userManager->getHWUserColumn($userId, 'user_2fa') !== 1)
        worldReply(['error' => 'Completa la verificación en dos pasos.'], 403);
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!isset($_SESSION['world_csrf']) || !hash_equals($_SESSION['world_csrf'], (string)($_POST['csrf'] ?? ''))))
        worldReply(['error' => 'Recarga el mundo e inténtalo de nuevo.'], 403);
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();

    $world = new WorldService($pdo);
    $world->install();
    $action = (string)($_GET['action'] ?? $_POST['action'] ?? 'state');
    if ($action === 'state' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        worldReply($world->state($userId, max(0, (int)($_GET['after'] ?? 0))));
    }
    if ($action === 'chunk' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        worldReply($world->chunk((int)($_GET['cx'] ?? 0), (int)($_GET['cy'] ?? 0)));
    }
    if ($action === 'dungeon' && $_SERVER['REQUEST_METHOD'] === 'GET') worldReply($world->dungeon($userId));
    if ($action === 'palette' && $_SERVER['REQUEST_METHOD'] === 'GET') worldReply($world->catalogue());
    if ($action === 'catalog' && $_SERVER['REQUEST_METHOD'] === 'GET') worldReply($world->searchCatalogue($userId, (string)($_GET['q'] ?? ''), (string)($_GET['category'] ?? ''), (int)($_GET['page'] ?? 0)));
    if ($action === 'inventory' && $_SERVER['REQUEST_METHOD'] === 'GET') worldReply($world->inventory($userId));
    if ($action === 'friends' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $pdo->prepare('SELECT u.id, u.username, u.look, s.x, s.y, s.house_id FROM messenger_friendships f JOIN users u ON u.id = f.user_two_id LEFT JOIN world_sessions s ON s.user_id = u.id AND s.admitted = 1 WHERE f.user_one_id = ? ORDER BY (s.user_id IS NOT NULL) DESC, u.username LIMIT 200');
        $stmt->execute([$userId]);
        $requests = $pdo->prepare('SELECT u.id, u.username, u.look FROM messenger_friendrequests r JOIN users u ON u.id = r.user_from_id WHERE r.user_to_id = ? ORDER BY r.id DESC LIMIT 30');
        $requests->execute([$userId]);
        worldReply(['friends' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'requests' => $requests->fetchAll(PDO::FETCH_ASSOC)]);
    }
    if ($action === 'people' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $query = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 20);
        if (mb_strlen($query) < 2) worldReply(['people' => []]);
        $stmt = $pdo->prepare('SELECT u.id, u.username, u.look, (f.user_two_id IS NOT NULL) AS is_friend, (r.user_to_id IS NOT NULL) AS requested FROM users u LEFT JOIN messenger_friendships f ON f.user_one_id = ? AND f.user_two_id = u.id LEFT JOIN messenger_friendrequests r ON r.user_from_id = ? AND r.user_to_id = u.id WHERE u.id <> ? AND u.username LIKE ? ORDER BY u.username LIMIT 20');
        $stmt->execute([$userId, $userId, $userId, '%' . addcslashes($query, '%_\\') . '%']);
        worldReply(['people' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') worldReply(['error' => 'Método no permitido.'], 405);
    $result = match ($action) {
        'move' => $world->move($userId, (int)($_POST['dx'] ?? 0), (int)($_POST['dy'] ?? 0)),
        'claim' => $world->claim($userId, (int)($_POST['x'] ?? 0), (int)($_POST['y'] ?? 0)),
        'enter' => $world->enter($userId, (int)($_POST['houseId'] ?? 0)),
        'exit' => $world->leaveHouse($userId),
        'enter-dungeon' => $world->enterDungeon($userId, (int)($_POST['x'] ?? 0), (int)($_POST['y'] ?? 0)),
        'exit-dungeon' => $world->leaveDungeon($userId),
        'toggle-home' => $world->toggleHome($userId),
        'chat' => $world->chat($userId, (string)($_POST['message'] ?? '')),
        'buy' => $world->buy($userId, (int)($_POST['itemId'] ?? 0)),
        'place-item' => $world->placeItem($userId, (int)($_POST['itemId'] ?? 0), (int)($_POST['x'] ?? 0), (int)($_POST['y'] ?? 0), (int)($_POST['rotation'] ?? 0)),
        'pickup-item' => $world->pickUpItem($userId, (int)($_POST['placedId'] ?? 0)),
        'leave' => (function () use ($world, $userId) { $world->leave($userId); return ['left' => true]; })(),
        default => throw new DomainException('Acción desconocida.'),
    };
    worldReply($result);
} catch (DomainException $e) {
    worldReply(['error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    error_log('World API: ' . $e);
    worldReply(['error' => 'No se pudo conectar con el mundo.'], 500);
}
