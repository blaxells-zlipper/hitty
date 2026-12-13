<?php
require_once dirname(__DIR__, 2) . '/global/global.php';

$articles = [];

$search = !empty($_GET['search']) ? $_GET['search'] : null;

$sql = "SELECT * FROM habboworld_news 
        WHERE (:search IS NULL OR title LIKE :title)
        ORDER BY created_at DESC 
        LIMIT 12";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    'title' => "%" . $search . "%",
    'search' => $search
]);

$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($articles) {
    foreach ($articles as $article) {
        $id = $securityManager->sanitize($article['id']);
        $title = $securityManager->sanitize($article['title']);
        $image = $securityManager->sanitize($article['image_url']);
        $url = $contextManager->generateSeoUrl($article['title']);
        $created_at = $contextManager->time_ago($article['created_at']);
        echo '<a href="/news/' . $id . '-' . $url . '">
            <div class="newsBubbleNews">
                <div class="newsBubbleNewsHigh">
                    <img src="' . $image . '"/>
                    <div class="newsBubbleNewsDate">
                        <div class="homeNewsBodyContainerBubbleImageTimeIcon"></div>
                        <span>' . $created_at . '</span>
                    </div>
                </div>
                <div class="newsBubbleNewsDown">
                    <span class="newsBubbleNewsDownText">' . $title . '</span>
                </div>
            </div>
        </a>';
    }
}
