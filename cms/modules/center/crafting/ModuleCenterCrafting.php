<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';
$craftsFound = false;
?>
<div class="moduleCenterCrafting">
    <div class="moduleCenterCraftingInfo">Lorsque tu possèdes la liste des ingrédients, le crafting te permet de les transformer en un nouvel objet rare.
    </div>
    <div class="moduleCenterCraftingContainer ScrollBox">
        <?php
        $sql = "SELECT c.*, 
        (SELECT type FROM habboworld_economy_rares er WHERE er.item_id = c.item_id LIMIT 1) AS type
    FROM habboworld_craftings c
    ORDER BY c.id DESC LIMIT 10";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $stmtCraftings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($stmtCraftings as $crafting) {
            $craftsFound = true;
            $ingredients = json_decode($crafting['recipe'], true);
            $rareType = !empty($crafting['type']) ? strtoupper($crafting['type']) : '...';
            $rareTitleTransform = $centerManager->getItemName($crafting['item_id'], 'public_name') ?? '...';
            $itemName = $centerManager->getItemName($crafting['item_id'], 'item_name');
            $rareNameTransform = $itemName ? str_replace(['.', '-', '*'], ['_', '_', '_'], $itemName) : '...';

            echo '<div class="moduleCenterCraftingRecipe">
                <div class="moduleCenterCraftingRecipeIngredients">
                    <span class="moduleCenterCraftingRecipeIngredientsTitle">Ingrédients</span>';

            if (!empty($ingredients['ingredients'])) {
                foreach ($ingredients['ingredients'] as $ingredient) {
                    if ($ingredient !== null) {
                        $rareTitle = $centerManager->getItemName($ingredient['item_id'], 'public_name') ?? '...';
                        $rareName = str_replace(['.', '-', '*'], ['_', '_', '_'], $centerManager->getItemName($ingredient['item_id'], 'item_name')) ?? '...';

                        $sqlRarity = "SELECT type FROM habboworld_economy_rares WHERE item_id = :item_id LIMIT 1";
                        $stmtRarity = $pdo->prepare($sqlRarity);
                        $stmtRarity->execute(['item_id' => $ingredient['item_id']]);
                        $rareType = strtoupper($stmtRarity->fetchColumn()) ?? '...';

                        echo '<div class="moduleCenterCraftingRecipeIngredientsRares">
                            <div class="moduleCenterCraftingRecipeIngredientsRaresName">' . $rareTitle . ' (' . $rareType . ')</div>
                            <div class="moduleCenterCraftingRecipeIngredientsRaresImg">
                                <img src="https://swf.habbocity.me/dcr/hof_furni/image/' . $rareName . '.png">
                            </div>';
                        if ($ingredient['quantity'] > 1) {
                            echo '<div class="moduleCenterCraftingRecipeIngredientsRaresPts">' . $ingredient['quantity'] . '</div>';
                        }
                        echo '</div>';
                    }
                }
            }

            echo '</div>
                <div class="moduleCenterCraftingResult">
                    <div class="moduleCenterCraftingResultImg">
                        <img src="https://swf.habbocity.me/dcr/hof_furni/image/' . $rareNameTransform . '.png">
                    </div>
                    <div class="moduleCenterCraftingResultName">' . $rareTitleTransform . ' (' . $rareType . ')</div>
                    <div class="moduleCenterCraftingBtn" data-id="' . $crafting['id'] . '">
                        <div class="moduleCenterCraftingBtnReflection"></div>
                        <div class="moduleCenterCraftingBtnText">Transformer</div>
                        <div class="moduleCenterCraftingBtnImg"></div>
                    </div>
                </div>
            </div>';
        }

        if (!$craftsFound) {
            echo '<div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">Cette section est vide pour le moment.</div></div>';
        }
        ?>
    </div>
</div>

<script>
    import('<?= ContextManager::fileTime('/modules/center/crafting/module-center-crafting.js'); ?>').then((obj) => new obj.ModuleCenterCrafting());
</script>