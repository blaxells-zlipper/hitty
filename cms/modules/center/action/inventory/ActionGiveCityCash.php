<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['username']) && !empty($_POST['citycash'])) {
        $username = $_POST['username'];
        $citycash = $_POST['citycash'];
        $sql = "SELECT id FROM users WHERE username = :username";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['username' => $username]);

        $userId = $stmt->fetchColumn();

        if ($userId) {
            if ($username !== $userManager->getUserColumn($userSID, 'username')) {
                if ($userManager->getUserCurrency($userSID, '12') >= $_POST['citycash']) {
                    $userManager->updateCurrency($userSID, '12', $citycash, false);
                    $userManager->updateCurrency($userId, '12', $citycash, true);

                    $centerManager->addHistory($userSID, 'citycash', 'Envoyé ' . $citycash . ' Citycash\'s à ' . $username . '');

                    $response = [
                        'type' => "success",
                        'message' => "Tu as bien transféré les " . $citycash . " Citycash's."
                    ];
                } else {
                    $response = [
                        'type' => "error",
                        'message' => "Tu ne peux pas envoyer plus de CityCash's que ce que tu as actuellement."
                    ];
                }
            } else {
                $response = [
                    'type' => "error",
                    'message' => "Tu ne peux pas envoyer de CityCash's à toi-même."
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
        'message' => "Tu dois être connecté sur ton compte pour effectuer cela."
    ];
}

echo json_encode($response);
exit;
