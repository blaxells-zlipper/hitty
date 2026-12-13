<?php
require_once dirname(__DIR__, 2) . '/website/global/global.php';
$rows = [];

if ($userManager->getUserColumn($userSID, 'rank') >= 4) {
    $sqlChat = "SELECT * FROM chatlogs_room ORDER BY timestamp DESC";
    $stmtChat = $pdo->prepare($sqlChat);
    $stmtChat->execute();

    $chats = $stmtChat->fetchAll(PDO::FETCH_ASSOC);
    $rows = [];

    foreach ($chats as $chat) {
        $roomId = $securityManager->sanitize($chat['room_id']);
        $userIdE = $securityManager->sanitize($chat['user_from_id']);
        $usernameE = $userManager->getUserColumn($chat['user_from_id'], 'username');
        $userIdR = $securityManager->sanitize($chat['user_to_id']);
        $usernameR = $userManager->getUserColumn($chat['user_to_id'], 'username');
        $body = $securityManager->sanitize($chat['message']);
        $createdAt = date('d-m-Y à H:i:s', $chat['timestamp']);

        $rows[] = [
            'roomId' => "$roomId",
            'from' => "(ID: $userIdE) $usernameE",
            'to' => "(ID: $userIdR) $usernameR",
            'message' => $body,
            'date' => $createdAt
        ];
    }
}

header('Content-Type: application/json');
echo json_encode($rows);
exit;
