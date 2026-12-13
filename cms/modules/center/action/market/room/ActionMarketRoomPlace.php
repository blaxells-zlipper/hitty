<?php
require_once dirname(__DIR__, 5) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['roomid']) && !empty($_POST['diamants'])) {
        $roomId = $_POST['roomid'];
        $diamonds = $_POST['diamants'];
        $time = time();

        $sql = "SELECT id FROM rooms WHERE id = :id AND owner_id = :owner_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id' => $roomId,
            ':owner_id' => $userSID
        ]);

        $room = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($room) {
            if (strlen($_POST['diamants']) >= 1 && strlen($_POST['diamants']) <= 999999) {
                $sqlInsertMarket = "
                    INSERT INTO habboworld_marketplace (user_id, type_id, type, quantity, cost_points, created_at)
                    VALUES (:user_id, :type_id, :type, :quantity, :cost_points, :created_at)
                ";
                $stmtInsertMarket = $pdo->prepare($sqlInsertMarket);
                $stmtInsertMarket->execute([
                    ':user_id' => $userSID,
                    ':type_id' => $roomId,
                    ':type' => "room",
                    ':quantity' => 1,
                    ':cost_points' => $diamonds,
                    ':created_at' => $time
                ]);

                $sqlUpdateRoom = "UPDATE rooms SET owner_id = 0 WHERE id = :roomId";
                $stmt1 = $pdo->prepare($sqlUpdateRoom);
                $stmt1->execute(['roomId' => $roomId]);

                $sqlUpdateItems = "UPDATE items SET user_id = 0 WHERE room_id = :roomId";
                $stmt2 = $pdo->prepare($sqlUpdateItems);
                $stmt2->execute(['roomId' => $roomId]);

                $centerManager->addHistory($userSID, 'room', 'Proposition vente d\'appart id:' . $roomId);

                $response = [
                    'type' => "success",
                    'message' => "Ton appartement a bien été placé au marché des diamants."
                ];
            } else {
                $response = [
                    'type' => "error",
                    'message' => "Le prix doit être compris entre minimum 1 et 999999 diamants maximum."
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
