<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
$raresFound = false;
?>
<div class="moduleCenterValueRare ScrollBox">
    <div class="moduleCenterValueRareContainer">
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

				$sql = "SELECT e.*, 
						ci.limited_stack, 
						(SELECT cost_points FROM catalog_items WHERE item_ids = e.item_id LIMIT 1) AS rarePrice,
						(SELECT COUNT(*) FROM items i WHERE i.item_id = e.item_id) AS totalInCirculation
						FROM habboworld_economy_rares e
						LEFT JOIN catalog_items ci ON ci.item_ids = e.item_id
						JOIN items_base ib ON ib.id = e.item_id";

				if (!empty($conditions)) {
				$sql .= " WHERE " . implode(" AND ", $conditions);
				}

				$sql .= " ORDER BY rarePrice DESC LIMIT 65";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
        } else {
				$sql = "SELECT e.*, 
						ci.limited_stack, 
						(SELECT cost_points FROM catalog_items WHERE item_ids = e.item_id LIMIT 1) AS rarePrice,
						(SELECT COUNT(*) FROM items i WHERE i.item_id = e.item_id) AS totalInCirculation
						FROM habboworld_economy_rares e 
						LEFT JOIN catalog_items ci ON ci.item_ids = e.item_id
						ORDER BY rarePrice DESC
						LIMIT 65";

            $stmt = $pdo->prepare($sql);
            $stmt->execute();
        }

        $ecoRares = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($ecoRares as $rares) {
            $raresFound = true;
            $itemId = $rares['item_id'] ?? '...';
            $rareTitle = $centerManager->getItemName($itemId, 'public_name') ?? '...';
            $rareName = str_replace(['.', '-', '*'], ['_', '_', '_'], $centerManager->getItemName($itemId, 'item_name')) ?? '...';
            $rarePrice = $contextManager->formatNumber($rares['rarePrice']) ?? '...';
            $rarePriceD = $contextManager->formatNumber($rares['rarePrice'] / 200) ?? '...';
            $rareQuantity = $rares['limited_stack'] ?? '...';
            $rareExemplary = $rares['totalInCirculation'] ?? '...';
            $rareType = isset($rares['type']) ? strtolower($rares['type']) : '...';
            echo '
            <div data-id="' . $itemId . '" data-type="rare"
                class="moduleCenterValueRareBubbles moduleCenterValueObject">
                <div class="moduleCenterValueRareHeaderBox">
                    <div class="moduleCenterValueRareIcon">
                        <img alt="Page de marché avec des ventes d\'appart et de badges"
                            src="' . SITE_URL . '/assets/img/center/' . $rareType . '.png">
                    </div>
                    <div class="moduleCenterValueRareTitle">' . $rareTitle . '</div>
                </div>
                <div class="">
                    <div class="moduleCenterValueRareImage">
                        <img src="https://cdm.habboworld.be/dcr/hof_furni/icon/' . $rareName . '_icon.png">
                    </div>
                </div>
                <div class="moduleCenterValueRareFooterBox">
                    <div class="moduleCenterValueRareQuantityBox">
                        <div class="moduleCenterValueRareTextQuantity">' . $rareQuantity . ' fixe</div>
                        <div class="moduleCenterValueRareTextExemplary">' . $rareExemplary . ' exemplaires</div>
                    </div>
                    <div class="moduleCenterValueRarePriceBox">
                        <div class="moduleCenterValueRarePriceC">' . $rarePriceD . ' <div class="moduleCenterValueRarePriceImageC"></div>
                        </div>
                        <div class="moduleCenterValueRarePriceD">' . $rarePrice . ' <div class="moduleCenterValueRarePriceImageD"></div>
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
</div>

<script>
    import('<?= ContextManager::fileTime('/modules/center/values/module-center-value-object.js'); ?>').then((obj) => new obj.ModuleCenterValueObject());
</script>