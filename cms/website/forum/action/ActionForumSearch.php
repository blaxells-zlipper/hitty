<?php
require_once dirname(__DIR__, 2) . '/global/global.php';

$forums = [];

$search = !empty($_GET['search']) ? $securityManager->sanitize($_GET['search']) : null;

$sql = "SELECT 
    f.*, 
    (SELECT COUNT(*) FROM habboworld_forum_views v WHERE v.forum_id = f.id) AS views_count, 
    (SELECT COUNT(*) FROM habboworld_forum_comments c WHERE c.forum_id = f.id) AS comments_count
FROM habboworld_forums f
WHERE (:search IS NULL OR f.title LIKE :title)
ORDER BY f.update_at DESC
LIMIT 51;
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    'title' => "%" . $search . "%",
    'search' => $search
]);

$forums = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($forums) {
    foreach ($forums as $forum) {
        $id = $securityManager->sanitize($forum['id']);
        $url = $contextManager->generateSeoUrl($forum['title']);
        $look = $userManager->getUserColumn($forum['user_id'], 'look');
        $status = ($userManager->getUserColumn($forum['user_id'], 'online') == 1) ? "On" : "Off";
        $title = $securityManager->sanitize($forum['title']);
        $last_activity = ($forum['is_draft'] == 0) ? "Última actividad " . strtolower($contextManager->time_ago($forum['update_at'], true)) : "No publicado";
        $pin = ($forum['is_pin'] == 1) ? '<div class="forumTopicsBubbleEpingleIcon"></div>' : '';
        $closed = ($forum['is_close'] == 0) ? '' : '<div class="forumTopicsBubbleClosedIcon"></div>';
        $views = $forum['views_count'] ?? 0;
        $comments = $forum['comments_count'] ?? 0;
        echo "
        <a href='/forum/$id-$url' class='forumTopicsBubble'>
            $pin
            <div class='forumTopicsBubbleIcons'>$closed</div>
            <div class='forumAvatar'>
                <div class='forumAvatarBubble'><img src='https://www.habbo.com/habbo-imaging/avatarimage?figure=$look&direction=2&head_direction=2' class='AvatarFigureCustom' /></div>
                <div class='forumPlayer{$status}line'></div>
            </div>
            <div class='forumData'>
                <div class='forumDataTitle'>$title</div>
                <div class='forumDataActivity'>$last_activity</div>
            </div>
            <div class='forumView'>
                <div class='forumViewBar'></div>
                <div class='forumViewIcon'>
                    <div class='forumViewIconChat'></div>
                    <div class='forumViewText'>$comments</div>
                </div>
                <div class='forumViewIcon'>
                    <div class='forumViewIconEyes'></div>
                    <div class='forumViewText'>$views</div>
                </div>
            </div>
        </a>";
    }
} else {
    echo '<div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">No se encontraron temas para la búsqueda: ' . $search . '</div></div>';
}
