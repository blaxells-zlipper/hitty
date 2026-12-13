<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['id'])) {
        $id = $_POST['id'];

        $sql = "SELECT * FROM habboworld_craftings WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $crafting = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($crafting) {
            $ingredients = json_decode($crafting['recipe'], true)['ingredients'];
            $errors = [];

            foreach ($ingredients as $ingredient) {
                if ($ingredient !== null) {
                    $checkSql = "SELECT COUNT(*) as count FROM items WHERE user_id = :user_id AND item_id = :item_id";
                    $checkStmt = $pdo->prepare($checkSql);
                    $checkStmt->execute([
                        'user_id' => $userSID,
                        'item_id' => $ingredient['item_id']
                    ]);
                    $userItem = $checkStmt->fetch(PDO::FETCH_ASSOC);

                    if (!$userItem || $userItem['count'] < $ingredient['quantity']) {
                        $errors = "Oops ! Tu n'as pas tous les ingrédients qui sont demandés, ils doivent être présents dans ton inventaire de mobilier !";
                    }
                }
            }

            if (!empty($errors)) {
                $response = ['type' => "error", 'message' => "Oops ! Tu n'as pas tous les ingrédients qui sont demandés, ils doivent être présents dans ton inventaire de mobilier !"];
            } else {
                foreach ($ingredients as $ingredient) {
                    if ($ingredient !== null) {
                        $deleteSql = "DELETE FROM items WHERE user_id = :user_id AND item_id = :item_id LIMIT :quantity";
                        $deleteStmt = $pdo->prepare($deleteSql);
                        $deleteStmt->bindValue(':user_id', $userSID, PDO::PARAM_INT);
                        $deleteStmt->bindValue(':item_id', $ingredient['item_id'], PDO::PARAM_INT);
                        $deleteStmt->bindValue(':quantity', $ingredient['quantity'], PDO::PARAM_INT);
                        $deleteStmt->execute();
                    }
                }

                $newItemId = $crafting['item_id'];
                $insertSql = "INSERT INTO items (user_id, item_id) VALUES (:user_id, :item_id)";
                $insertStmt = $pdo->prepare($insertSql);
                $insertStmt->execute([
                    'user_id' => $userSID,
                    'item_id' => $newItemId
                ]);

                $response = ['type' => "success", 'message' => "La transformation a réussi, le rare est ajouté à ton compte !"];
            }
        } else {
            $response = ['type' => "error", 'message' => "Erreur lors de l'activation."];
        }
    } else {
        $response = ['type' => "error", 'message' => "Merci de remplir tous les champs."];
    }
} else {
    $response = ['type' => "error", 'message' => "Tu dois être connecté sur ton compte pour effectuer cela."];
}

echo json_encode($response);
exit;
