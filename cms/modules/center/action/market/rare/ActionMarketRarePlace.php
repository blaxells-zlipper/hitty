<?php
require_once dirname(__DIR__, 5) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['item']) && !empty($_POST['quantity']) && !empty($_POST['diamants'])) {
        $itemId = $_POST['item'];
        $quantity = $_POST['quantity'];
        $diamonds = $_POST['diamants'];
        $time = time();

        $sql = "SELECT item_id FROM items WHERE item_id = :item_id AND user_id = :user_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['item_id' => $itemId, 'user_id' => $userSID]);

        if ($stmt->rowCount() >= $_POST['quantity'] && $_POST['quantity'] <= 1000) {

            $item = $stmt->fetchColumn();

            if ($item) {
                if (strlen($_POST['diamants']) >= 1 && strlen($_POST['diamants']) <= 6000000) {

                    $sqlUpdateItems = "DELETE FROM items WHERE item_id = :item_id AND user_id = :user_id LIMIT :quantity";
                    $stmtUpdateItems = $pdo->prepare($sqlUpdateItems);
                    $stmtUpdateItems->execute([
                        'item_id' => $itemId,
                        'user_id' => $userSID,
                        'quantity' => $quantity
                    ]);

                    $sqlInsertMarket = "
                        INSERT INTO habboworld_marketplace (user_id, type, type_id, quantity, cost_points, created_at) 
                        VALUES (:user_id, :type, :type_id, :quantity, :cost_points, :created_at)
                    ";

                    $stmtInsertMarket = $pdo->prepare($sqlInsertMarket);
                    $stmtInsertMarket->execute([
                        'user_id' => $userSID,
                        'type' => "item",
                        'type_id' => $itemId,
                        'quantity' => $quantity,
                        'cost_points' => $diamonds,
                        'created_at' => $time
                    ]);

                    $centerManager->addHistory($userSID, 'citycash', 'Aucune information sur la transaction');

                    $response = [
                        'type' => "success",
                        'message' => "Félicitations ! L'objet a bien été placé au marché des diamants. Tu peux visualiser tes ventes en cliquant sur 'Mes ventes'."
                    ];
                } else {
                    $response = [
                        'type' => "error",
                        'message' => "Le prix doit être compris entre minimum 1 et 6000000 diamants maximum."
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
                'message' => "Il faut au minimum un mobilier pour pouvoir le placer au center et jusqu'à 1000 maximum."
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
