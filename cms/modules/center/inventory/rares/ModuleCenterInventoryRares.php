<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
?>
<div class="moduleCenterInventoryRare ScrollBox">
    <div class="moduleCenterInventoryRareContainer">
        <?php
        if (!empty($_GET['search'])) {
            $searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';

            $conditions = [];
            $params = [];

            if (preg_match('/^(UR|LR|TR|VE|EX|CL|DU):?(.*)$/i', $searchTerm, $matches)) {
                $rarity = strtoupper($matches[1]);
                $keyword = trim($matches[2]);

                $conditions[] = "e.type = :rarity";
                $params[':rarity'] = $rarity;
                $params[':user_id'] = $userSID;

                if (!empty($keyword)) {
                    $conditions[] = "(ib.public_name LIKE :keyword1 OR ib.item_name LIKE :keyword2)";
                    $params[':keyword1'] = "%" . $keyword . "%";
                    $params[':keyword2'] = "%" . $keyword . "%";
                    $params[':user_id'] = $userSID;
                }
            } else {
                if (!empty($searchTerm)) {
                    $conditions[] = "(ib.public_name LIKE :keyword1 OR ib.item_name LIKE :keyword2)";
                    $params[':keyword1'] = "%" . $searchTerm . "%";
                    $params[':keyword2'] = "%" . $searchTerm . "%";
                    $params[':user_id'] = $userSID;
                }
            }

            $sql = "
    SELECT 
        i.*, 
        (SELECT ci.cost_points FROM catalog_items ci WHERE ci.item_ids = i.item_id LIMIT 1) AS rarePrice,
        her.type
    FROM items i
    INNER JOIN habboworld_economy_rares her ON her.item_id = i.item_id
    LEFT JOIN items_base ib ON ib.item_id = i.item_id
    LEFT JOIN economy e ON e.id = i.economy_id
    WHERE i.user_id = :user_id
    GROUP BY i.item_id
";


            if (!empty($conditions)) {
                $sql .= " AND " . implode(" AND ", $conditions);
            }

            $sql .= " ORDER BY i.item_id DESC LIMIT 65";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
        } else {
            $sql = "
    SELECT 
        i.item_id, 
        (SELECT ci.cost_points FROM catalog_items ci WHERE ci.item_ids = i.item_id LIMIT 1) AS rarePrice,
        (SELECT her.type FROM habboworld_economy_rares her WHERE her.item_id = i.item_id LIMIT 1) AS type,
        (SELECT COUNT(*) FROM items i2 WHERE i2.item_id = i.item_id AND i2.user_id = :user_id) AS totalInCirculation
    FROM items i
    WHERE i.user_id = :user_id2
    AND EXISTS (
        SELECT 1 FROM habboworld_economy_rares her WHERE her.item_id = i.item_id
    )
    GROUP BY i.item_id
";


            $stmt = $pdo->prepare($sql);
            $stmt->execute(['user_id' => $userSID, 'user_id2' => $userSID]);
        }

        $raresFound = false;
        $ecoRares = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($ecoRares as $rares) {
            $raresFound = true;
            $itemId = $rares['item_id'] ?? '...';
            $rareTitle = $centerManager->getItemName($itemId, 'public_name') ?? '...';
            $rareName = str_replace(['.', '-', '*'], ['_', '_', '_'], $centerManager->getItemName($itemId, 'item_name')) ?? '...';
            $rarePrice = $contextManager->formatNumber($rares['rarePrice']) ?? '...';
            $rareType = isset($rares['type']) ? strtolower($rares['type']) : '...';
            $rareCostPoints = $rares['cost_points'] ?? '...';
            $rareExemplary = $rares['totalInCirculation'] ?? '...';

            echo '
            <div data-type="rare" data-id="' . $itemId . '"
                class="moduleCenterInventoryRareBubbles moduleCenterInventoryObject">
                <div class="moduleCenterInventoryRareHeaderBox">
                    <div class="moduleCenterInventoryRareIcon">
                        <img src="' . SITE_URL . '/assets/img/center/' . $rareType . '.png">
                    </div>
                    <div class="moduleCenterInventoryRareTitle">' . $rareTitle . '</div>
                </div>
                <div>
                    <div class="moduleCenterInventoryRareBubbleExemplary">
                        <span class="moduleCenterInventoryRareBubbleExemplaryText">x' . $rareExemplary . '</span>
                    </div>
                    <div class="moduleCenterInventoryRareImage">
                        <img class="moduleCenterInventoryRareImagePlace"
                            src="https://cdm.habboworld.be/dcr/hof_furni/icon/' . $rareName . '_icon.png">
                    </div>
                </div>
                <div class="moduleCenterInventoryRareFooterBox">
                    <div class="moduleCenterInventoryRarePriceBox">
                        <div class="moduleCenterInventoryRarePriceAlign">
                            <div class="moduleCenterInventoryRarePriceD">' . $rarePrice . '</div>
                            <div class="moduleCenterInventoryRarePriceImageD"></div>
                        </div>
                    </div>
                </div>
            </div>
            ';
        }

        if (!$raresFound) {
            echo '<div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">Cette section est vide pour le moment.</div></div>';
        }
        ?>
    </div>
</div>
<script>
    import('<?= ContextManager::fileTime('/modules/center/inventory/module-center-inventory-object.js'); ?>').then((obj) => new obj.ModuleCenterInventoryObject());
</script>