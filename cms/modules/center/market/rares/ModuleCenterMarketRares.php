<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
$raresFound = false;
?>
<div class="moduleCenterMarketRare ScrollBox">
    <div class="moduleCenterMarketRareContainer">
        <?php
        if (!empty($_GET['search'])) {
            $searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';

            $conditions = ["m.type = 'item'"];
            $params = [];

            if (preg_match('/^(UR|LR|TR|VE|EX|CL|DU):?(.*)$/i', $searchTerm, $matches)) {
                $rarity = strtoupper($matches[1]);
                $keyword = trim($matches[2]);

                $conditions[] = "e.type = :rarity";
                $params[':rarity'] = $rarity;

                if (!empty($keyword)) {
                    $conditions[] = "(ib.public_name LIKE :keyword1 OR ib.item_name LIKE :keyword2)";
                    $params[':keyword1'] = "%" . $keyword . "%";
                    $params[':keyword2'] = "%" . $keyword . "%";
                }
            } else {
                if (!empty($searchTerm)) {
                    $conditions[] = "(ib.public_name LIKE :keyword1 OR ib.item_name LIKE :keyword2)";
                    $params[':keyword1'] = "%" . $searchTerm . "%";
                    $params[':keyword2'] = "%" . $searchTerm . "%";
                }
            }

            $sql = "SELECT m.*, 
                ci.limited_stack, 
                e.type AS rareType, 
                (SELECT cost_points FROM catalog_items WHERE item_ids = m.type_id LIMIT 1) AS rarePrice
            FROM habboworld_marketplace m
            LEFT JOIN catalog_items ci ON ci.item_ids = m.type_id
            LEFT JOIN habboworld_economy_rares e ON e.item_id = m.type_id
            JOIN items_base ib ON ib.id = m.type_id
            WHERE " . implode(" AND ", $conditions) . " 
            ORDER BY m.id DESC LIMIT 65";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
        } else {
            $sql = "SELECT m.*, 
                ci.limited_stack, 
                e.type AS rareType, 
                (SELECT cost_points FROM catalog_items WHERE item_ids = m.type_id LIMIT 1) AS rarePrice
            FROM habboworld_marketplace m
            LEFT JOIN catalog_items ci ON ci.item_ids = m.type_id
            LEFT JOIN habboworld_economy_rares e ON e.item_id = m.type_id
            JOIN items_base ib ON ib.id = m.type_id
            WHERE m.type = 'item'
            ORDER BY m.id DESC LIMIT 65";

            $stmt = $pdo->prepare($sql);
            $stmt->execute();
        }

        $marketRares = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($marketRares as $rares) {
            $raresFound = true;
            $marketId = $rares['id'] ?? '...';
            $typeId = $rares['type_id'] ?? '...';
            $rareTitle = $centerManager->getItemName($typeId, 'public_name') ?? '...';
            $rareName = str_replace(['.', '-', '*'], ['_', '_', '_'], $centerManager->getItemName($typeId, 'item_name')) ?? '...';
            $rarePrice = $contextManager->formatNumber($rares['rarePrice']) ?? '...';
            $rareMarketPrice = number_format($rares['cost_points'], 0, ',', ' ') ?? '...';
            $rareQuantity = $rares['quantity'] ?? '...';
            $rareType = isset($rares['rareType']) ? strtolower($rares['rareType']) : '...';

            echo '
            <div data-id="' . $rares['type_id'] . '" data-type="rare" data-venteId="' . $marketId . '"
                class="moduleCenterMarketRareBubbles moduleCenterMarketObject">
                <div class="moduleCenterMarketRareTitleBox">
                    <div class="moduleCenterMarketRareIcon">
                        <img src="' . SITE_URL . '/assets/img/center/' . $rareType . '.png">
                    </div>
                    <div class="moduleCenterMarketRareTitle">' . $rareTitle . '</div>
                </div>

                <div class="moduleCenterMarketRareImageBox">
                    <div class="moduleCenterMarketRareImage">
                        <img src="https://cdm.habboworld.be/dcr/hof_furni/icon/' . $rareName . '_icon.png">
                    </div>
                </div>

                <div class="moduleCenterMarketRareValuesBox">
                    <div class="moduleCenterMarketRareValues">
                        <div class="moduleCenterMarketRareValuesText">
                            Valeur éco:
                        </div>
                        <div class="moduleCenterMarketRareValuesIcon">
                        </div>
                        <div class="moduleCenterMarketRareValuesPrice">' . $rarePrice . '</div>
                    </div>
                </div>

                <div class="moduleCenterMarketRarePriceBox">
                    <div class="moduleCenterMarketRarePriceIcon"></div>
                    <div class="moduleCenterMarketRarePrice">' . $rareMarketPrice . '</div>

                    <div class="moduleCenterMarketRareNumberBox">
                        <div class="moduleCenterMarketRareNumber">x' . $rareQuantity . '</div>
                    </div>
                </div>
            </div>';
        }

        if (!$raresFound) {
            echo '<div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">Cette section est vide pour le moment.</div></div>';
        }
        ?>
    </div>
</div>
<script>
    import('<?= ContextManager::fileTime('/modules/center/market/module-center-market-object.js'); ?>').then((obj) => new obj.ModuleCenterMarketObject());
</script>