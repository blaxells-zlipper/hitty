<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once dirname(__DIR__, 3) . '/website/global/global.php';
?>
<div class="moduleGamerBox">
    <div class="moduleGamerBubbleTime">
        <span class="moduleGamerBubbleTimeTitle">Richesse badges</span>
        <div class="moduleGamerBubbleTimeIcon"></div>
    </div>
    <div class="moduleGamerBubbleClassement">
        <div class="moduleGamerClassementBox">
            <?php
            $sql = "
                SELECT 
                    u.id AS user_id,
                    u.username,
                    u.look,
                    SUM(hb.cost_points) AS total_badge_value
                FROM users_badges ub
                JOIN habboworld_economy_badges hb ON ub.badge_code = hb.badge_code
                JOIN users u ON ub.user_id = u.id
                GROUP BY ub.user_id
                ORDER BY total_badge_value DESC
                LIMIT 1
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $wealths = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $i = 1;
            foreach ($wealths as $wealth) {
                echo '<a href="/profil/' . htmlspecialchars($wealth['username']) . '">
                    <div class="moduleGamerClassement">
                        <div class="moduleGamerClassementLeft">
                            <div class="moduleGamerClassementAvatar">
                                <img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=' . htmlspecialchars($wealth['look']) . '&head_direction=2">
                            </div>
                        </div>
                        <div class="moduleGamerClassementCenter">
                            <div class="moduleGamerClassementUsername">' . htmlspecialchars($wealth['username']) . '</div>
                            <div class="moduleGamerClassementPointsBox">
                                <div class="moduleGamerClassementPointsIcon moduleGamerClassementPointsIconWealth"></div>
                                <div class="moduleGamerClassementPointsText">' . $contextManager->formatNumber($wealth['total_badge_value']) . ' diamants</div>
                            </div>
                        </div>
                        <div class="moduleGamerClassementRight">
                            <span class="moduleGamerClassementRounder">' . $i++ . '</span>
                        </div>
                    </div>
                </a>';
            }
            ?>
        </div>
    </div>
</div>

<div class="moduleGamerBox">
    <div class="moduleGamerBubbleTime">
        <span class="moduleGamerBubbleTimeTitle">Richesse rares</span>
        <div class="moduleGamerBubbleTimeIcon"></div>
    </div>
    <div class="moduleGamerBubbleClassement">
        <div class="moduleGamerClassementBox">
            <?php
            $sql = "
                SELECT 
                    u.id AS user_id,
                    u.username,
                    u.look,
                    SUM(ci.cost_points) AS total_wealth
                FROM items i
                JOIN catalog_items ci ON i.item_id = ci.item_ids
                JOIN users u ON i.user_id = u.id
                WHERE i.item_id IN (SELECT item_id FROM habboworld_economy_rares)
                GROUP BY i.user_id
                ORDER BY total_wealth DESC
                LIMIT 1
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $wealths = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $i = 1;
            foreach ($wealths as $wealth) {
                echo '<a href="/profil/' . htmlspecialchars($wealth['username']) . '">
                    <div class="moduleGamerClassement">
                        <div class="moduleGamerClassementLeft">
                            <div class="moduleGamerClassementAvatar">
                                <img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=' . htmlspecialchars($wealth['look']) . '&head_direction=2">
                            </div>
                        </div>
                        <div class="moduleGamerClassementCenter">
                            <div class="moduleGamerClassementUsername">' . htmlspecialchars($wealth['username']) . '</div>
                            <div class="moduleGamerClassementPointsBox">
                                <div class="moduleGamerClassementPointsIcon moduleGamerClassementPointsIconWealth"></div>
                                <div class="moduleGamerClassementPointsText">' . $contextManager->formatNumber($wealth['total_wealth']) . ' diamants</div>
                            </div>
                        </div>
                        <div class="moduleGamerClassementRight">
                            <span class="moduleGamerClassementRounder">' . $i++ . '</span>
                        </div>
                    </div>
                </a>';
            }
            ?>
        </div>
    </div>
</div>
