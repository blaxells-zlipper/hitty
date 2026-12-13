<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['badgeid']) && !empty($_POST['username'])) {
        $badgeCode = $_POST['badgeid'];
        $username = $_POST['username'];

        $sql = "SELECT id FROM users_badges WHERE badge_code = :badge_code AND user_id = :user_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['badge_code' => $badgeCode, 'user_id' => $userSID]);

        $badgeId = $stmt->fetchColumn();

        if ($badgeId) {

            $sqlUsername = "SELECT id FROM users WHERE username = :username";
            $stmtUsername = $pdo->prepare($sqlUsername);
            $stmtUsername->execute(['username' => $username]);

            $userId = $stmtUsername->fetchColumn();

            if ($userId) {
                if ($username !== $userManager->getUserColumn($userSID, 'username')) {
                    $sqlBadge = "UPDATE users_badges SET user_id = :user_id WHERE id = :id";
                    $stmtBadge = $pdo->prepare($sqlBadge);
                    $stmtBadge->execute(['user_id' => $userId, ':id' => $badgeId]);

                    $centerManager->addHistory($userSID, 'citycash', 'Badge: ' . $badgeCode . ' envoyé à ' . $username . '');

                    $response = [
                        'type' => "success",
                        'message' => "Le badge a bien été transféré à " . $username . "."
                    ];
                } else {
                    $response = [
                        'type' => "error",
                        'message' => "Tu ne peux pas transférer des badges à toi-même."
                    ];
                }
            } else {
                $response = [
                    'type' => "error",
                    'message' => "Le joueur " . $username . " est introuvable."
                ];
            }
        } else {
            $response = [
                'type' => "error",
                'message' => "Oops ! Il y a eu un petit problème... Pas de panique, actualise le Center et recommence."
            ];
        }
    } else {
        $response = [
            'type' => "error",
            'message' => "Oops ! Il y a eu un petit problème... Pas de panique, actualise le Center et recommence."
        ];
    }
} else {
    $response = [
        'type' => "error",
        'message' => "Tu dois être connecté sur ton compte pour effectuer cela."
    ];
}

echo json_encode($response);
exit;
