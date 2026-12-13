<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
$badgesFound = false;
?>
<div class="moduleCenterMarketBadge ScrollBox">
    <div class="moduleCenterMarketBadgeContainer">
        <?php
        if (!empty($_GET['search'])) {
            $search = trim($_GET['search']);
            $badgeJson = $centerManager->getBadgesData();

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
                $sql = "SELECT m.*, e.badge_code,
                        (SELECT cost_points FROM habboworld_economy_badges WHERE badge_code = m.type_id LIMIT 1) AS badgePrice
                    FROM habboworld_marketplace m
                    LEFT JOIN habboworld_economy_badges e ON e.badge_code = m.type_id
                    WHERE m.type = 'badge' AND m.type_id IN ($placeholders) AND e.badge_code IS NOT NULL
                    ORDER BY m.id DESC LIMIT 65";

                $stmt = $pdo->prepare($sql);
                $stmt->execute($foundBadgeCodes);
            } else {
                $stmt = $pdo->prepare("SELECT * FROM habboworld_marketplace WHERE 1=0");
                $stmt->execute();
            }
        } else {
            $sql = "SELECT m.*, e.badge_code,
                    (SELECT cost_points FROM habboworld_economy_badges WHERE badge_code = m.type_id LIMIT 1) AS badgePrice
                FROM habboworld_marketplace m
                LEFT JOIN habboworld_economy_badges e ON e.badge_code = m.type_id
                WHERE m.type = 'badge' AND e.badge_code IS NOT NULL
                ORDER BY m.id DESC LIMIT 65";

            $stmt = $pdo->prepare($sql);
            $stmt->execute();
        }

        $marketBadges = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($marketBadges as $badges) {
            $badgesFound = true;
            $badgeJson = $centerManager->getBadgesData();
            $marketId = $badges['id'];
            $typeId = $badges['type_id'];
            $badgeTitle = $badgeJson[$typeId]["name"] ?? "Badge inconnu";
            $badgePrice = $contextManager->formatNumber($badges['badgePrice']) ?? '...';
            $badgeMarketPrice = number_format($badges['cost_points'] ?? 0, 0, ',', ' ');

            echo '
            <div data-id="' . $typeId . '" data-type="badge" data-venteId="' . $marketId . '"
                 class="moduleCenterMarketBadgeBubbles moduleCenterMarketObject">
                <div class="moduleCenterMarketBadgeTitleBox">
                    <div class="moduleCenterMarketBadgeIcon">
                        <img alt="Page de marché avec des ventes d\'appart et de badges"
                             src="' . SITE_URL . '/assets/img/center/ba.png">
                    </div>
                    <div class="moduleCenterMarketBadgeTitle">' . $securityManager->sanitize($badgeTitle) . '</div>
                </div>

                <div class="moduleCenterMarketBadgeImageBox">
                    <div class="moduleCenterMarketBadgeImage">
                        <img class="moduleCenterMarketBadgeImagePlace"
                             src="https://cdm.habboworld.be/c_images/album1584/' . $typeId . '.gif">
                    </div>
                </div>

                <div class="moduleCenterMarketBadgeValuesBox">
                    <div class="moduleCenterMarketBadgeValues">
                        <div class="moduleCenterMarketBadgeValuesText">
                            Valeur éco:
                        </div>
                        <div class="moduleCenterMarketBadgeValuesIcon">
                        </div>
                        <div class="moduleCenterMarketBadgeValuesPrice">' . $badgePrice . '</div>
                    </div>
                </div>

                <div class="moduleCenterMarketBadgePriceBox">
                    <div class="moduleCenterMarketBadgePriceIcon"></div>
                    <div class="moduleCenterMarketBadgePrice">' . $badgeMarketPrice . '</div>

                    <div class="moduleCenterMarketBadgeNumberBox">
                        <div class="moduleCenterMarketBadgeNumber">x1</div>
                    </div>
                </div>
            </div>';
        }

        if (!$badgesFound) {
            echo '<div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">Cette section est vide pour le moment.</div></div>';
        }
        ?>
    </div>
</div>

<script>
    import('<?= ContextManager::fileTime('/modules/center/market/module-center-market-object.js'); ?>').then((obj) => new obj.ModuleCenterMarketObject());
</script>