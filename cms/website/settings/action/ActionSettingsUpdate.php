<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkUserAccess()) {
    $settingsMap = [
        "ignore_invites" => "block_friendrequests",
        "mask_friends" => "mask_friends",
        "mention" => "hide_mention",
        "mail_notif" => "newsletter",
        "allow_follow" => "block_following",
        "NoAlert" => "block_alerts",
        "allow_messages_not_friends" => "allow_messages_not_friends",
    ];

    $userMap = [
        "hide_online" => "online",
    ];

    $hwUserMap = [
        "website_theme" => "theme",
    ];

    if (!empty($_POST['action'])) {
        $action = $_POST['action'];

        if (isset($settingsMap[$action])) {
            $column = $settingsMap[$action];
            $stmt = $pdo->prepare("SELECT `$column` FROM users_settings WHERE user_id = :user_id LIMIT 1");
            $stmt->execute([':user_id' => $userSID]);
            $currentState = (int) $stmt->fetchColumn();
            $newState = $currentState == 1 ? 0 : 1;
            $update = $pdo->prepare("UPDATE users_settings SET `$column` = :newState WHERE user_id = :user_id");
            $update->execute([
                ':newState' => $newState,
                ':user_id' => $userSID
            ]);
        } elseif (isset($userMap[$action])) {
            $column = $userMap[$action];
            $stmt = $pdo->prepare("SELECT `$column` FROM users WHERE id = :user_id LIMIT 1");
            $stmt->execute([':user_id' => $userSID]);
            $currentState = (int) $stmt->fetchColumn();
            $newState = $currentState == 1 ? 0 : 1;
            $update = $pdo->prepare("UPDATE users SET `$column` = :newState WHERE id = :user_id");
            $update->execute([
                ':newState' => $newState,
                ':user_id' => $userSID
            ]);
        } elseif (isset($hwUserMap[$action])) {
            $column = $hwUserMap[$action];
            $stmt = $pdo->prepare("SELECT `$column` FROM habboworld_users WHERE user_id = :user_id LIMIT 1");
            $stmt->execute([':user_id' => $userSID]);
            $currentState = (int) $stmt->fetchColumn();
            $newState = $currentState == 1 ? 0 : 1;
            $update = $pdo->prepare("UPDATE habboworld_users SET `$column` = :newState WHERE user_id = :user_id");
            $update->execute([
                ':newState' => $newState,
                ':user_id' => $userSID
            ]);
        } else {
            echo json_encode(['error' => 'Action inconnue']);
            exit;
        }

        $response = ['message' => "", 'state' => $newState, 'type' => "ok"];
    }
}

echo json_encode($response);
exit;
