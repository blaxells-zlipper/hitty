<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';

if (!empty($_GET['playerId'])) {
    $playerId = $_GET['playerId'];
    $sql = "SELECT * FROM users WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $playerId]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        exit;
    }
} else {
    exit;
}
?>
<div class="moduleProfileRooms ScrollBox">
    <div class="moduleProfileRoomsBody">
        <?php
        $sqlForums = "SELECT f.*, 
       (SELECT COUNT(*) FROM habboworld_forum_views v WHERE v.forum_id = f.id) AS forumView
        FROM habboworld_forums f
        WHERE f.user_id = :user_id AND f.is_draft = 0
        ";
        $stmtForums = $pdo->prepare($sqlForums);
        $stmtForums->execute(['user_id' => $user['id']]);
        $forums = $stmtForums->fetchAll(PDO::FETCH_ASSOC);

        if (!$forums) {
            echo '
        <div class="Empty">
            <div class="FrankIcon"></div>
            <div class="EmptyText">Este usuario aún no ha publicado en el foro.</div>
        </div>';
        }

        foreach ($forums as $forum) {
            $forumId = $forum['id'];
            $forumUrl = $contextManager->generateSeoUrl($forum['title']);
            $forumTitle = $forum['title'];
            $forumView = $forum['forumView'] ?? 0;
            $forumActivity = $contextManager->time_ago($forum['update_at'], true);
            $forumStatus = ($forum['is_close'] == 0) ? '<div class="moduleProfileStatutOpen"></div>' : '<div class="moduleProfileStatutClosed"></div>';
            echo '
            <a target="_blank"
                   href="' . SITE_URL . '/forum/' . $forumId . '-' . $forumUrl . '">
                    <div class="moduleProfileTopicsContainer">
                                                    ' . $forumStatus . '
                        
                        <div class="moduleProfileTopicsTitle">' . $forumTitle . ' </div>

                        <div class="moduleProfileTopicsViewIcon"></div>
                        <div class="moduleProfileTopicsView">' . $forumView . ' vistas</div>

                        <div class="moduleProfileTopicsTimeIcon"></div>
                        <div class="moduleProfileTopicsTime">' . $forumActivity . '</div>
                    </div>
                </a>
            ';
        }
        ?>
    </div>
</div>