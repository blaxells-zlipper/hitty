<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';

$actives = [];
?>

<div class="moduleGamerBox">
    <div class="moduleGamerBubbleTime">
        <span class="moduleGamerBubbleTimeTitle">Les plus respectés</span>
        <div class="moduleGamerBubbleTimeIcon"></div>
    </div>
    <div class="moduleGamerBubbleClassement">
        <div class="moduleGamerClassementBox">
            <?php
            $sql = "SELECT us.user_id, us.respects_received AS respects 
            FROM users_settings us
            ORDER BY us.respects_received DESC
            LIMIT 100";

            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $respects = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $i = 0;

            foreach ($respects as $respect) {
                $username = $userManager->getUserColumn($respect['user_id'], 'username');
                $look = $userManager->getUserColumn($respect['user_id'], 'look');
                $points = $respect['respects'];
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
                                <div class="moduleGamerClassementPointsIcon moduleGamerClassementPointsIconActiveRespects"></div>
                                <div class="moduleGamerClassementPointsText">' . $points . ' respects</div>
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
        <span class="moduleGamerBubbleTimeTitle">Temps de jeu</span>
        <div class="moduleGamerBubbleTimeIcon"></div>
    </div>
    <div class="moduleGamerBubbleClassement">
        <div class="moduleGamerClassementBox">
            <?php
            $sql = "SELECT us.user_id, us.online_time AS onlineTime 
            FROM users_settings us
            ORDER BY us.online_time DESC
            LIMIT 100";

            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $onlines = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $i = 0;

            foreach ($onlines as $online) {
                $username = $userManager->getUserColumn($online['user_id'], 'username');
                $look = $userManager->getUserColumn($online['user_id'], 'look');
                $points = $userManager->formatPlayTime($online['user_id']);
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
                                <div class="moduleGamerClassementPointsIcon moduleGamerClassementPointsIconActiveOnline"></div>
                                <div class="moduleGamerClassementPointsText">' . $points . '</div>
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
        <span class="moduleGamerBubbleTimeTitle">Top winwins de la saison</span>
        <div class="moduleGamerBubbleTimeIcon"></div>
    </div>
    <div class="moduleGamerBubbleClassement">
        <div class="moduleGamerClassementBox">
            <?php
            $sql = "SELECT us.user_id, us.achievement_score AS achievement
            FROM users_settings us
            ORDER BY us.achievement_score DESC
            LIMIT 100";

            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $onlines = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $i = 0;

            foreach ($onlines as $online) {
                $username = $userManager->getUserColumn($online['user_id'], 'username');
                $look = $userManager->getUserColumn($online['user_id'], 'look');
                $points = $online['achievement'];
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
                                <div class="moduleGamerClassementPointsIcon moduleGamerClassementPointsIconActiveWinwins"></div>
                                <div class="moduleGamerClassementPointsText">' . $points . ' winwins</div>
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