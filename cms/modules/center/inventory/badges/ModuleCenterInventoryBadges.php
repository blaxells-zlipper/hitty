<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
?>
<div class="moduleCenterInventoryBadge ScrollBox">
    <div class="moduleCenterInventoryBadgeContainer">
        <?php
        $badgeJson = $centerManager->getBadgesData();
        $badgesFound = false;

        if (!empty($_GET['search'])) {
            $search = trim($_GET['search']);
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
                $sql = "
                    SELECT 
                        ub.badge_code, 
                        (SELECT COUNT(*) FROM users_badges u WHERE u.badge_code = ub.badge_code) AS totalInCirculation,
                        (SELECT he.cost_points FROM habboworld_economy_badges he WHERE he.badge_code = ub.badge_code) AS badgePrice
                    FROM users_badges ub
                    WHERE ub.user_id = ? AND ub.badge_code IN ($placeholders)
                    GROUP BY ub.badge_code
                ";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(array_merge([$userSID], $foundBadgeCodes));
            } else {
                $stmt = $pdo->prepare("SELECT * FROM users_badges WHERE 1=0");
                $stmt->execute();
            }
        } else {
            $sql = "
                SELECT 
                    ub.badge_code, 
                    (SELECT COUNT(*) FROM users_badges u WHERE u.badge_code = ub.badge_code) AS totalInCirculation,
                    MAX(he.cost_points) AS badgePrice
                FROM users_badges ub
                INNER JOIN habboworld_economy_badges he ON ub.badge_code = he.badge_code
                WHERE ub.user_id = :user_id
                GROUP BY ub.badge_code
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':user_id' => $userSID]);
        }

        $badges = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($badges as $badge) {
            $badgeCode = $securityManager->sanitize($badge['badge_code']) ?? '...';
            $badgeTitle = $badgeJson[$badgeCode]['name'] ?? '...';

            $badgePrice = $badge['badgePrice'] ?? 0;
            $formattedBadgePrice = $contextManager->formatNumber($badgePrice);

            $badgeExemplary = $badge['totalInCirculation'] ?? '...';
            $badgesFound = true;

            echo '
            <div data-type="badge" data-id="' . $badgeCode . '"
                class="moduleCenterInventoryBadgeBubbles moduleCenterInventoryObject">
                <div class="moduleCenterInventoryBadgeHeaderBox">
                    <div class="moduleCenterInventoryBadgeIcon">
                        <img alt="Badge image"
                            src="../../../../assets/img/center/ba.png">
                    </div>
                    <div class="moduleCenterInventoryBadgeTitle">' . $securityManager->sanitize($badgeTitle) . '</div>
                </div>
                <div class="moduleCenterInventoryBadgeImage">
                    <img class="moduleCenterInventoryBadgeImagePlace"
                        src="https://cdm.habboworld.be/c_images/album1584/' . $badgeCode . '.gif">
                </div>
                <div class="moduleCenterInventoryBadgeFooterBox">
                    <div class="moduleCenterInventoryBadgeExemplaryBox">
                        <div class="moduleCenterInventoryBadgeTextExemplary">
                            ' . $badgeExemplary . ' exemplaires
                        </div>
                    </div>
                    <div class="moduleCenterInventoryBadgePriceBox">
                        <div class="moduleCenterInventoryBadgePriceD">' . $formattedBadgePrice . '</div>
                        <div class="moduleCenterInventoryBadgePriceImageD"></div>
                    </div>
                </div>
            </div>
            ';
        }

        if (!$badgesFound) {
            echo '<div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">Cette section est vide pour le moment.</div></div>';
        }
        ?>
    </div>
</div>
<script>
    import('<?= ContextManager::fileTime('/modules/center/inventory/module-center-inventory-object.js'); ?>').then((obj) => new obj.ModuleCenterInventoryObject());
</script>