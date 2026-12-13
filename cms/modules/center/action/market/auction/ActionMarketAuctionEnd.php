<?php
require_once dirname(__DIR__, 5) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['id']) && !empty($_POST['type'])) {
        $auctionId = $_POST['id'];
        $auctionType = $_POST['type'];

        $sql = "SELECT id, type_id, cost_points FROM habboworld_auctions WHERE id = :id AND expire_at <= :expire_at";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'id' => $auctionId,
            'expire_at' => time()
        ]);

        $auction = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($auction) {
            $sqlBid = "SELECT user_id, bid FROM habboworld_auction_bids WHERE auction_id = :auction_id ORDER BY created_at DESC LIMIT 1";
            $stmtBid = $pdo->prepare($sqlBid);
            $stmtBid->execute(['auction_id' => $auctionId]);

            $lastBidder = $stmtBid->fetch(PDO::FETCH_ASSOC);

            if ($lastBidder !== false) {
                if ($auctionType == 2) {
                    $sqlBadge = "INSERT INTO users_badges (user_id, badge_code) VALUES (:user_id, :badge_code)";
                    $stmtBadge = $pdo->prepare($sqlBadge);
                    $stmtBadge->execute(['user_id' => $lastBidder['user_id'], 'badge_code' => $auction['type_id']]);
                } else {
                    $sqlItem = "INSERT INTO items (user_id, item_id) VALUES (:user_id, :item_id)";
                    $stmtItem = $pdo->prepare($sqlItem);
                    $stmtItem->execute(['user_id' => $lastBidder['user_id'], 'item_id' => $auction['type_id']]);
                }
                $userManager->updateCurrency($userSID, '5', $lastBidder['bid'], true);
            } else {
                if ($auctionType == 2) {
                    $sqlBadge = "INSERT INTO users_badges (user_id, badge_code) VALUES (:user_id, :badge_code)";
                    $stmtBadge = $pdo->prepare($sqlBadge);
                    $stmtBadge->execute(['user_id' => $userSID, 'badge_code' => $auction['type_id']]);
                } else {
                    $sqlItem = "INSERT INTO items (user_id, item_id) VALUES (:user_id, :item_id)";
                    $stmtItem = $pdo->prepare($sqlItem);
                    $stmtItem->execute(['user_id' => $userSID, 'item_id' => $auction['type_id']]);
                }
                $userManager->updateCurrency($userSID, '5', $auction['cost_points'], true);
            }
            
            $sqlDeleteBids = "DELETE FROM habboworld_auction_bids WHERE auction_id = :auction_id";
            $stmtDeleteBids = $pdo->prepare($sqlDeleteBids);
            $stmtDeleteBids->execute([
                'auction_id' => $auctionId
            ]);

            $sqlDeleteAuction = "DELETE FROM habboworld_auctions WHERE id = :auction_id";
            $stmtDeleteAuction = $pdo->prepare($sqlDeleteAuction);
            $stmtDeleteAuction->execute([
                'auction_id' => $auctionId
            ]);

            $response = [
                'type' => "success",
                'message' => "L'action a été effectuée avec succès."
            ];
        } else {
            $response = [
                'type' => "error",
                'message' => "Oops ! Il y a eu un petit problème... Pas de panique, actualisez le Center et recommencez."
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
