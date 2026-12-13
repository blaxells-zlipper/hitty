<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';

$gamers = [];
?>
<div class="moduleGamerBox">
    <div class="moduleGamerBubbleTime">
        <span class="moduleGamerBubbleTimeTitle">Il y a deux mois</span>
        <div class="moduleGamerBubbleTimeIcon"></div>
    </div>
    <div class="moduleGamerBubbleClassement">
        <div class="moduleGamerClassementBox">
            <?php
            $twoMonthsAgo = date("Y-m", strtotime("-2 months"));
            $sql = "SELECT id, user_id, points, created_at 
                FROM habboworld_prestiges
                WHERE type = :type AND created_at = :created_at
                ORDER BY points DESC
                LIMIT 30";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['type' => "forum", 'created_at' => $twoMonthsAgo]);
            $i = 0;
            $gamers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($gamers as $gamer) {
                $username = $userManager->getUserColumn($gamer['user_id'], 'username');
                $look = $userManager->getUserColumn($gamer['user_id'], 'look');
                $points = $gamer['points'];
                $i++;
                echo '
                <a href="/profil/' . $username . '">
                    <div class="moduleGamerClassement">
                        <div class="moduleGamerClassementLeft">
                            <div class="moduleGamerClassementAvatar">
                                <img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=' . $look . '&head_direction=2">
                            </div>
                        </div>
                        <div class="moduleGamerClassementCenter">
                            <div class="moduleGamerClassementUsername">' . $username . '</div>
                            <div class="moduleGamerClassementPointsBox">
                                <div class="moduleGamerClassementPointsIcon moduleGamerClassementPointsIconForum"></div>
                                <div class="moduleGamerClassementPointsText">' . $points . ' messages</div>
                            </div>
                        </div>
                        <div class="moduleGamerClassementRight">
                            <span class="moduleGamerClassementRounder">' . $i . '</span>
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
        <span class="moduleGamerBubbleTimeTitle">Il y a un mois</span>
        <div class="moduleGamerBubbleTimeIcon"></div>
    </div>
    <div class="moduleGamerBubbleClassement">
        <div class="moduleGamerClassementBox">
            <?php
            $twoMonthsAgo = date("Y-m", strtotime("-1 months"));
            $sql = "SELECT id, user_id, points, created_at 
                FROM habboworld_prestiges
                WHERE type = :type AND created_at = :created_at
                ORDER BY points DESC
                LIMIT 30";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['type' => "forum", 'created_at' => $twoMonthsAgo]);
            $i = 0;
            $gamers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($gamers as $gamer) {
                $username = $userManager->getUserColumn($gamer['user_id'], 'username');
                $look = $userManager->getUserColumn($gamer['user_id'], 'look');
                $points = $gamer['points'];
                $i++;
                echo '
                <a href="/profil/' . $username . '">
                    <div class="moduleGamerClassement">
                        <div class="moduleGamerClassementLeft">
                            <div class="moduleGamerClassementAvatar">
                                <img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=' . $look . '&head_direction=2">
                            </div>
                        </div>
                        <div class="moduleGamerClassementCenter">
                            <div class="moduleGamerClassementUsername">' . $username . '</div>
                            <div class="moduleGamerClassementPointsBox">
                                <div class="moduleGamerClassementPointsIcon moduleGamerClassementPointsIconForum"></div>
                                <div class="moduleGamerClassementPointsText">' . $points . ' messages</div>
                            </div>
                        </div>
                        <div class="moduleGamerClassementRight">
                            <span class="moduleGamerClassementRounder">' . $i . '</span>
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
        <span class="moduleGamerBubbleTimeTitle">Ce mois-ci</span>
        <div class="moduleGamerBubbleTimeIcon"></div>
    </div>
    <div class="moduleGamerBubbleClassement">
        <div class="moduleGamerClassementBox">
            <?php
            $twoMonthsAgo = date("Y-m");
            $sql = "SELECT user_id, COUNT(*) as points
            FROM habboworld_forum_comments
            GROUP BY user_id
            ORDER BY points DESC
            LIMIT 30";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $i = 0;
            $gamers = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($gamers as $gamer) {
                $username = $userManager->getUserColumn($gamer['user_id'], 'username');
                $look = $userManager->getUserColumn($gamer['user_id'], 'look');
                $points = $gamer['points'];
                $i++;
                echo '
                <a href="/profil/' . htmlspecialchars($username) . '">
                    <div class="moduleGamerClassement">
                        <div class="moduleGamerClassementLeft">
                            <div class="moduleGamerClassementAvatar">
                                <img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=' . htmlspecialchars($look) . '&head_direction=2">
                            </div>
                        </div>
                        <div class="moduleGamerClassementCenter">
                            <div class="moduleGamerClassementUsername">' . htmlspecialchars($username) . '</div>
                            <div class="moduleGamerClassementPointsBox">
                                <div class="moduleGamerClassementPointsIcon moduleGamerClassementPointsIconForum"></div>
                                <div class="moduleGamerClassementPointsText">' . $points . ' messages</div>
                            </div>
                        </div>
                        <div class="moduleGamerClassementRight">
                            <span class="moduleGamerClassementRounder">' . $i . '</span>
                        </div>
                    </div>
                </a>';
            }
            ?>

        </div>
    </div>
</div>