<?php
require_once dirname(__DIR__, 5) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['sell'])) {
        $marketId = $_POST['sell'];

        $sql = "
        SELECT type_id 
        FROM habboworld_marketplace 
        WHERE id = :id 
        AND user_id = :user_id
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id' => $marketId,
            ':user_id' => $userSID
        ]);

        $market = $stmt->fetchColumn();

        if ($market) {
            $sqlMarketPlaceDelete = "
                DELETE FROM habboworld_marketplace 
                WHERE id = :id
            ";
            $stmtMarketPlaceDelete = $pdo->prepare($sqlMarketPlaceDelete);
            $stmtMarketPlaceDelete->execute([
                ':id' => $marketId
            ]);

            $sqlBadgeUpdate = "
                INSERT INTO users_badges (user_id, badge_code) 
                VALUES (:user_id, :badge_code)
            ";
            $stmtBadgeUpdate = $pdo->prepare($sqlBadgeUpdate);
            $stmtBadgeUpdate->execute([
                ':user_id' => $userSID,
                ':badge_code' => $market
            ]);

            $centerManager->addHistory($userSID, 'room', 'Retrait au marché du badge ' . $marketId);

            $response = [
                'type' => "success",
                'message' => "Le badge a bien été retiré du marché !"
            ];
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
