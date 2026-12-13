<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';
$stmtCraftings = [];
?>
<div class="moduleCenterBonamigoContainer ScrollBox">

    <div class="moduleCenterBonamigoHeader">
        <div class="moduleCenterBonamigoTitleBox">
            <p class="moduleCenterBonamigoTitleText">Bonamigo</p>
        </div>
        <div class="moduleCenterBonamigoPriceContainer">
            <div class="moduleCenterBonamigoPriceBox bonamigoCityCashs">
                <div class="moduleCenterBonamigoPriceIcon"></div>
                <div class="moduleCenterBonamigoPriceText">29</div>
            </div>
            <div class="moduleCenterBonamigoDiamondsPriceBox bonamigoDiamants">
                <div class="moduleCenterBonamigoPriceDiamondsIcon"></div>
                <div class="moduleCenterBonamigoPriceDiamondsText">3500</div>
            </div>
        </div>
    </div>

    <div class="moduleCenterBonamigoBubbleBox">
        <?php
        $sql = "SELECT * FROM habboworld_bonamigo ORDER BY id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $stmtBonamigo = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($stmtBonamigo as $bonamigo) {
            $gains = json_decode($bonamigo['values'], true);
            if (!empty($gains['gains'])) {
                foreach ($gains['gains'] as $gain) {
                    $bonamigoLuck = match ($gain['luck'] ?? null) {
                        1 => "OneStar",
                        2 => "TwoStars",
                        3 => "ThreeStars",
                        default => null,
                    };

                    $bonamigoId = $gain['id'];

                    if (isset($gain['item_id'])) {
                        $itemId = $gain['item_id'];

                        $sqlItem = "SELECT COUNT(*) FROM items WHERE item_id = :itemId";
                        $stmtItemCount = $pdo->prepare($sqlItem);
                        $stmtItemCount->execute(['itemId' => $itemId]);
                        $itemCount = $stmtItemCount->fetchColumn();

                        $sqlLimited = "SELECT limited_stack FROM catalog_items WHERE item_ids = :itemIds";
                        $stmtLimitedStack = $pdo->prepare($sqlLimited);
                        $stmtLimitedStack->execute(['itemIds' => $itemId]);
                        $limitedStack = $stmtLimitedStack->fetchColumn();

                        $isGrayscale = ($itemCount > $limitedStack) ? 'style="color:black;filter: grayscale(100%);"' : '';

                        $rareTitle = $centerManager->getItemName($itemId, 'public_name') ?? '...';
                        $rareName = str_replace(['.', '-', '*'], ['_', '_', '_'], $centerManager->getItemName($itemId, 'item_name')) ?? '...';

                        echo '<div data-id="' . $bonamigoId . '" ' . $isGrayscale . ' class="moduleCenterBonamigoBubble moduleCenterBonamigoBubbleFurniUltime">
                            <div class="moduleCenterBonamigostarsIcon moduleCenterBonamigo' . $bonamigoLuck . 'Icon"></div>
                            <div class="moduleCenterBonamigoBubbleCenter">
                                <div class="moduleCenterBonamigoImage">
                                    <div class="moduleCenterBonamigoImageStar moduleCenterBonamigoImageStarBlue">
                                        <img src="https://swf.habbocity.me/dcr/hof_furni/image/' . $rareName . '.png" alt="Objet">
                                    </div>
                                </div>
                            </div>
                            <div class="moduleCenterBonamigoBubbleDown">' . $rareTitle . '</div>
                        </div>';
                    } elseif (isset($gain['citycashs'])) {
                        echo '<div data-id="' . $bonamigoId . '" class="moduleCenterBonamigoBubble moduleCenterBonamigoBubbleCityCash">
                            <div class="moduleCenterBonamigostarsIcon moduleCenterBonamigo' . $bonamigoLuck . 'Icon"></div>
                            <div class="moduleCenterBonamigoBubbleCenter">
                                <div class="moduleCenterBonamigoIconCityCash"></div>
                            </div>
                            <div class="moduleCenterBonamigoBubbleDown">' . $gain['citycashs'] . ' Unités de CityCash\'s</div>
                        </div>';
                    } elseif (isset($gain['diamonds'])) {
                        echo '<div data-id="' . $bonamigoId . '" class="moduleCenterBonamigoBubble moduleCenterBonamigoBubbleDiamonds">
                            <div class="moduleCenterBonamigostarsIcon moduleCenterBonamigo' . $bonamigoLuck . 'Icon"></div>
                            <div class="moduleCenterBonamigoBubbleCenter">
                                <div class="moduleCenterBonamigoIconDiamonds"></div>
                            </div>
                            <div class="moduleCenterBonamigoBubbleDown">' . $gain['diamonds'] . ' Unités de Diamants</div>
                        </div>';
                    } elseif (isset($gain['lose']) && $gain['lose'] === true) {
                        echo '<div data-id="' . $bonamigoId . '" class="moduleCenterBonamigoBubble moduleCenterBonamigoBubbleNull">
                            <div class="moduleCenterBonamigostarsIcon "></div>
                            <div class="moduleCenterBonamigoBubbleCenter">
                                <div class="moduleCenterBonamigoIconNull"></div>
                            </div>
                            <div class="moduleCenterBonamigoBubbleDown">Dommage !</div>
                        </div>';
                    }
                }
            }
        }
        ?>
    </div>
</div>

<script>
    import('<?= ContextManager::fileTime('/modules/center/bonamigo/module-center-bonamigo.js'); ?>').then((obj) => new obj.ModuleCenterBonamigo());
</script>