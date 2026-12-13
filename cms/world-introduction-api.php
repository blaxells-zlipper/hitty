<?php
require_once __DIR__.'/website/global/global.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit(json_encode(['error' => 'Método no disponible.']));
}
if (!$userManager->checkSessionPlayerId()) {
    http_response_code(401);
    exit(json_encode(['error' => 'Inicia sesión para ver tu progreso.']));
}
$userManager->checkUserAccess();

$tasks = [
    'AvatarLooks' => ['Tu primer atuendo', 'Cambia la apariencia de tu personaje.', 'party'],
    'RoomEntry' => ['Visita otras salas', 'Explora salas del hotel para conocer a otros jugadores.', 'home'],
    'FriendListSize' => ['Amplía tu lista de amigos', 'Agrega a otros jugadores desde la ventana Amigos.', 'party'],
    'RoomDecoFurniCount' => ['Decora tu sala', 'Coloca muebles del baúl en una sala que puedas decorar.', 'catalog'],
    'RespectGiven' => ['Da respeto', 'Abre el perfil de otro jugador y dale respeto.', 'heart'],
    'PetRespectGiver' => ['Cuida a las mascotas', 'Dale respeto a una mascota que encuentres en una sala.', 'horse'],
];
$slots = implode(',', array_fill(0, count($tasks), '?'));
$query = $pdo->prepare("SELECT a.name,a.level,a.progress_needed,a.points,COALESCE(MAX(p.progress),0) AS progress
    FROM achievements a LEFT JOIN users_achievements p ON p.achievement_name=a.name AND p.user_id=?
    WHERE a.name IN ($slots) AND a.level BETWEEN 1 AND 3
    GROUP BY a.name,a.level,a.progress_needed,a.points ORDER BY a.name,a.level");
$query->execute([(int)$userSID, ...array_keys($tasks)]);
$result = [];
foreach ($tasks as $id => [$title, $description, $icon]) {
    $result[$id] = ['title' => $title, 'description' => $description, 'icon' => $icon, 'progress' => 0, 'levels' => []];
}
$points = $complete = $total = 0;
foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $entry) {
    $task = &$result[$entry['name']];
    $progress = max(0, (int)$entry['progress']);
    $required = max(1, (int)$entry['progress_needed']);
    $score = max(0, (int)$entry['points']);
    $done = $progress >= $required;
    $task['progress'] = $progress;
    $task['levels'][] = ['level' => (int)$entry['level'], 'required' => $required, 'points' => $score, 'done' => $done];
    if ($done) { $points += $score; $complete++; }
    $total++;
    unset($task);
}
echo json_encode(['tasks' => array_values(array_filter($result, fn($task) => $task['levels'])), 'points' => $points, 'complete' => $complete, 'total' => $total], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
