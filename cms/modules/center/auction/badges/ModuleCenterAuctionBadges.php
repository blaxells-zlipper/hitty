<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
$badgesFound = false;
?>
<div class="moduleCenterAuctionBadge ScrollBox">
    <?php
    $badgeJson = $centerManager->getBadgesData();

    if (!empty($_GET['search'])) {
        $search = trim($_GET['search']);
        $foundBadgeCodes = [];

        foreach ($badgeJson as $badgeCode => $data) {
            if (
                (isset($data['name']) && stripos($data['name'], $search) !== false) ||
                (isset($data['desc']) && stripos($data['desc'], $search) !== false) ||
                (stripos($badgeCode, $search) !== false)
            ) {
                $foundBadgeCodes[] = $badgeCode;
            }
        }

        if (!empty($foundBadgeCodes)) {
            $placeholders = implode(',', array_fill(0, count($foundBadgeCodes), '?'));
            $sql = "
                SELECT ha.*, 
                (SELECT heb.cost_points 
                 FROM habboworld_economy_badges heb 
                 WHERE heb.badge_code = ha.type_id 
                 LIMIT 1) AS ecoPrice
                FROM habboworld_auctions ha
                WHERE ha.type = 'badge' 
                AND ha.type_id IN ($placeholders)
                ORDER BY ha.expire_at DESC
                LIMIT 65;
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($foundBadgeCodes);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM habboworld_auctions WHERE 1=0");
            $stmt->execute();
        }
    } else {
        $sql = "
            SELECT ha.*, 
            (SELECT heb.cost_points 
             FROM habboworld_economy_badges heb 
             WHERE heb.badge_code = ha.type_id 
             LIMIT 1) AS ecoPrice
            FROM habboworld_auctions ha
            WHERE ha.type = 'badge'
            ORDER BY ha.expire_at DESC
            LIMIT 65;
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
    }

    $marketAuctions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($marketAuctions as $auctions) {
        $badgesFound = true;
        $auctionId = $securityManager->sanitize($auctions['id']) ?? '...';
        $objectId = $securityManager->sanitize($auctions['type_id']) ?? '...';
        $objectTitle = $badgeJson[$objectId]["name"] ?? "Badge inconnu";
        if ($auctions['expire_at'] <= time()) {
            $auctionRemaining = "Enchère terminée";
        } else {
            $auctionRemaining = $contextManager->timeRemaining($auctions['expire_at']) ?? '...';
        }
        $auctionPrice = $contextManager->formatNumber($auctions['cost_points']);
        $auctionEcoPrice = $contextManager->formatNumber($auctions['ecoPrice']);

        echo '
        <div class="moduleCenterAuctionBadgeBubble moduleCenterAuctionBubble-' . $auctionId . '">
            <div class="moduleCenterAuctionBadgeTitleBox">
                <div class="moduleCenterAuctionBadgeIcon">
                    <img alt="Page de marché avec des ventes d\'appart et de badges"
                        src="../../../../assets/img/center/ba.png">
                </div>
                <div class="moduleCenterMAuctionRareTitle">' . $objectTitle . '</div>
            </div>
            <div class="moduleCenterAuctionBadgeContainerBox">
                <div class="moduleCenterAuctionBadgeContainerBoxLeft">
                    <div class="moduleCenterAuctionBadgePicture">
                        <img src="https://cdm.habboworld.be/c_images/album1584/' . $objectId . '.gif">
                    </div>
                </div>
                <div class="moduleCenterAuctionBadgeContainerBoxRight">

                    <div class="moduleCenterAuctionBadgeBoxValueEco">
                        <div class="moduleCenterAuctionBadgeValueEcoText">Valeur éco:</div>
                        <div class="moduleCenterAuctionBadgeValueEcoIcon"></div>
                        <div class="moduleCenterAuctionBadgeValueEcoPrice">' . $auctionEcoPrice . '</div>
                    </div>

                    <div class="moduleCenterAuctionBadgeBoxTime">
                        <div class="moduleCenterAuctionBadgeBoxTimeText moduleCenterAuctionBoxTimeText">
                            ' . $auctionRemaining . '</div>
                        <div class="moduleCenterAuctionBadgeBoxTimeIcon"></div>
                        <div class="moduleCenterAuctionBadgeBoxTimeHeader"></div>
                        <div class="moduleCenterAuctionBadgeBoxTimeFooter"></div>
                    </div>

                    <div class="moduleCenterAuctionBadgeValuesBox">
                        <div class="moduleCenterAuctionBadgeValuesText">Valeur en cours</div>
                        <div class="moduleCenterAuctionBadgeValuesIcon"></div>
                        <div class="moduleCenterAuctionBadgeValuesPrice moduleCenterAuctionValuesPrice">
                            ' . $auctionPrice . ' </div>
                    </div>
                    <div data-id="' . $auctionId . '" data-objectId="' . $objectId . '" data-type="badge"
                        class="moduleCenterAuctionBadgeAuctionBox moduleCenterAuctionButtonAuctionBox">
                        <div class="moduleCenterAuctionBadgeAuctionPrice">Enchérir</div>
                    </div>
                </div>
            </div>
        </div>';
    }

    if (!$badgesFound) {
        echo '<div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">Cette section est vide pour le moment.</div></div>';
    }
    ?>
</div>

<script>
    import('<?= ContextManager::fileTime('/modules/center/auction/module-center-auction-item.js'); ?>').then((obj) => new obj.ModuleCenterAuctionItem());
</script>