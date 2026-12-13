<?php
require_once dirname(__DIR__, 2) . '/website/global/global.php';
$rows = [];

if ($userManager->getUserColumn($userSID, 'rank') >= 4) {
    $sqlChatCM = "SELECT * FROM commandlogs ORDER BY timestamp DESC";
    $stmtChatCM = $pdo->prepare($sqlChatCM);
    $stmtChatCM->execute();

    $chatCMs = $stmtChatCM->fetchAll(PDO::FETCH_ASSOC);

    foreach ($chatCMs as $chatCM) {
        $userId = $securityManager->sanitize($chatCM['user_id']);
        $username = $userManager->getUserColumn($chatCM['user_id'], 'username');
        $command = $securityManager->sanitize($chatCM['command']);
        $parameters = $securityManager->sanitize($chatCM['params']);
        $succes = $securityManager->sanitize($chatCM['succes']);
        $createdAt = date('d-m-Y à H:i:s', $chatCM['timestamp']);

        $rows[] = [
            'username' => "(ID: $userId) $username",
            'command' => $command,
            'parameters' => $parameters,
            'succes' => $succes,
            'date' => $createdAt
        ];
    }
}

header('Content-Type: application/json');
echo json_encode($rows);
exit;
