<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';
$coffersFound = false;
?>
<div class="moduleCenterCoffers ScrollBox">
    <div class="moduleCenterCoffersBackground">
        <div class="moduleCenterCoffersBackgroundClose"></div>
        <div class="moduleCenterCoffersBackgroundBuy">Acheter</div>
        <div class="moduleCenterCoffersBackgroundItems"></div>
    </div>
    <div class="moduleCenterCoffersContainer">
        <?php
        $sql = "SELECT * FROM habboworld_coffers ORDER BY citycashs DESC LIMIT 30";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $stmtCoffers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($stmtCoffers as $coffers) {
            $coffersFound = true;
            $gains = json_decode($coffers['gains'], true);
            $coffersTitle = $securityManager->sanitize($coffers['title']);
            $coffersSnippet = $securityManager->sanitize($coffers['snippet']);
            $coffersColor = $securityManager->sanitize($coffers['color']);
            $coffersImageUrl = $securityManager->sanitize($coffers['image_url']);
            $coffersQuantity = (int) $coffers['quantity'];
            $coffersCityCashs = (int) $coffers['citycashs'];

            echo '
            <div class="moduleCenterCoffersBubblesClick moduleCenterCoffersBubbles moduleCenterCoffersBubbles' . $coffersColor . '"
                data-id="' . $coffers['id'] . '">
                <div class="moduleCenterCoffersBubblesEmpty">' . $coffersQuantity . '</div>
                <div class="moduleCenterCoffersBubblesBackground"></div>
                <div class="moduleCenterCoffersTitleBox">
                    <div class="moduleCenterCoffersTitle moduleCenterCoffersTitle' . $coffersColor . '">' . $coffersTitle . '</div>
                </div>
                <div class="moduleCenterCoffersImageBox">
                    <div class="moduleCenterCoffersImageLight">
                        <div class="moduleCenterCoffersImage">
                            <img alt="' . $coffersTitle . '" src="' . $coffersImageUrl . '">
                        </div>
                    </div>
                </div>
                <div class="moduleCenterCoffersItemsBox">
                    <div class="moduleCenterCoffersItemsBoxText">';

            if (!empty($gains)) {
                if (!empty($gains) && isset($gains[0]['items']) && !empty($gains[0]['items'])) {
                    echo '<div class="moduleCenterCoffersIcon moduleCenterCoffersIconrares"></div>';
                } elseif (!empty($gains['duckets'])) {
                    echo '<div class="moduleCenterCoffersIcon moduleCenterCoffersIconduckets"></div>';
                } elseif (!empty($gains['diamants'])) {
                    echo '<div class="moduleCenterCoffersIcon moduleCenterCoffersIcondiamants"></div>';
                }
            }

            echo '
                        <div class="moduleCenterCoffersItemsBoxTextItem">' . $coffersSnippet . '</div>
                    </div>
                </div>
                <div class="moduleCenterCoffersPriceBox moduleCenterCoffersPriceBox' . $coffersColor . '">
                    <div class="moduleCenterCoffersPriceIcon"></div>
                    <div class="moduleCenterCoffersPriceText moduleCenterCoffersPriceText' . $coffersColor . '">' . $coffersCityCashs . '</div>
                </div>
            </div>';
        }

        if (!$coffersFound) {
            echo '<div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">Cette section est vide pour le moment.</div></div>';
        }
        ?>
    </div>
</div>

<script>
    import('<?= ContextManager::fileTime('/modules/center/coffers/module-center-coffers.js'); ?>').then((obj) => new obj.ModuleCenterCoffers());
</script>