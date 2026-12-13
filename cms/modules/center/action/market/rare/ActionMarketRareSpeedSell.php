<?php
require_once dirname(__DIR__, 5) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['item']) && !empty($_POST['quantity'])) {
        $itemId = $_POST['item'];
        $quantity = $_POST['quantity'];

        $sql = "
            SELECT 
                i.item_id, 
                c.cost_points
            FROM items i
            LEFT JOIN catalog_items c ON c.item_ids = i.item_id
            WHERE i.item_id = :item_id AND i.user_id = :user_id
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'item_id' => $itemId,
            'user_id' => $userSID
        ]);


        if ($stmt->rowCount() >= $_POST['quantity'] && $_POST['quantity'] <= 1000) {

            $item = $stmt->fetch();

            if ($item) {

                $diamonds = $item['cost_points'] / 5 * $quantity;

                $sqlDelete = "
                    DELETE FROM items 
                    WHERE id IN (
                        SELECT id 
                        FROM (SELECT id 
                            FROM items 
                            WHERE item_id = :item_id AND user_id = :user_id
                            LIMIT :quantity) AS temp
                    )
                ";
                $stmtDelete = $pdo->prepare($sqlDelete);
                $stmtDelete->execute([
                    ':item_id' => $itemId,
                    ':user_id' => $userSID,
                    ':quantity' => $quantity
                ]);

                $userManager->updateCurrency($userSID, '5', $diamonds, true);

                $centerManager->addHistory($userSID, 'citycash', 'Aucune information sur la transaction');

                $response = [
                    'response' => "success",
                    'message' => "Félicitations ! Ton mobis a bien été vendu en vente rapide pour " . $diamonds . " diamants en " . $quantity . " exemplaires."
                ];
            } else {
                $response = [
                    'response' => "error",
                    'message' => "Le prix doit être compris entre minimum 1 et 6000000 diamants maximum."
                ];
            }
        } else {
            $response = [
                'response' => "error",
                'message' => "Il faut au minimum 1 à 1000 mobiliers maximum pour enclencher la vente rapide !."
            ];
        }
    } else {
        $response = [
            'response' => "error",
            'message' => "Oops ! Il y a eu un petit problème... Pas de panique, actualise le Center et recommence."
        ];
    }
} else {
    $response = [
        'response' => "error",
        'message' => "Tu dois être connecté sur ton compte pour effectuer cela."
    ];
}

echo json_encode($response);
exit;
