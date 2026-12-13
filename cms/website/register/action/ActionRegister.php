<?php
require_once dirname(__DIR__, 2) . '/global/global.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function finishRegistration(bool $success, string $message, int $status = 200): never
{
    http_response_code($status);
    echo json_encode(['success' => $success, 'response' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    finishRegistration(false, 'Abre el formulario para crear tu personaje.', 405);
}
if ($userManager->checkSessionPlayerId()) {
    finishRegistration(false, 'Ya has iniciado sesión.', 409);
}

$field = static fn(string $name): string => is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
$username = trim($field('username'));
$password = $field('password');
$gender = strtoupper(trim($field('gender')));
if (!preg_match('/\A[a-zA-Z0-9_.-]{3,15}\z/', $username)) {
    finishRegistration(false, 'Usa entre 3 y 15 letras, números, puntos o guiones para el nombre.', 422);
}
if (strlen($password) > 72 || str_contains($password, "\0")) {
    finishRegistration(false, 'La contraseña no puede superar 72 bytes ni contener caracteres nulos.', 422);
}
if (preg_match_all('/\p{Ll}/u', $password) < 5) {
    finishRegistration(false, 'Usa al menos cinco letras minúsculas en la contraseña.', 422);
}
if ($password !== $field('repassword')) {
    finishRegistration(false, 'Las contraseñas no coinciden.', 422);
}
if ($gender !== 'M' && $gender !== 'F') {
    finishRegistration(false, 'Selecciona un género válido.', 422);
}

$findUser = $pdo->prepare('SELECT id FROM users WHERE username = ?');
$findUser->execute([$username]);
if ($findUser->fetchColumn()) {
    finishRegistration(false, 'Este nombre de usuario ya está registrado.', 409);
}

require_once dirname(__DIR__, 3) . '/world/engine/RpgIdentity.php';
$now = time();
$ip = $securityManager->getRealIpAddr();
$look = $gender === 'F'
    ? 'hr-893-45.hd-600-1.ch-665-64.lg-700-64.sh-725-64'
    : 'hr-115-42.hd-195-19.ch-3030-82.lg-275-1408.fa-1201.ca-1804-64';

try {
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $session = bin2hex(random_bytes(16));
    $pdo->beginTransaction();

    $account = $pdo->prepare(
        "INSERT INTO users (username, `password`, gender, look, motto, account_created, last_online, ip_current, ip_register, credits, `rank`, disabled)
         VALUES (?, ?, ?, ?, '¡Hola, soy nuevo en el hotel!', ?, ?, ?, ?, 1000000, 1, 0)"
    );
    $account->execute([$username, $hash, $gender, $look, $now, $now, $ip, $ip]);
    $id = (int)$pdo->lastInsertId();
    RpgIdentity::pending($pdo, $id);

    $currency = $pdo->prepare('INSERT INTO users_currency (user_id, type, amount) VALUES (?, ?, ?)');
    foreach ([5 => 5000, 0 => 10000, 720 => 0] as $type => $amount) {
        $currency->execute([$id, $type, $amount]);
    }

    $club = $pdo->prepare(
        "INSERT INTO users_subscriptions (user_id, subscription_type, timestamp_start, duration, active)
         VALUES (?, 'HABBO_CLUB', ?, 2147483647, 1)"
    );
    $club->execute([$id, $now]);
    $cityClub = $pdo->prepare('INSERT INTO habboworld_cityclub (user_id, created_at, expire_at) VALUES (?, ?, 2147483647)');
    $cityClub->execute([$id, $now]);

    $profile = $pdo->prepare('INSERT INTO habboworld_users (user_id, user_cookie, 2fa_enabled) VALUES (?, ?, 0)');
    $profile->execute([$id, $session]);
    $pdo->commit();
} catch (Throwable $failure) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($failure instanceof PDOException && ($failure->errorInfo[1] ?? null) === 1062) {
        $findUser->execute([$username]);
        if ($findUser->fetchColumn()) {
            finishRegistration(false, 'Este nombre de usuario ya está registrado.', 409);
        }
    }
    error_log('Hitty registration: ' . get_class($failure) . ' (' . $failure->getCode() . ')');
    finishRegistration(false, 'No pudimos crear tu personaje en este momento. Vuelve a intentarlo.', 500);
}

$options = ['expires' => $now + 86400 * 30, 'path' => '/', 'secure' => hittyRequestScheme() === 'https',
            'httponly' => true, 'samesite' => 'Lax'];
setcookie('session_player_id', (string)$id, $options);
setcookie('user_cookie', $session, $options);
finishRegistration(true, '¡Tu personaje está listo!');
