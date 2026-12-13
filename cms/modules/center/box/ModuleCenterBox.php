<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';
$boxFound = false;
?>
<div class="moduleCenterCityBoxScroll ScrollBox">
    <div class="moduleCenterCityBoxHeader">
        <div class="moduleCenterCityBoxBannerBox">
            <div class="moduleCenterCityBoxBannerBubble">
                <div class="moduleCenterCityBoxBannerImage"></div>
            </div>
            <div class="moduleCenterCityBoxBannerText">
                La CityBox est un objet que tu peux ouvrir dans l'hôtel qui comprend un
                lot au hasard comme des diamants, des CityCash's ou encore des mobis.
                Tu peux gagner cet objet lors des animations et événements proposés par les staffs.
            </div>
        </div>
    </div>
    <div class="moduleCenterCityBoxContainer">
        <?php
        $stmt = $pdo->prepare("SELECT prizes FROM items_crackable WHERE item_id = ?");
        $stmt->execute(["121212"]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($item) {
            $prizes = $item['prizes'];
            $prizeList = explode(';', $prizes);

            foreach ($prizeList as $prize) {
                $boxFound = true;
                list($itemId, $chance) = explode(':', $prize);

                $rareTitle = $centerManager->getItemName($itemId, 'public_name') ?? '...';
                $rareName = str_replace(['.', '-', '*'], ['_', '_', '_'], $centerManager->getItemName($itemId, 'item_name')) ?? '...';
                echo '
                <div class="moduleCenterCityBoxBubble">
                    <div class="moduleCenterCityBoxRounder">
                        <img src="https://cdm.habboworld.be/dcr/hof_furni/icon/' . $rareName . '_icon.png">
                    </div>

                    <div class="moduleCenterCityHigh">
                        <div class="moduleCenterCityBoxRewardTitleBox">
                            <div class="moduleCenterCityBoxRewardTitle">' . $rareTitle . '</div>
                        </div>
                    </div>

                    <div class="moduleCenterCityLow">
                        <div class="moduleCenterCityBoxPourcentageTitle">
                            ' . $securityManager->sanitize($chance) . ' de chance
                        </div>
                    </div>
                </div>';
            }
        }

        if (!$boxFound) {
            echo '<div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">Cette section est vide pour le moment.</div></div>';
        }
        ?>
    </div>
</div>