<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['roomid']) && !empty($_POST['username'])) {
        $roomId = $_POST['roomid'];
        $username = $_POST['username'];

        $sql = "SELECT id FROM rooms WHERE id = :id AND owner_id = :owner_id";
        $stmtRoom = $pdo->prepare($sql);
        $stmtRoom->execute(['id' => $roomId, 'owner_id' => $userSID]);

        $room = $stmtRoom->fetchColumn();

        if ($room) {
            $sqlUsername = "SELECT id FROM users WHERE username = :username";
            $stmtUsername = $pdo->prepare($sqlUsername);
            $stmtUsername->execute(['username' => $username]);

            $userId = $stmtUsername->fetchColumn();

            if ($userId) {
                if ($username !== $userManager->getUserColumn($userSID, 'username')) {
                    $sqlRoom = "UPDATE rooms r
            LEFT JOIN items i ON r.id = i.room_id
            SET r.owner_id = :userNewId, i.user_id = :userNewId2
            WHERE r.id = :id";

                    $stmtRoomUpdate = $pdo->prepare($sqlRoom);
                    $stmtRoomUpdate->execute([
                        'userNewId' => $userId,
                        'userNewId2' => $userId,
                        'id' => $roomId
                    ]);

                    $centerManager->addHistory($userSID, 'room', 'Transfert appart id:' . $roomId . ' à ' . $username . '');

                    $response = array(
                        'type' => "success",
                        'message' => "Le transfert de ton appart vient d'être effectué avec succès."
                    );
                } else {
                    $response = array(
                        'type' => "error",
                        'message' => "Tu ne peux pas transférer des appartements à toi-même."
                    );
                }
            } else {
                $response = array(
                    'type' => "error",
                    'message' => "Le joueur " . $securityManager->sanitize($username) . " est introuvable."
                );
            }
        } else {
            $response = array(
                'type' => "error",
                'message' => "Oops ! Il y a eu un petit problème... Pas de panique, actualise le Center et recommence."
            );
        }
    } else {
        $response = array(
            'type' => "error",
            'message' => "Oops ! Il y a eu un petit problème... Pas de panique, actualise le Center et recommence."
        );
    }
} else {
    $response = array(
        'type' => "error",
        'message' => "Tu dois être connecté sur ton compte pour effectuer cela."
    );
}

echo json_encode($response);
exit;
