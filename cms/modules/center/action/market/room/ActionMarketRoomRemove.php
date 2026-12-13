<?php
require_once dirname(__DIR__, 5) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['room'] ?? '')) {
        $marketId = $_POST['room'];

        $sql = "SELECT type_id FROM habboworld_marketplace WHERE id = :id AND user_id = :user_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $marketId, 'user_id' => $userSID]);

        $roomId = $stmt->fetchColumn();

        if ($roomId) {
            $sqlRooms = "SELECT * FROM rooms WHERE id = :room_id";
            $stmtRooms = $pdo->prepare($sqlRooms);
            $stmtRooms->execute(['room_id' => $roomId]);
            $room = $stmtRooms->fetch(PDO::FETCH_ASSOC);

            if ($room) {
                $sqlUpdateRoom = "UPDATE rooms SET owner_id = :owner_id WHERE id = :roomId";
                $stmt1 = $pdo->prepare($sqlUpdateRoom);
                $stmt1->execute(['owner_id' => $userSID, 'roomId' => $roomId]);

                $sqlUpdateItems = "UPDATE items SET user_id = :user_id WHERE room_id = :roomId";
                $stmt2 = $pdo->prepare($sqlUpdateItems);
                $stmt2->execute(['user_id' => $userSID, 'roomId' => $roomId]);

                $sqlMarketPlaceDelete = "DELETE FROM habboworld_marketplace WHERE id = :id";
                $stmtMarketPlaceDelete = $pdo->prepare($sqlMarketPlaceDelete);
                $stmtMarketPlaceDelete->execute(['id' => $marketId]);

                $centerManager->addHistory($userSID, 'room', 'Retrait au center appart ' . $roomId);

                $response = [
                    'type' => "success",
                    'message' => "L'appartement a bien été retiré du marché."
                ];
            } else {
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
