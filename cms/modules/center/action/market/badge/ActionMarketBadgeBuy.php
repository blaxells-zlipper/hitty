<?php
require_once dirname(__DIR__, 5) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['item'])) {
        $marketId = $_POST['item'];
        $sql = "SELECT * FROM habboworld_marketplace WHERE id = :id AND type = 'badge'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $marketId]);
        $markets = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($markets) {
            $totalCost = $markets['cost_points'] * $markets['quantity'];

            if ($userManager->getUserCurrency($userSID, '5') >= $totalCost) {
                if ($userSID !== $markets['user_id']) {
                    $userManager->updateCurrency($userSID, '5', $totalCost, false);

                    $sqlItems = "INSERT INTO users_badges (user_id, badge_code) VALUES (:user_id, :badge_code)";
                    $stmtItems = $pdo->prepare($sqlItems);
                    $stmtItems->execute(['user_id' => $userSID, 'badge_code' => $markets['type_id']]);

                    $centerManager->addHistory($userSID, 'badges', 'Achat du badge id: ' . $markets['type_id'] . ' au marché - Vendeur: ' . $userManager->getUserColumn($markets['user_id'], 'username') . '');

                    $sqlMarket = "DELETE FROM habboworld_marketplace WHERE id = :id";
                    $stmtMarket = $pdo->prepare($sqlMarket);
                    $stmtMarket->execute(['id' => $marketId]);

                    $response = ['type' => "success", 'message' => "Achat effectué avec succès."];
                } else {
                    $response = ['type' => "error", 'message' => "Vous ne pouvez pas acheter ce badge."];
                }
            } else {
                $response = ['type' => "error", 'message' => "Vous n'avez pas assez de Diamants."];
            }
        } else {
            $response = ['type' => "error", 'message' => "Une erreur est survenue."];
        }
    } else {
        $response = ['type' => "error", 'message' => "Une erreur est survenue."];
    }
} else {
    $response = ['type' => "error", 'message' => "Tu dois être connecté sur ton compte pour effectuer cela."];
}

echo json_encode($response);
exit;
