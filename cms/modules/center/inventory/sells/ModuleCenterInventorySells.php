<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
$sellsFound = false;
?>
<div class="moduleCenterInventorySells ScrollBox">
    <?php
    if ($userManager->checkSessionPlayerId()) {
        $sql = "
        SELECT 
            a.*, 
            r.type AS rareType
        FROM 
            habboworld_marketplace a
        LEFT JOIN 
            habboworld_economy_rares r ON r.item_id = a.type_id
        WHERE 
            a.user_id = :user_id
            AND (a.type = 'item' OR a.type = 'badge')
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['user_id' => $userSID]);

        $objects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($objects) {
            $objectTypeDIV = "Market";
            echo '<div class="moduleCenterInventorySellsDivider">Ventes du marché</div>';
            echo '<div class="moduleCenterInventorySellsContainer">';
        }

        foreach ($objects as $object) {
            $sellsFound = true;
            $objectId = $object['id'] ?? '...';
            $objectPrice = $contextManager->formatNumber($object['cost_points']) ?? '...';
            $objectType = "ba";
            $objectQuantity = $object['quantity'];

            if ($object['type'] === "item") {
                $objectTitle = $centerManager->getItemName($object['type_id'], 'public_name') ?? '...';
                $objectName = "https://swf.habbocity.me/dcr/hof_furni/icons2/" . str_replace(['.', '-', '*'], ['_', '_', '_'], $centerManager->getItemName($object['type_id'], 'item_name')) . "_icon.png" ?? '...';
                $objectType = $object['rareType'];
            } else {
                $badgeJson = $centerManager->getBadgesData();
                $objectName = "https://cdm.habboworld.be/c_images/album1584/" . $object['type_id'] . ".gif" ?? '...';
                $objectTitle = $badgeJson[$object['type_id']]["name"] ?? '...';
            }

            $dataId = ($object['buy'] === 1) ? "data-status=\"2\"" : "data-status=\"1\"";
            $dataType = ($object['type'] === "badge") ? "data-type=\"b\"" : "data-type=\"r\"";

            if ($object['buy'] === 1) {
                $text = ($object['type'] === "badge") ? "mon badge" : "mes gains";
                $objectBuy = '
            <div data-id="' . $objectId . '" ' . $dataType . ' ' . $dataId . '
                    class="moduleCenterInventorySellsGiveButton moduleCenterInventorySellsGiveButton' . $objectTypeDIV . '">
                    <div class="moduleCenterInventorySellsGiveButtonText">
                        Prendre ' . $text . ' </div>
            </div>';
            } else {
                $objectBuy = '
            <div data-id="' . $objectId . '" ' . $dataType . ' ' . $dataId . ' class="moduleCenterInventorySellsDeleteButton moduleCenterInventorySellsGiveButtonMarket">
                <div class="moduleCenterInventorySellsDeleteButtonText">Retirer du marché</div>
            </div>';
            }

            echo '
        <div class="moduleCenterInventorySellsBubble moduleCenterInventorySellsBubble-' . $objectId . '">
            <div class="moduleCenterInventorySellsIcon">
                <img src="' . $objectName . '">
            </div>
            <div class="moduleCenterInventorySellsSeparator"></div>
            <div class="moduleCenterInventorySellsTitle">
                ' . $objectTitle . '
                <div class="moduleCenterInventorySellsTitleExemplary">x' . $objectQuantity . '</div>
            </div>
            <div class="moduleCenterInventorySellsSeparator"></div>
            <div class="moduleCenterInventorySellsPrice">
                <div class="moduleCenterInventorySellsPriceIconDiamonds"></div>
                <div>' . $objectPrice . '</div>
            </div>
            <div class="moduleCenterInventorySellsSeparator"></div>
            <div class="moduleCenterInventorySellsGive">
                ' . $objectBuy . '
            </div>
        </div>';
        }
        echo '</div>';

        $sql = "
            SELECT a.*, r.type AS rareType,
                (
                    SELECT COUNT(*) 
                    FROM habboworld_auction_bids 
                    WHERE auction_id = a.id
                ) AS bid_count,
                (
                    SELECT bid
                    FROM habboworld_auction_bids 
                    WHERE auction_id = a.id 
                    ORDER BY created_at DESC 
                    LIMIT 1
                ) AS last_bid
            FROM habboworld_auctions a
            LEFT JOIN habboworld_economy_rares r
                ON r.item_id = a.type_id AND a.type = 'item'
            WHERE a.user_id = :user_id
            ORDER BY a.created_at DESC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'user_id' => $userSID
        ]);

        $objects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($objects) {
            $objectTypeDIV = "Auction";
            echo '<div class="moduleCenterInventorySellsDivider">Ventes aux enchères</div>';
            echo '<div class="moduleCenterInventorySellsContainer">';
        }

        $sellsFound = false;

        foreach ($objects as $object) {
            $objectBuy = '';
            $sellsFound = true;
            $objectId = $object['id'] ?? '...';
            $objectPrice = ($object['expire_at'] >= time() || empty($object['last_bid'])) ? ($object['cost_points'] ?? '...') : $object['last_bid'];
            $objectType = "ba";

            if ($object['type'] === "item") {
                $objectTitle = $centerManager->getItemName($object['type_id'], 'public_name') ?? '...';
                $objectName = "https://swf.habbocity.me/dcr/hof_furni/icons2/" . str_replace(['.', '-', '*'], ['_', '_', '_'], $centerManager->getItemName($object['type_id'], 'item_name')) . "_icon.png" ?? '...';
                $objectType = $object['rareType'];
            } else {
                $badgeJson = $centerManager->getBadgesData();
                $objectName = "https://cdm.habboworld.be/c_images/album1584/" . $object['type_id'] . ".gif" ?? '...';
                $objectTitle = $badgeJson[$object['type_id']]["name"] ?? '...';
            }

            if ($object['expire_at'] <= time()) {
                $dataType = ($object['type'] === "badge") ? "data-type=\"2\"" : "data-type=\"1\"";
                if ($object['type'] === "badge") {
                    $text = ($object['bid_count'] > 0) ? "mes gains" : "mon badge";
                } else {
                    $text = ($object['bid_count'] > 0) ? "mes gains" : "mon rare";
                }
                $objectBuy = '
                    <div data-id="' . $objectId . '" ' . $dataType . '
                        class="moduleCenterInventorySellsGiveButton moduleCenterInventorySellsGiveButton' . $objectTypeDIV . '">
                        <div class="moduleCenterInventorySellsGiveButtonText">
                            Prendre ' . $text . ' 
                        </div>
                    </div>';
            } else {
                $objectBuy = 'Départ de l\'enchère: ' . $object['cost_points'];
            }
            echo '
            <div class="moduleCenterInventorySellsBubble moduleCenterInventorySellsBubbleAuction-' . $objectId . '">
                <div class="moduleCenterInventorySellsIcon">
                    <img src="' . $objectName . '">
                </div>
                <div class="moduleCenterInventorySellsSeparator"></div>
                <div class="moduleCenterInventorySellsTitle">
                    <div>
                        <img src="' . SITE_URL . '/assets/img/center/' . $objectType . '.png">
                    </div>
                    <div>' . $objectTitle . '</div>
                </div>
                <div class="moduleCenterInventorySellsSeparator"></div>
                <div class="moduleCenterInventorySellsPrice">
                    <div class="moduleCenterInventorySellsPriceIconDiamonds"></div>
                    <div>' . $objectPrice . '</div>
                </div>
                <div class="moduleCenterInventorySellsSeparator"></div>
                <div class="moduleCenterInventorySellsGive">
                    ' . $objectBuy . '
                </div>
            </div>';
        }

        echo '</div>';
        $sql = "
        SELECT 
            m.*, 
            r.name AS roomName
        FROM 
            habboworld_marketplace m
        LEFT JOIN 
            rooms r ON r.id = m.type_id
        WHERE 
            m.user_id = :user_id
            AND m.type = 'room'
        ORDER BY 
            m.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['user_id' => $userSID]);
        $stmt->execute();

        $objects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($objects) {
            $objectTypeDIV = "Room";
            echo '<div class="moduleCenterInventorySellsDivider">Appartements non vendus</div>';
            echo '<div class="moduleCenterInventorySellsContainer">';
        }
        foreach ($objects as $object) {
            $sellsFound = true;
            $objectId = $object['id'] ?? '...';
            $objectPrice = $object['cost_points'] ?? '...';
            $objectType = "";
            $objectTitle = $object['roomName'];
            $objectName = "https://cdm.habboworld.be/c_images/navigator-thumbnail/{$objectId}.png";
            $headers = get_headers($objectName, 1);
            if (strpos($headers['Content-Type'], 'image') === false || $headers[0] != 'HTTP/1.1 200 OK') {
                $objectName = "/assets/img/rooms.png";
            }

            $objectBuy = '
        <div data-id="' . $objectId . '"
                class="moduleCenterInventorySellsDeleteButton moduleCenterInventorySellsGiveButtonRoom">
                <div class="moduleCenterInventorySellsDeleteButtonText">
                    Retirer du marché </div>
        </div>';

            echo '
        <div class="moduleCenterInventorySellsBubble moduleCenterInventorySellsBubbleRoom-' . $objectId . '">
            <div class="moduleCenterInventorySellsIcon moduleCenterInventorySellsIconThumb">
                <img src="' . $objectName . '">
            </div>
            <div class="moduleCenterInventorySellsSeparator"></div>
            <div class="moduleCenterInventorySellsTitle">
                <div>' . $objectTitle . '</div>
            </div>
            <div class="moduleCenterInventorySellsSeparator"></div>
            <div class="moduleCenterInventorySellsPrice">
                <div class="moduleCenterInventorySellsPriceIconDiamonds"></div>
                <div>' . $objectPrice . '</div>
            </div>
            <div class="moduleCenterInventorySellsSeparator"></div>
            <div class="moduleCenterInventorySellsGive">
                 ' . $objectBuy . '
            </div>
        </div>';
        }
        echo '</div>';
    }

    if (!$sellsFound) {
        echo '<div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">Cette section est vide pour le moment.</div></div>';
    }
    ?>

</div>


</div>

<script>
    import('<?= ContextManager::fileTime('/modules/center/inventory/sells/module-center-inventory-sells.js'); ?>').then((obj) => new obj.ModuleCenterInventorySells());
</script>