<?php
require_once dirname(__DIR__, 5) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['id']) && !empty($_POST['type']) && !empty($_POST['diamonds'])) {
        $auctionId = $_POST['id'];
        $type = $_POST['type'];
        $diamonds = $_POST['diamonds'];
        if ($type == 1) {
            $sql = "SELECT * FROM habboworld_auctions WHERE id = :id AND type = 'item'";
        } else {
            $sql = "SELECT * FROM habboworld_auctions WHERE id = :id AND type = 'badge'";
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $auctionId]);
        $auctions = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($auctions) {
            if ($userManager->getUserCurrency($userSID, '5') >= $auctions['cost_points'] + 1000) {
                if ($userSID !== $auctions['user_id']) {
                    if (time() <= $auctions['expire_at']) {
                        $userManager->updateCurrency($userSID, '5', $diamonds, false);
                        if ($type === 1) {
                            $centerManager->addHistory($userSID, 'vip', 'J\'ai enchéris l\'objet vendu par ' . $userManager->getUserColumn($auctions['user_id'], 'username') . ' de l\'objet: (' . $centerManager->getItemName($auctions['type_id'], 'public_name') . ') pour un montant de: ' . $diamonds . '');
                        } else {
                            $centerManager->addHistory($userSID, 'vip', 'J\'ai enchéris l\'objet vendu par ' . $userManager->getUserColumn($auctions['user_id'], 'username') . ' de l\'objet: (' . $auctions['type_id'] . ') pour un montant de: ' . $diamonds . '');
                        }
                        $sqlAuctionBid = "INSERT INTO habboworld_auction_bids (user_id, auction_id, bid, created_at) VALUES (:user_id, :auction_id, :bid, :created_at)";
                        $stmtBid = $pdo->prepare($sqlAuctionBid);
                        $stmtBid->execute(['user_id' => $userSID, 'auction_id' => $auctions['id'], 'bid' => $diamonds, 'created_at' => time()]);
                        $sqlAuction = "UPDATE habboworld_auctions SET cost_points = :cost_points WHERE id = :id";
                        $stmtAuction = $pdo->prepare($sqlAuction);
                        $stmtAuction->execute(['cost_points' => $diamonds, 'id' => $auctionId]);

                        $response = ['type' => "success", 'message' => "Vous avez enchéri avec succès."];
                    } else {
                        $response = ['type' => "error", 'message' => "Vous ne pouvez plus enchérir."];
                    }
                } else {
                    $response = ['type' => "error", 'message' => "Vous ne pouvez pas enchérir."];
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
