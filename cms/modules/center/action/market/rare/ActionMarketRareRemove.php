<?php
require_once dirname(__DIR__, 5) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['sell'])) {
        $sell = $_POST['sell'];

        $sqlCheckSell = "
            SELECT quantity, type_id 
            FROM habboworld_marketplace 
            WHERE id = :id AND user_id = :user_id
        ";
        $stmtCheckSell = $pdo->prepare($sqlCheckSell);
        $stmtCheckSell->execute([
            'id' => $sell,
            'user_id' => $userSID
        ]);

        $itemData = $stmtCheckSell->fetch();

        if ($itemData) {
            $quantity = $itemData['quantity'];
            $itemId = $itemData['type_id'];

            $sqlDeleteSell = "DELETE FROM habboworld_marketplace WHERE id = :id";
            $stmtDeleteSell = $pdo->prepare($sqlDeleteSell);
            $stmtDeleteSell->execute([
                'id' => $sell
            ]);

            for ($i = 0; $i < $quantity; $i++) {
                $sqlAddItem = "
                    INSERT INTO items (user_id, item_id) 
                    VALUES (:user_id, :item_id)
                ";
                $stmtAddItem = $pdo->prepare($sqlAddItem);
                $stmtAddItem->execute([
                    'user_id' => $userSID,
                    'item_id' => $itemId
                ]);
            }

            $centerManager->addHistory($userSID, 'citycash', 'Retrait de l\'objet avec ID ' . $itemId . ' du marché.');

            $response = [
                'reponse' => "success",
                'message' => "L'objet a bien été retiré du marché et réintégré à ton inventaire."
            ];
        } else {
            $response = [
                'reponse' => "error",
                'message' => "L'objet n'est pas trouvé ou il n'est pas en vente."
            ];
        }
    } else {
        $response = [
            'reponse' => "error",
            'message' => "Oops ! Il y a eu un petit problème... Pas de panique, actualise le Center et recommence."
        ];
    }
} else {
    $response = [
        'reponse' => "error",
        'message' => "Tu dois être connecté sur ton compte pour effectuer cela."
    ];
}

echo json_encode($response);
exit;
