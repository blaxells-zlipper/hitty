<?php
require_once dirname(__DIR__, 2) . '/website/global/global.php';
$rows = [];

if ($userManager->getUserColumn($userSID, 'rank') >= 4) {
    $sqlChatPV = "SELECT * FROM chatlogs_private ORDER BY timestamp DESC";
    $stmtChatPV = $pdo->prepare($sqlChatPV);
    $stmtChatPV->execute();

    $chatPVs = $stmtChatPV->fetchAll(PDO::FETCH_ASSOC);

    foreach ($chatPVs as $chatPV) {
        $userIdE = $securityManager->sanitize($chatPV['user_from_id']);
        $usernameE = $userManager->getUserColumn($chatPV['user_from_id'], 'username');
        $userIdR = $securityManager->sanitize($chatPV['user_to_id']);
        $usernameR = $userManager->getUserColumn($chatPV['user_to_id'], 'username');
        $body = $securityManager->sanitize($chatPV['message']);
        $createdAt = date('d-m-Y à H:i:s', $chatPV['timestamp']);

        $rows[] = [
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
