<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';
header('Content-Type: application/json');

$response = ['count' => 0];

if ($userManager->checkUserAccess()) {
    $sql = "SELECT COUNT(*) as count FROM habboworld_notifications WHERE user_id = :user_id AND view = :view";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['user_id' => $userSID, 'view' => "0"]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    $response = ['count' => $result['count'] ?? 0];
}

echo json_encode($response);
exit;
