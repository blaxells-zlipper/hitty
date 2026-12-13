<?php
require_once dirname(__DIR__, 2) . '/global/global.php';

$supports = [];
if ($userManager->checkSessionPlayerId()) {
    $search = !empty($_GET['search']) ? $_GET['search'] : null;

    $sql = "SELECT 
    f.*, 
    (SELECT COUNT(*) FROM habboworld_support_comments c WHERE c.support_id = f.id) AS comments_count
FROM habboworld_supports f
WHERE (:search IS NULL OR f.title LIKE :title) AND f.user_id = :user_id
ORDER BY f.update_at DESC
LIMIT 51;
";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'user_id' => $userSID,
        'title' => "%" . $search . "%",
        'search' => $search
    ]);

    $supports = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($supports) {
        foreach ($supports as $support) {
            $id = $securityManager->sanitize($support['id']);
            $url = $contextManager->generateSeoUrl($support['title']);
            $look = $userManager->getUserColumn($support['user_id'], 'look');
            $status = ($userManager->getUserColumn($support['user_id'], 'online') == 1) ? "On" : "Off";
            $title = $securityManager->sanitize($support['title']);
            $category = match ($support['category_id']) {
                21 => "Reportar usuario",
                22 => "Reclutamiento",
                23 => "Preguntas y dudas",
                24 => "Problemas de cuenta",
                default => "Categoría no encontrada",
            };
            $last_activity = "Última actividad " . strtolower($contextManager->time_ago($support['update_at'], true));
            $closed = ($support['is_close'] == 0) ? '' : '<div class="forumTopicsBubbleClosedIcon"></div>';
            $comments = $support['comments_count'] ?? 0;
            echo "
        <a href='/support/$id-$url' class='forumTopicsBubble'>
            <div class='forumTopicsBubbleIcons'>$closed</div>
            <div class='forumAvatar'>
                <div class='forumAvatarBubble'><img src='https://www.habbo.com/habbo-imaging/avatarimage?figure=$look&direction=2&head_direction=2' class='AvatarFigureCustom' /></div>
                <div class='forumPlayer{$status}line'></div>
            </div>
            <div class='forumData'>
                <div class='forumDataTitle'>$title</div>
                <div class='forumDataActivity'>Categoría: $category <br>$last_activity</div>
            </div>
            <div class='forumView'>
                <div class='forumViewBar'></div>
                <div class='forumViewIcon'>
                    <div class='forumViewIconChat'></div>
                    <div class='forumViewText'>$comments</div>
                </div>
            </div>
        </a>";
        }
    } else {
        echo '<div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">No se encontraron tickets para la búsqueda: ' . $securityManager->sanitize($search) . '</div></div>';
    }
} else {
    echo '<div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">No se encontraron tickets para la búsqueda: ' . $securityManager->sanitize($search) . '</div></div>';
}
