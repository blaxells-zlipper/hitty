<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';

if (!empty($_GET['playerId'])) {
    $playerId = $_GET['playerId'];
    $sql = "SELECT * FROM users WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $playerId]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) exit;
} else {
    exit;
}
?>

<div class="moduleProfileFriends ScrollBox">
    <div class="moduleProfileFriendsBody">
        <?php
        // Récupération des relations d’amitié
        $sqlFriends = "SELECT * FROM messenger_friendships WHERE user_one_id = :user_id OR user_two_id = :user_id2";
        $stmtFriends = $pdo->prepare($sqlFriends);
        $stmtFriends->execute(['user_id' => $user['id'], 'user_id2' => $user['id']]);
        $friends = $stmtFriends->fetchAll(PDO::FETCH_ASSOC);

        if (!$friends) {
            echo '
            <div class="Empty">
                <div class="FrankIcon"></div>
                <div class="EmptyText">Este usuario no tiene amigos.</div>
            </div>';
        } else {
            $shown = [];
            $friendIds = [];

            // Détermination des IDs des amis
            foreach ($friends as $friend) {
                $userOne = (int)$friend['user_one_id'];
                $userTwo = (int)$friend['user_two_id'];
                $currentUserId = (int)$user['id'];
                $userId = ($userOne === $currentUserId) ? $userTwo : $userOne;

                if (!in_array($userId, $shown)) {
                    $shown[] = $userId;
                    $friendIds[] = $userId;
                }
            }

            if (!empty($friendIds)) {
                $placeholders = implode(',', array_fill(0, count($friendIds), '?'));
                $sql = "SELECT id, username, look, online, motto FROM users WHERE id IN ($placeholders)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($friendIds);
                $friendData = $stmt->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

                foreach ($friendIds as $userId) {
                    if (!isset($friendData[$userId])) continue;

                    $data = $friendData[$userId];
                    $status = ($data['online'] > 0) ? 'On' : 'Off';
                    $motto = $securityManager->sanitize($data['motto']) ?? '...';

                    echo '
                    <div data-id="' . $userId . '" class="moduleProfileFriendsBox">
                        <div class="moduleProfileFriendsContainer">
                            <div class="moduleProfileFriendsBoxAvatar">
                                <img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=' . $data['look'] . '&direction=2&head_direction=3" class="AvatarFigure" loading="lazy"/>
                            </div>
                            <div class="moduleProfileFriends' . $status . 'line"></div>
                            <div class="moduleProfileFriendsPseudo">' . $data['username'] . '</div>
                            <div class="moduleProfileFriendsMotto">' . $motto . '</div>
                        </div>
                    </div>';
                }
            }
        }
        ?>
    </div>
</div>

<script>
    import('<?= ContextManager::fileTime('/modules/profile/friends/module-profile-friends.js'); ?>')
        .then((obj) => new obj.ModuleProfileFriends());
</script>