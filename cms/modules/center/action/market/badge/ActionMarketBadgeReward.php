<?php
require_once dirname(__DIR__, 5) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['sell'])) {
        $marketId = $_POST['sell'];

        $sql = "SELECT cost_points FROM habboworld_marketplace WHERE id = :id AND user_id = :user_id AND type = 'badge' AND buy = :buy";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'id' => $marketId,
            'user_id' => $userSID,
            'buy' => "1"
        ]);

        $market = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($market) {
            $userManager->updateCurrency($userSID, '5', $market['cost_points'], true);

            $sqlDelete = "DELETE FROM habboworld_marketplace WHERE id = :id";
            $stmtDelete = $pdo->prepare($sqlDelete);
            $stmtDelete->execute([
                'id' => $marketId
            ]);

            $response = [
                'reponse' => "success",
                'message' => "Félicitations ! Tu as terminé ta vente, tu as reçu ton gain dans ton porte monnaie."
            ];
        } else {
            $response = [
                'reponse' => "error",
                'message' => "Oops ! Il y a eu un petit problème... Pas de panique, actualisez le Center et recommencez."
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
