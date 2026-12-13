<?php
require_once dirname(__DIR__, 5) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['contentId']) && !empty($_POST['contentType']) && !empty($_POST['diamonds'])) {
        $contentId = $_POST['contentId'];
        $contentType = $_POST['contentType'];
        $diamonds = $_POST['diamonds'];
        $time = time();

        if ($contentType === "badge") {
            $sql = "
                SELECT ub.id
                FROM users_badges ub
                WHERE ub.badge_code = :badge_code 
                AND ub.user_id = :user_id
                AND EXISTS (
                    SELECT 1
                    FROM habboworld_economy_badges eb
                    WHERE eb.badge_code = ub.badge_code
                )
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':badge_code' => $contentId,
                ':user_id' => $userSID
            ]);

            $badge = $stmt->fetchColumn();

            if ($badge) {
                if (strlen($diamonds) >= 1 && strlen($diamonds) <= 99999999999) {

                    $sqlBadgeDelete = "DELETE FROM users_badges WHERE id = :id";
                    $stmtBadgeDelete = $pdo->prepare($sqlBadgeDelete);
                    $stmtBadgeDelete->execute([
                        ':id' => $badge
                    ]);

                    $userManager->updateCurrency($userSID, '5', $diamonds, false);

                    $sqlAuctionInsert = "
                        INSERT INTO habboworld_auctions (user_id, type, type_id, cost_points, created_at, expire_at) 
                        VALUES (:user_id, :type, :type_id, :cost_points, :created_at, :expire_at)
                    ";
                    $stmtAuctionInsert = $pdo->prepare($sqlAuctionInsert);
                    $stmtAuctionInsert->execute([
                        ':user_id' => $userSID,
                        'type' => "badge",
                        'type_id' => $contentId,
                        ':cost_points' => $diamonds,
                        ':created_at' => $time,
                        ':expire_at' => strtotime('+1 day')
                    ]);

                    $auctionId = $database->getLastInsertId();

                    $centerManager->addHistory($userSID, 'vip', 'Création de l\'enchère de type: 2 id: ' . $contentId . ' enchèreId: ' . $auctionId);

                    $response = [
                        'type' => "success",
                        'message' => "Ton enchère a bien été prise en compte."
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
            $sql = "
                SELECT i.id
                FROM items i
                WHERE i.item_id = :item_id
                AND i.user_id = :user_id
                AND EXISTS (
                    SELECT 1
                    FROM habboworld_economy_rares er
                    WHERE er.item_id = i.item_id
                )
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':item_id' => $contentId,
                ':user_id' => $userSID
            ]);

            $rare = $stmt->fetchColumn();

            if ($rare) {
                if (strlen($diamonds) >= 1 && strlen($diamonds) <= 99999999999) {

                    $sqlRareDelete = "DELETE FROM items WHERE id = :id";
                    $stmtRareDelete = $pdo->prepare($sqlRareDelete);
                    $stmtRareDelete->execute([
                        ':id' => $rare
                    ]);

                    $userManager->updateCurrency($userSID, '5', $diamonds, false);

                    $sqlAuctionInsert = "
                        INSERT INTO habboworld_auctions (user_id, type, type_id, cost_points, created_at, expire_at) 
                        VALUES (:user_id, :type, :type_id, :cost_points, :created_at, :expire_at)
                    ";
                    $stmtAuctionInsert = $pdo->prepare($sqlAuctionInsert);
                    $stmtAuctionInsert->execute([
                        ':user_id' => $userSID,
                        'type' => "item",
                        'type_id' => $contentId,
                        ':cost_points' => $diamonds,
                        ':created_at' => $time,
                        ':expire_at' => strtotime('+1 day')
                    ]);

                    $auctionId = $database->getLastInsertId();

                    $centerManager->addHistory($userSID, 'vip', 'Création de l\'enchère de type: 1 id: ' . $contentId . ' enchèreId: ' . $auctionId);

                    $response = [
                        'type' => "success",
                        'message' => "Ton enchère a bien été prise en compte."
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
