<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';

$rares = [];
$badges = [];
$raresFamily = [];
$owners = [];
$objectId = [];
$type = [];
$badgeJson = [];
$page = [];
$topOwnerId = [];

$objectType = "...";
$objectTitle = "...";
$objectName = "...";
$objectDesc = "...";
$objectPrice = "...";
$objectQuantity = "...";
$objectExemplary = "...";
$objectImage = "...";
$totalEconomyWeight = "...";
$objectPriceDivi = "...";

$auctionId = "...";
$objectRemaining = "...";
$objectMarketPrice = "...";

if (!empty($_GET['id']) && !empty($_GET['type']) && !empty($_GET['page'])) {
    $objectId = $securityManager->sanitize($_GET['id']);
    $type = $_GET['type'];
    $page = $_GET['page'];

    if ($type === "rare" && $page === "values") {
        $sql = "SELECT e.*, 
                    ci.limited_stack, 
                    (SELECT cost_points FROM catalog_items WHERE item_ids = e.item_id LIMIT 1) AS rarePrice,
                    (SELECT COUNT(*) FROM items i WHERE i.item_id = e.item_id) AS totalInCirculation,
                    (SELECT user_id FROM items i WHERE i.item_id = e.item_id 
                        GROUP BY user_id ORDER BY COUNT(*) DESC LIMIT 1) AS topOwner,
                    ib.public_name
                FROM habboworld_economy_rares e
                LEFT JOIN catalog_items ci ON ci.item_ids = e.item_id
                JOIN items_base ib ON ib.id = e.item_id
                WHERE e.item_id = :item_id
                LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':item_id' => $objectId]);

        $rares = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($rares) {
            $objectType = strtolower($rares['type']);
            $objectTitle = $centerManager->getItemName($objectId, 'public_name');
            $objectName = $centerManager->getItemName($objectId, 'item_name');
            $objectImage = "https://cdm.habboworld.be/dcr/hof_furni/icon/" . str_replace(['.', '-', '*'], ['_', '_', '_'], $objectName) . "_icon.png";
            $objectPrice = $contextManager->formatNumber($rares['rarePrice']);
            $objectQuantity = $rares['limited_stack'];
            $objectExemplary = $rares['totalInCirculation'];
            $topOwnerId = $rares['topOwner'];

            $sqlFamily = "SELECT ib.*, e.type
            FROM items_base ib
            JOIN habboworld_economy_rares e ON ib.id = e.item_id
            WHERE ib.id != :item_id AND ib.public_name LIKE :public_name OR ib.item_name LIKE :item_name
            ORDER BY ib.id DESC LIMIT 6";

            $stmtFamily = $pdo->prepare($sqlFamily);
            $stmtFamily->execute([
                ':item_id' => $objectId,
                'public_name' => "%" . $objectTitle . "%",
                'item_name' => "%" . $objectName . "%"
            ]);

            $raresFamily = $stmtFamily->fetchAll(PDO::FETCH_ASSOC);

            $sqlOwners = "SELECT user_id, COUNT(id) AS quantity
                    FROM items
                    WHERE item_id = :item_id
                    GROUP BY user_id
                    ORDER BY quantity DESC";
            $stmtOwners = $pdo->prepare($sqlOwners);
            $stmtOwners->execute(['item_id' => $objectId]);
            $owners = $stmtOwners->fetchAll(PDO::FETCH_ASSOC);
        }
    } elseif ($type === "rare" && $page === "inventory") {
        $sql = "
            SELECT 
    i.*, 
    ci.limited_stack, 
    (SELECT COUNT(*) FROM items i2 WHERE i2.item_id = i.item_id) AS totalInCirculation,
    (SELECT cost_points FROM catalog_items WHERE item_ids = i.item_id LIMIT 1) AS rarePrice,
    ((SELECT COUNT(*) FROM items i2 WHERE i2.item_id = i.item_id) * (SELECT cost_points FROM catalog_items WHERE item_ids = i.item_id LIMIT 1)) AS totalEconomyWeight,
    (SELECT user_id FROM items i2 WHERE i2.item_id = i.item_id 
        GROUP BY user_id ORDER BY COUNT(*) DESC LIMIT 1) AS topOwner,
    ib.public_name,
    (SELECT type FROM habboworld_economy_rares her WHERE her.item_id = i.item_id LIMIT 1) AS type
FROM items i
LEFT JOIN catalog_items ci ON ci.item_ids = i.item_id
LEFT JOIN items_base ib ON ib.id = i.item_id
WHERE i.item_id = :item_id
LIMIT 1;
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':item_id' => $objectId]);

        $rares = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($rares) {
            $objectType = strtolower($rares['type']);
            $objectTitle = $centerManager->getItemName($objectId, 'public_name');
            $objectName = $centerManager->getItemName($objectId, 'item_name');
            $objectImage = "https://cdm.habboworld.be/dcr/hof_furni/icon/" . str_replace(['.', '-', '*'], ['_', '_', '_'], $objectName) . "_icon.png";
            $objectPrice = $contextManager->formatNumber($rares['rarePrice']);
            $objectPriceDivi = $rares['rarePrice'] / 5;
            $objectQuantity = $rares['limited_stack'];
            $objectExemplary = $rares['totalInCirculation'];
            $topOwnerId = $rares['topOwner'];
            $totalEconomyWeight = $rares['totalEconomyWeight'];

            $sqlFamily = "SELECT ib.*, e.type
    FROM items_base ib
    JOIN habboworld_economy_rares e ON ib.id = e.item_id
    WHERE ib.id != :item_id AND (ib.public_name LIKE :public_name OR ib.item_name LIKE :item_name)
    ORDER BY ib.id DESC LIMIT 6";

            $sqlOwners = "SELECT user_id, COUNT(id) AS quantity
                FROM items
                WHERE item_id = :item_id
                GROUP BY user_id
                ORDER BY quantity DESC";
            $stmtOwners = $pdo->prepare($sqlOwners);
            $stmtOwners->execute([':item_id' => $objectId]);
            $owners = $stmtOwners->fetchAll(PDO::FETCH_ASSOC);
        }
    } elseif ($type === "badge" && $page === "inventory") {
        $sql = "
    SELECT 
        ub.*, 
        (SELECT COUNT(*) FROM users_badges u WHERE u.badge_code = ub.badge_code) AS totalInCirculation,
        (SELECT cost_points FROM habboworld_economy_badges e WHERE e.badge_code = ub.badge_code LIMIT 1) AS badgePrice,
        (SELECT cost_points FROM habboworld_economy_badges e WHERE e.badge_code = ub.badge_code LIMIT 1) * (SELECT COUNT(*) FROM users_badges u WHERE u.badge_code = ub.badge_code) AS totalEconomyWeight,
        (SELECT limited_stack FROM habboworld_economy_badges e WHERE e.badge_code = ub.badge_code LIMIT 1) AS limited_stack
    FROM users_badges ub
    WHERE ub.badge_code = :badgeCode AND ub.user_id = :user_id
    LIMIT 1
";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['badgeCode' => $objectId, 'user_id' => $userSID]);

        $badges = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($badges) {
            $objectType = "ba";
            $badgeJson = $centerManager->getBadgesData();
            $objectName = $badges['badge_code'];
            $objectTitle = $badgeJson[$objectName]["name"];
            $objectDesc = $badgeJson[$objectName]["desc"];
            $objectImage = "https://cdm.habboworld.be/c_images/album1584/" . $objectName . ".gif";
            $objectPrice = $contextManager->formatNumber($badges['badgePrice']);
            $objectPriceDivi = $badges['badgePrice'] / 5;
            $objectQuantity = $badges['limited_stack'];
            $objectExemplary = $badges['totalInCirculation'];
            $totalEconomyWeight = $badges['totalEconomyWeight'];

            $sqlOwners = "SELECT user_id, COUNT(id) AS quantity
                    FROM users_badges
                    WHERE badge_code = :badge_code
                    GROUP BY user_id
                    ORDER BY quantity DESC";
            $stmtOwners = $pdo->prepare($sqlOwners);
            $stmtOwners->execute(['badge_code' => $objectId]);
            $owners = $stmtOwners->fetchAll(PDO::FETCH_ASSOC);
        }
    } elseif ($type === "badge" && $page === "values") {
        $sql = "SELECT e.*, 
        (SELECT COUNT(*) FROM users_badges u WHERE u.badge_code = e.badge_code) AS totalInCirculation,
        (SELECT e.cost_points * COUNT(*) FROM users_badges u WHERE u.badge_code = e.badge_code) AS totalEconomyWeight
        FROM habboworld_economy_badges e 
        WHERE e.badge_code = :badge_code 
        LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['badge_code' => $objectId]);

        $badges = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($badges) {
            $objectType = "ba";
            $badgeJson = $centerManager->getBadgesData();
            $objectName = $badges['badge_code'];
            $objectTitle = $badgeJson[$objectName]["name"];
            $objectDesc = $badgeJson[$objectName]["desc"];
            $objectImage = "https://cdm.habboworld.be/c_images/album1584/" . $objectName . ".gif";
            $objectPrice = $contextManager->formatNumber($badges['cost_points']);
            $objectQuantity = $badges['limited_stack'];
            $objectExemplary = $badges['totalInCirculation'];
            $totalEconomyWeight = $badges['totalEconomyWeight'];

            $sqlOwners = "SELECT user_id, COUNT(id) AS quantity
                    FROM users_badges
                    WHERE badge_code = :badge_code
                    GROUP BY user_id
                    ORDER BY quantity DESC";
            $stmtOwners = $pdo->prepare($sqlOwners);
            $stmtOwners->execute(['badge_code' => $objectId]);
            $owners = $stmtOwners->fetchAll(PDO::FETCH_ASSOC);
        }
    } elseif ($type === "rare" && $page === "market" && !empty($_GET['venteId'])) {
        $marketId = $_GET['venteId'];
        $sql = "SELECT e.*, 
       ci.limited_stack, 
       (SELECT cost_points FROM catalog_items WHERE item_ids = e.type_id LIMIT 1) AS rarePrice,
       (SELECT COUNT(*) FROM items i WHERE i.item_id = e.type_id) AS totalInCirculation,
       (SELECT user_id FROM items i WHERE i.item_id = e.type_id 
        GROUP BY user_id ORDER BY COUNT(*) DESC LIMIT 1) AS topOwner,
       ib.public_name,
       (SELECT type FROM habboworld_economy_rares WHERE item_id = e.type_id LIMIT 1) AS type,
       ((SELECT COUNT(*) FROM items i WHERE i.item_id = e.type_id) 
       * (SELECT cost_points FROM catalog_items WHERE item_ids = e.type_id LIMIT 1)) AS totalEconomyWeight
FROM habboworld_marketplace e
LEFT JOIN catalog_items ci ON ci.item_ids = e.type_id
JOIN items_base ib ON ib.id = e.type_id
WHERE e.id = :marketId
AND e.type = 'item'
LIMIT 1;
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['marketId' => $marketId]);

        $rares = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($rares) {
            $objectType = strtolower($rares['type']);
            $objectTitle = $centerManager->getItemName($objectId, 'public_name');
            $objectName = $centerManager->getItemName($objectId, 'item_name');
            $objectImage = "https://cdm.habboworld.be/dcr/hof_furni/icon/" . str_replace(['.', '-', '*'], ['_', '_', '_'], $objectName) . "_icon.png";
            $objectPrice = $contextManager->formatNumber($rares['rarePrice']);
            $objectMarketPrice = number_format($rares['cost_points'], 0, ',', ' ');
            $objectQuantity = $rares['limited_stack'];
            $objectExemplary = $rares['totalInCirculation'];
            $topOwnerId = $rares['topOwner'];
            $totalEconomyWeight = $rares['totalEconomyWeight'];

            $sqlFamily = "SELECT ib.*, e.type
            FROM items_base ib
            JOIN habboworld_economy_rares e ON ib.id = e.item_id
            WHERE ib.id != :item_id AND ib.public_name LIKE :public_name OR ib.item_name LIKE :item_name
            ORDER BY ib.id DESC LIMIT 6";

            $stmtFamily = $pdo->prepare($sqlFamily);
            $stmtFamily->execute([
                ':item_id' => $objectId,
                'public_name' => "%" . $objectTitle . "%",
                'item_name' => "%" . $objectName . "%"
            ]);

            $raresFamily = $stmtFamily->fetchAll(PDO::FETCH_ASSOC);

            $sqlOwners = "SELECT user_id, COUNT(id) AS quantity
                    FROM items
                    WHERE item_id = :item_id
                    GROUP BY user_id
                    ORDER BY quantity DESC";
            $stmtOwners = $pdo->prepare($sqlOwners);
            $stmtOwners->execute(['item_id' => $objectId]);
            $owners = $stmtOwners->fetchAll(PDO::FETCH_ASSOC);
        }
    } elseif ($type === "badge" && $page === "market" && !empty($_GET['venteId'])) {
        $marketId = $_GET['venteId'];
        $sql = "SELECT e.*, 
        (SELECT COUNT(*) FROM users_badges u WHERE u.badge_code = e.type_id) AS totalInCirculation,
        (SELECT e.cost_points * COUNT(*) FROM users_badges u WHERE u.badge_code = e.type_id) AS totalEconomyWeight,
        (SELECT b.limited_stack FROM habboworld_economy_badges b WHERE b.badge_code = e.type_id LIMIT 1) AS limited_stack,
        (SELECT cost_points FROM habboworld_economy_badges WHERE badge_code = e.type_id LIMIT 1) AS badgePrice
        FROM habboworld_marketplace e 
        WHERE e.id = :marketId AND e.type = 'badge'
        LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['marketId' => $marketId]);

        $badges = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($badges) {
            $objectType = "ba";
            $badgeJson = $centerManager->getBadgesData();
            $objectName = $badges['type_id'];
            $objectTitle = $badgeJson[$objectName]["name"];
            $objectDesc = $badgeJson[$objectName]["desc"];
            $objectImage = "https://cdm.habboworld.be/c_images/album1584/" . $objectName . ".gif";
            $objectPrice = $contextManager->formatNumber($badges['badgePrice']);
            $objectMarketPrice = number_format($badges['cost_points'], 0, ',', ' ');
            $objectQuantity = $badges['limited_stack'];
            $objectExemplary = $badges['totalInCirculation'];
            $totalEconomyWeight = $badges['totalEconomyWeight'];

            $sqlOwners = "SELECT user_id, COUNT(id) AS quantity
                    FROM users_badges
                    WHERE badge_code = :badge_code
                    GROUP BY user_id
                    ORDER BY quantity DESC";
            $stmtOwners = $pdo->prepare($sqlOwners);
            $stmtOwners->execute(['badge_code' => $objectId]);
            $owners = $stmtOwners->fetchAll(PDO::FETCH_ASSOC);
        }
    } elseif ($type === "room" && $page === "market" && !empty($_GET['venteId'])) {
        $marketId = $_GET['venteId'];
        $sql = "SELECT 
            m.*, 
            (SELECT name FROM rooms WHERE id = m.type_id) AS roomName, 
            (SELECT SUM(c.cost_points) 
             FROM items i 
             JOIN catalog_items c ON FIND_IN_SET(i.item_id, c.item_ids) 
             WHERE i.room_id = m.type_id) AS roomPrice
        FROM habboworld_marketplace m 
        WHERE m.id = :marketId 
        AND m.type = 'room' 
        LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['marketId' => $marketId]);

        $rooms = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($rooms) {
            $objectType = "ba";
            $objectId = $rooms['type_id'];
            $objectTitle = $rooms['roomName'];
            $objectImage = "https://cdm.habboworld.be/assets/camera/thumbnail/{$objectId}.png";
            $objectPrice = $contextManager->formatNumber($rooms['roomPrice']);
            $objectMarketPrice = number_format($rooms['cost_points'], 0, ',', ' ');
        }
    } elseif ($type === "rare" && $page === "auction" && !empty($_GET['auctionId'])) {
        $auctionId = $_GET['auctionId'];
        $sql = "SELECT 
            ha.*, 
            (SELECT ci.cost_points FROM catalog_items ci WHERE ci.id = ha.type_id) AS ecoPrice,
            (SELECT ci.limited_stack FROM catalog_items ci WHERE ci.id = ha.type_id) AS limited_stack,
            (SELECT COUNT(*) FROM items i WHERE i.item_id = ha.type_id) AS totalInCirculation,
            (SELECT hal.bid FROM habboworld_auction_bids hal WHERE hal.auction_id = ha.id ORDER BY hal.bid DESC LIMIT 1) AS topOwner,
            (
                SELECT i.user_id 
                FROM items i 
                WHERE i.item_id = ha.type_id 
                GROUP BY i.user_id 
                ORDER BY COUNT(i.item_id) DESC 
                LIMIT 1
            ) AS topOwner
        FROM habboworld_auctions ha
        WHERE ha.id = :auctionId AND ha.type = 'item'
        LIMIT 1;
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['auctionId' => $auctionId]);

        $auctions = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($auctions) {
            $objectType = "ve";
            $objectTitle = $centerManager->getItemName($objectId, 'public_name');
            $objectName = $centerManager->getItemName($objectId, 'item_name');
            $objectImage = "https://cdm.habboworld.be/dcr/hof_furni/icon/" . str_replace(['.', '-', '*'], ['_', '_', '_'], $objectName) . "_icon.png";
            $objectId = $auctions['type_id'];
            $objectQuantity = $auctions['limited_stack'];
            $objectExemplary = $auctions['totalInCirculation'];
            $objectRemaining = $contextManager->timeRemaining($auctions['expire_at']);
            $objectMarketPrice = $auctions['cost_points'];
            $objectPrice = $contextManager->formatNumber($auctions['ecoPrice']);
            $topOwnerId = $auctions['topOwner'];
        }
    } elseif ($type === "badge" && $page === "auction" && !empty($_GET['auctionId'])) {
        $auctionId = $_GET['auctionId'];
        $sql = "SELECT 
            ha.*, 
            (SELECT ba.cost_points FROM habboworld_economy_badges ba WHERE ba.badge_code = ha.type_id) AS ecoPrice,
            (SELECT ba.limited_stack FROM habboworld_economy_badges ba WHERE ba.badge_code = ha.type_id) AS limited_stack,
            (SELECT COUNT(*) FROM users_badges ub WHERE ub.badge_code = ha.type_id) AS totalInCirculation,
            (SELECT hal.bid FROM habboworld_auction_bids hal WHERE hal.auction_id = ha.id ORDER BY hal.bid DESC LIMIT 1) AS topOwner,
            (
                SELECT ub.user_id 
                FROM users_badges ub 
                WHERE ub.badge_code = ha.type_id 
                GROUP BY ub.user_id 
                ORDER BY COUNT(ub.badge_code) DESC 
                LIMIT 1
            ) AS topOwner
        FROM habboworld_auctions ha
        WHERE ha.id = :auctionId AND ha.type = 'badge'
        LIMIT 1;
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['auctionId' => $auctionId]);

        $auctions = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($auctions) {
            $objectType = "ba";
            $badgeJson = $centerManager->getBadgesData();
            $objectName = $auctions['type_id'];
            $objectTitle = $badgeJson[$objectName]["name"];
            $objectDesc = $badgeJson[$objectName]["desc"];
            $objectImage = "https://cdm.habboworld.be/c_images/album1584/" . $objectName . ".gif";
            $auctionId = $auctions['id'];
            $objectId = $auctions['type_id'];
            $objectQuantity = $auctions['limited_stack'];
            $objectExemplary = $auctions['totalInCirculation'];
            $objectRemaining = $contextManager->timeRemaining($auctions['expire_at']);
            $objectMarketPrice = $auctions['cost_points'];
            $objectPrice = $contextManager->formatNumber($auctions['ecoPrice']);
            $topOwnerId = $auctions['topOwner'];
        }
    } elseif ($type === "room" && $page === "inventory") {
        $sql = "SELECT 
            r.*, 
            IFNULL(SUM(ci.cost_points), 0) AS roomPrice
        FROM 
            rooms r
        LEFT JOIN 
            items i ON i.room_id = r.id
        LEFT JOIN 
            habboworld_economy_rares hr ON i.item_id = hr.item_id
        LEFT JOIN 
            catalog_items ci ON FIND_IN_SET(i.item_id, ci.item_ids)
        WHERE 
            r.owner_id = :owner_id 
            AND r.id = :roomId
        GROUP BY 
            r.id 
        ORDER BY 
            r.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['owner_id' => $userSID, 'roomId' => $objectId]);

        $rooms = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($rooms) {
            $objectType = "ba";
            $objectId = $rooms['id'];
            $objectTitle = $rooms['name'];
            $objectImage = "https://cdm.habboworld.be/assets/camera/thumbnail/{$objectId}.png";
            $objectPrice = $rooms['roomPrice'];
        }
    }
}
?>
<div class="moduleCenterPopupObject">
    <div class="JavaScriptData moduleCenterPopupObjectId"><?= $objectId; ?></div>
    <div class="JavaScriptData moduleCenterPopupObjectType"><?= $type; ?></div>

    <div class="moduleCenterPopupObjectLeft">
        <div class="moduleCenterPopupObjectBubble">
            <div class="moduleCenterPopupObjectBubbleTitleBox">
                <div class="moduleCenterPopupObjectBubbleTypeRounder"><img src="<?= SITE_URL; ?>/assets/img/center/<?= $objectType; ?>.png" /></div>
                <div class="moduleCenterPopupObjectBubbleText"><?= $objectTitle; ?></div>
            </div>
            <div class="moduleCenterPopupObjectBubbleImageBox<?= $badgeJson ? 'Badge' : ''; ?>"><img src="<?= $objectImage; ?>" /></div>
            <?= $badges ? '<div style="margin: 5%; text-align:center; font-size: 14px;">' . $objectDesc . '</div>' : ''; ?>
        </div>

        <?php if ($topOwnerId) : ?>
            <div class="moduleCenterPopupObjectBubbleMonopoly">
                <div class="moduleCenterPopupObjectBubbleMonopolyAvatar">
                    <img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=<?= $topOwnerId ? $userManager->getUserColumn($topOwnerId, 'look') : ''; ?>&direction=2&head_direction=2&action=&gesture=&headonly=1">
                </div>
                <span class="moduleCenterPopupObjectBubbleMonopolyText">Monopole: <?= $topOwnerId ? $userManager->getUserColumn($topOwnerId, 'username') : ''; ?></span>
            </div>
        <?php endif; ?>
        <?php if ($type !== "room") : ?>
            <div class="moduleCenterPopupObjectBubbleInformation">
                <div class="moduleCenterPopupObjectBubbleInformationText">
                    <?= $objectExemplary; ?> exemplaires en circulation et ne dépassera jamais <?= $objectQuantity; ?> exemplaires.
                </div>
            </div>
        <?php endif; ?>
    </div>
    <div class="moduleCenterPopupObjectRight">
        <div class="moduleCenterPopupObjectRightContainer">
            <?php if ($page === "market" && $userManager->checkUserAccess()) : ?>
                <div class="JavaScriptData moduleCenterPopupVenteId"><?= $marketId; ?></div>
                <div class="moduleCenterPopupObjectAuctionBigButton objectMarketBuyButton">
                    <div class="moduleCenterPopupObjectAuctionBigButtonHeigh">
                        <div class="moduleCenterPopupObjectAuctionBigButtonIcon"></div>
                        <div class="moduleCenterPopupObjectAuctionBigButtonTitle">Marché Troc</div>
                    </div>
                    <div class="moduleCenterPopupObjectAuctionBigButtonDown">
                        <div class="moduleCenterPopupObjectAuctionBigButtonPrice">Acheter: <?= $objectMarketPrice; ?></div>
                        <div class="moduleCenterPopupObjectBannerDiamondIcon"></div>
                    </div>
                </div>
                <?php if ($type === "room" && $userManager->checkUserAccess()) : ?>
                    <div data-id="<?= $objectId; ?>" class="moduleCenterPopupObjectVisitRoom">
                        Visiter l'appartement
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($page === "auction") : ?>
                <div class="JavaScriptData moduleCenterPopupAuctionId"><?= $auctionId; ?></div>
                <div class="moduleCenterPopupObjectAuctionBubble">
                    <div class="moduleCenterPopupObjectAuctionBubbleContainer">
                        <div class="moduleCenterPopupObjectAuctionBubbleBoxTitle">
                            <div class="moduleCenterPopupObjectAuctionBubbleBoxTitleIcon"></div>
                            <span class="moduleCenterPopupObjectAuctionBubbleBoxTitleText">Enchère</span>
                        </div>
                        <div class="moduleCenterPopupObjectAuctionBubbleBoxPrice">

                            <div class="moduleCenterPopupObjectAuctionButtonDiamonds">
                                <div class="moduleCenterPopupObjectAuctionButtonDiamondsIcon"></div>
                                <span class="moduleCenterPopupObjectAuctionButtonDiamondsText">Dernier prix: <?= $objectMarketPrice; ?></span>
                            </div>

                            <div class="moduleCenterPopupObjectAuctionButtonTime">
                                <div class="moduleCenterPopupObjectAuctionButtonTimeIcon"></div>
                                <span class="moduleCenterPopupObjectAuctionButtonTimeText">6 heures</span>
                            </div>
                        </div>

                        <div class="moduleCenterPopupObjectAuctionBubbleBoxBuy">
                            <input class="moduleCenterPopupObjectInput objectAuctionBidPrice" type="number" value="<?= $objectMarketPrice + 1000; ?>" placeholder="Diamants">
                            <div class="moduleCenterPopupObjectButton objectAuctionBidButton">
                                <span class="moduleCenterPopupObjectButtonText">Enchérir</span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($page === "inventory") : ?>
                <div>
                    <div class="moduleCenterPopupObjectTitleBox">
                        <span class="moduleCenterPopupObjectTitle">Vendre au marché</span>
                    </div>
                    <div class="moduleCenterPopupObjectInputs">
                        <input class="moduleCenterPopupObjectInput objectMarketPrice" type="number" placeholder="Diamants">
                        <?php if ($type === "rare") : ?>
                            <input class="moduleCenterPopupObjectInput objectMarketQuantity" type="number" placeholder="Quantité">
                        <?php endif; ?>
                        <div class="moduleCenterPopupObjectButton objectMarketButton">
                            <span class="moduleCenterPopupObjectButtonText">Placer</span>
                        </div>
                    </div>
                </div>
                <?php if ($type === "rare") : ?>
                    <div>
                        <div class="moduleCenterPopupObjectTitleBox">
                            <span class="moduleCenterPopupObjectTitle">Vente rapide</span>
                        </div>
                        <div class="moduleCenterPopupObjectInputs">
                            <input class="moduleCenterPopupObjectInput objectSpeedPrice" disabled value="<?= $objectPriceDivi; ?> diamants">
                            <input class="moduleCenterPopupObjectInput objectSpeedQuantity" type="number" placeholder="Quantité">
                            <div class="moduleCenterPopupObjectButton objectSpeedButton">
                                <span class="moduleCenterPopupObjectButtonText">Vendre</span>
                            </div>
                        </div>
                    </div>
                <?php else : ?>
                    <div class="moduleCenterPopupObjectTitleBox">
                        <span class="moduleCenterPopupObjectTitle">Transférer à un joueur</span>
                    </div>
                    <div class="moduleCenterPopupObjectInputs">
                        <input class="moduleCenterPopupObjectInput objectTransferUsername" type="text" placeholder="À qui envoyer ?">
                        <div class="moduleCenterPopupObjectButton objectTransferButton">
                            <span class="moduleCenterPopupObjectButtonText">Transférer</span>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if ($type !== "room") : ?>
                    <div>
                        <div class="moduleCenterPopupObjectTitleBox">
                            <span class="moduleCenterPopupObjectTitle">Mise aux enchères</span>
                        </div>
                        <div class="moduleCenterPopupObjectInputs">
                            <input class="moduleCenterPopupObjectInput objectAuctionPrice" type="number" placeholder="Prix de départ (diamants)">
                            <div class="moduleCenterPopupObjectButton objectAuctionButton">
                                <span class="moduleCenterPopupObjectButtonText">Placer</span>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <div class="moduleCenterPopupObjectBannerValue">
                <div class="moduleCenterPopupObjectBannerValueLeftBox">
                    <span class="moduleCenterPopupObjectBannerValueLeft">Valeur éco</span>
                </div>
                <div class="moduleCenterPopupObjectBannerValueRightBox">
                    <div class="moduleCenterPopupObjectBannerValueRight">
                        <div class="moduleCenterPopupObjectBannerDiamondIcon"></div>
                        <span class="moduleCenterPopupObjectBannerValueTextLeft"><?= $objectPrice; ?></span>
                    </div>
                </div>
            </div>

            <?php if ($badges || $page === "market" || $page === "inventory" && $type !== "room") : ?>
                <div>
                    <div class="moduleCenterPopupObjectTitleBox">
                        <span class="moduleCenterPopupObjectTitle">Poids dans l'économie</span>
                    </div>
                    <div class="moduleCenterPopupObjectEconomyContainer">
                        <div class="moduleCenterPopupObjectEconomyBox">
                            <span class="moduleCenterPopupObjectEconomyBoxtext">
                                Valent <?= $contextManager->formatNumber($totalEconomyWeight); ?> au total
                            </span>
                        </div>
                        <div class="moduleCenterPopupObjectEconomyBox">
                            <span class="moduleCenterPopupObjectEconomyBoxtext">
                                Valeur indisponible </span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($raresFamily) : ?>
                <div>
                    <div class="moduleCenterPopupObjectTitleBox">
                        <span class="moduleCenterPopupObjectTitle">Rares de la même famille</span>
                    </div>
                    <div class="moduleCenterPopupObjectFamilyContainer">
                        <?php foreach ($raresFamily as $rares) : ?>
                            <div class="moduleCenterPopupObjectFamilyBubble">
                                <div class="moduleCenterPopupObjectFamilyIcon">
                                    <img src="<?= SITE_URL; ?>/assets/img/center/<?= $rares['type']; ?>.png" />
                                </div>
                                <img alt="<?= $rares['public_name']; ?>" src="https://cdm.habboworld.be/dcr/hof_furni/icon/<?= str_replace(['.', '-', '*'], ['_', '_', '_'], $rares['item_name']); ?>_icon.png" />
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($owners) : ?>
                <div>
                    <div class="moduleCenterPopupObjectTitleBox">
                        <span class="moduleCenterPopupObjectTitle">Grands propriétaires</span>
                    </div>
                    <div class="moduleCenterPopupObjectOwnerBody">
                        <?php foreach ($owners as $owner) : ?>
                            <div data-id="<?= $userManager->getUserColumn($owner['user_id'], 'username'); ?>" class="moduleCenterPopupObjectOwnerContainer">
                                <div class="moduleCenterPopupObjectOwnerBubble">
                                    <div class="moduleCenterPopupObjectOwnerAvatar">
                                        <img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=<?= $userManager->getUserColumn($owner['user_id'], 'look'); ?>&direction=2&head_direction=2&action=&gesture=&headonly=1">
                                    </div>
                                    <div class="moduleCenterPopupObjectBubbleOwner"><?= $userManager->getUserColumn($owner['user_id'], 'username'); ?></div>
                                </div>
                                <div class="moduleCenterPopupObjectBubbleNumber">
                                    x<?= $owner['quantity']; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
    import('<?= ContextManager::fileTime('/modules/center/popup/object/module-center-popup-object.js'); ?>').then((obj) => new obj.ModuleCenterPopupObject());
</script>