<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
$raresFound = false;
?>
<div class="moduleCenterAuctionRare ScrollBox">
    <?php
    if (!empty($_GET['search'])) {
        $searchTerm = '%' . $_GET['search'] . '%';

        $sql = "SELECT ha.*, 
            (SELECT ci.cost_points 
                FROM catalog_items ci 
                WHERE ci.item_ids = ha.type_id 
                LIMIT 1) AS ecoPrice
        FROM habboworld_auctions ha
        WHERE ha.type = 'item'
        AND ha.type_id IN (
            SELECT ib.id 
            FROM items_base ib 
            WHERE ib.public_name LIKE :searchTerm
        )
        ORDER BY ha.expire_at DESC
        LIMIT 65;";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['searchTerm' => $searchTerm]);
    } else {
        $sql = "SELECT ha.*, 
            (SELECT ci.cost_points 
                FROM catalog_items ci 
                WHERE ci.item_ids = ha.type_id 
                LIMIT 1) AS ecoPrice
        FROM habboworld_auctions ha
        WHERE ha.type = 'item'
        ORDER BY ha.expire_at DESC
        LIMIT 65;";

        $stmt = $pdo->prepare($sql);
    }

    $stmt->execute();
    $marketAuctions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($marketAuctions as $auctions) {
        $raresFound = true;
        $auctionId = $securityManager->sanitize($auctions['id']) ?? '...';
        $objectId = $securityManager->sanitize($auctions['type_id']) ?? '...';
        $auctionRemaining = $contextManager->timeRemaining($auctions['expire_at']) ?? '...';
        $auctionPrice = $contextManager->formatNumber($auctions['cost_points']);
        $auctionEcoPrice = $contextManager->formatNumber($auctions['ecoPrice']);
        $rareTitle = $centerManager->getItemName($objectId, 'public_name') ?? '...';
        $rareName = str_replace(['.', '-', '*'], ['_', '_', '_'], $centerManager->getItemName($objectId, 'item_name')) ?? '...';

        echo '
        <div class="moduleCenterAuctionRareBubble moduleCenterAuctionBubble-' . $auctionId . '">
            <div class="moduleCenterAuctionRareTitleBox">
                <div class="moduleCenterAuctionRareIcon">
                    <img src="' . SITE_URL . '/assets/img/center/ve.png">
                </div>
                <div class="moduleCenterMAuctionRareTitle">' . $rareTitle . '</div>
            </div>
            <div class="moduleCenterAuctionRareContainerBox">
                <div class="moduleCenterAuctionRareContainerBoxLeft">
                    <div class="moduleCenterAuctionRarePicture">
                        <img src="https://cdm.habboworld.be/dcr/hof_furni/icon/' . $rareName . '_icon.png">
                    </div>
                </div>
                <div class="moduleCenterAuctionRareContainerBoxRight">

                    <div class="moduleCenterAuctionRareBoxValueEco">
                        <div class="moduleCenterAuctionRareValueEcoText">Valeur éco:</div>
                        <div class="moduleCenterAuctionRareValueEcoIcon"></div>
                        <div class="moduleCenterAuctionRareValueEcoPrice">5K</div>
                    </div>

                    <div class="moduleCenterAuctionRareBoxTime">
                        <div class="moduleCenterAuctionRareBoxTimeText moduleCenterAuctionBoxTimeText">
                            Reste ' . $auctionRemaining . '</div>
                        <div class="moduleCenterAuctionRareBoxTimeIcon"></div>
                        <div class="moduleCenterAuctionRareBoxTimeHeader"></div>
                        <div class="moduleCenterAuctionRareBoxTimeFooter"></div>
                    </div>

                    <div class="moduleCenterAuctionRareValuesBox">
                        <div class="moduleCenterAuctionRareValuesText">Valeur en cours</div>
                        <div class="moduleCenterAuctionRareValuesIcon"></div>
                        <div class="moduleCenterAuctionRareValuesPrice moduleCenterAuctionValuesPrice">
                            ' . $auctionPrice . ' </div>
                    </div>
                    <div data-id="' . $auctionId . '"
                        data-objectId="' . $objectId . '"
                        data-type="rare"
                        class="moduleCenterAuctionRareAuctionBox moduleCenterAuctionButtonAuctionBox">
                        <div class="moduleCenterAuctionRareAuctionPrice">Enchérir</div>
                    </div>
                </div>
            </div>
        </div>';
    }

    if (!$raresFound) {
        echo '<div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">Cette section est vide pour le moment.</div></div>';
    }
    ?>
</div>
<script>
    import('<?= ContextManager::fileTime('/modules/center/auction/module-center-auction-item.js'); ?>').then((obj) => new obj.ModuleCenterAuctionItem());
</script>