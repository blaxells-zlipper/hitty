<?php
require_once __DIR__ . '/website/global/global.php';
$userManager->checkUserAccess();

$articles = [];

$newsId = $_GET['newsId'] ?? null;
if (!$newsId && isset($_SERVER['REQUEST_URI'])) {
    $reqPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (preg_match('#^/news/([0-9]+)#', $reqPath, $matches)) {
        $newsId = (int)$matches[1];
    }
}

$sql = $newsId ? "SELECT * FROM habboworld_news WHERE id = :id" : "SELECT * FROM habboworld_news ORDER BY id DESC LIMIT 1";
$stmt = $pdo->prepare($sql);
$params = $newsId ? ['id' => $newsId] : [];
$stmt->execute($params);
$news = $stmt->fetch(PDO::FETCH_ASSOC);

if ($newsId && !$news) {
    $stmt = $pdo->prepare("SELECT * FROM habboworld_news ORDER BY id DESC LIMIT 1");
    $stmt->execute();
    $news = $stmt->fetch(PDO::FETCH_ASSOC);
}

$title = ($news && !empty($news['title'])) ? $news['title'] . " - " . SITE_NAME : SITE_NAME . " - Noticias";
?>
<!DOCTYPE html>
<html class="webHtml <?= $userManager->userTheme(); ?>" lang="es">

<head>
    <title><?= $title; ?> </title>
    <meta charset="utf-8">
    <meta name="robots" content="index,follow,all" />
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="turbolinks-cache-control" content="no-cache">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    <meta name="apple-mobile-web-app-title" content="<?= SITE_NAME; ?>">
    <meta name="application-name" content="<?= SITE_NAME; ?>">
    <link rel="canonical" href="<?= SITE_URL; ?>/" hreflang="fr-FR" />
    <meta name="Geography" content="France" />
    <meta name="country" content="France" />
    <meta hreflang="FR" name="Language" content="French" />
    <link rel="dns-prefetch" href="<?= SITE_URL; ?>/" />
    <meta name="Habbo" content="Habbo" />
    <meta name="<?= SITE_NAME; ?>" content="<?= SITE_NAME; ?>" />
    <meta name="identifier-url" content="<?= SITE_URL; ?>/" />
    <meta name="category" content="Habbo">
    <meta name="Author" content="Mirlyn" />
    <meta name="Copyright" content="<?= SITE_NAME; ?>" />
	<meta name="google-site-verification" content="<?= GOOGLE_VERIFICATION; ?>" />
    <meta name="theme-color" content="#ffb515">
	<meta name="description" content="<?= SITE_NAME; ?> est un jeu en ligne Habbo totalement gratuit où tu pourras rencontrer de nouvelles personnes et te faire de nouveaux amis comme sur Habbo.">
    <meta name="keywords" content="<?= SITE_NAME; ?>, Habbo, Habbocity, Habboz, Habbix, Wibbo, rétro habbo, habbo rétro, jeu comme habbo">
    <meta property="og:title" content="<?= SITE_NAME; ?> - Nouveau monde Habbo | Le sublime jeu Habbo">
    <meta property="og:description" content="<?= SITE_NAME; ?> est un jeu en ligne Habbo totalement gratuit où tu pourras rencontrer de nouvelles personnes et te faire de nouveaux amis comme sur Habbo.">
    <meta property="og:site_name" content="<?= SITE_NAME; ?>">
    <meta property="og:image" content="<?= ASSETS_PATH; ?>/img/logohwmetakey.png">
    <meta name="twitter:card" content="<?= SITE_NAME; ?>">
    <meta name="twitter:site" content="@<?= TWITTER; ?>">
    <script type="application/ld+json">
        {
            "@context": "http://schema.org",
            "@type": "Organization",
            "name": "<?= SITE_NAME; ?>",
            "url": "<?= SITE_URL; ?>",
            "logo": "<?= ASSETS_PATH; ?>/img/logohwmetakey.png",
            "sameAs": [
                "https://www.facebook.com/<?= FACEBOOK; ?>/",
                "https://x.com/<?= TWITTER; ?>"
            ],
            "aggregateRating": {
                "@type": "AggregateRating",
                "ratingValue": "4.8",
                "reviewCount": "720"
            },
            "review": {
                "@type": "Review",
                "reviewRating": {
                    "@type": "Rating",
                    "ratingValue": "4.8"
                },
                "author": {
                    "@type": "Person",
                    "name": "Manon"
                },
                "datePublished": "2024-11-08",
                "reviewBody": "J'adore <?= SITE_NAME; ?> ! La communauté de ce jeu Habbo est superbe et le site est remarquable. Inscris-toi dès maintenant sur <?= SITE_URL; ?>/register"
            }
        }
    </script>

    <link rel="icon" type="image/x-icon" href="https://www.habboworld.be/favicon.ico">

    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/style/style.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/style/theme.css'); ?>">

    <link rel="stylesheet" href="<?= ContextManager::fileTime('/website/website.css'); ?>">


    <link rel="stylesheet" href="<?= ContextManager::fileTime('/website/global/header/header.css'); ?>">


    <!-- Load modules -->
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/modules/modules.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/modules/center/modules-center.css'); ?>">

    <!-- Load assets -->
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/comp/tabs/comp-tabs.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/comp/loader/comp-loader.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/comp/popup/comp-popup.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/comp/notification/comp-notification.css'); ?>">


    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/comp/editor/hitty-editor.css'); ?>">
    <script src="<?= ContextManager::fileTime('/assets/comp/editor/hitty-editor.js'); ?>" type="text/javascript"></script>
    <script src="<?= ContextManager::fileTime('/assets/js/jquery.js'); ?>" type="text/javascript"></script>
    <script type="module" src="<?= ContextManager::fileTime('/website/website.js'); ?>" crossorigin="anonymous"></script>
</head>

<body class="webBody">
    <?php require_once __DIR__ . '/website/global/header/header.php'; ?>
    <div class="webContainer">
        <div class="floater">
            <div class="left leftNoBorder">
                <div class="news">
                    <div class="newsBox ScrollBox">
                        <?php
                        $sql = "SELECT * FROM habboworld_news ORDER BY created_at DESC LIMIT 12";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute();

                        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($articles as $article) {
                            $id = $securityManager->sanitize($article['id']);
                            $title = $securityManager->sanitize($article['title']);
                            $image = $securityManager->sanitize($article['image_url']);
                            $url = $contextManager->generateSeoUrl($article['title']);
                            $created_at = $contextManager->time_ago($article['created_at']);
                            echo '
                            <a href="/news/' . $id . '-' . $url . '">
                                <div class="newsBubbleNews">
                                    <div class="newsBubbleNewsHigh">
                                        <img src="' . $image . '" />
                                        <div class="newsBubbleNewsDate">
                                            <div class="homeNewsBodyContainerBubbleImageTimeIcon"></div>
                                            <span>' . $created_at . '</span>
                                        </div>
                                    </div>
                                    <div class="newsBubbleNewsDown">
                                        <span class="newsBubbleNewsDownText">' . $title . ' </span>
                                    </div>
                                </div>
                            </a>
                            ';
                        }
                        ?>
                    </div>
                    <div class="newsSearchBox">
                        <div class="newsSearchBoxBubble">
                            <div class="newsSearchBoxBubbleLeft">
                                <input type="text" class="newsSearchBoxWrite"
                                    placeholder="Buscar otra noticia...">
                            </div>
                            <div class="newsSearchBoxBubbleRight">
                                <div class="newsSearchBoxIcon"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<style>
	img{
		margin:auto!important
	}
</style>

        <?php if ($news) : ?>
            <div class="center centerLarge">
                <div class="newsArticleContainer">
                    <div class="newsArticleBackground" style="background-image: url(<?= $news['image_url']; ?>);">
                        <h1 class="newsArticleBackgroundTitle">
                            <?= $news['title']; ?> </h1>
                        <?php
                        $authorId = (int)$news['user_id'];
                        $authorName = $securityManager->sanitize($userManager->getUserColumn($authorId, 'username'));
                        $authorLook = $userManager->getUserColumn($authorId, 'look');
                        $customAvatar = $userManager->getHWUserColumn($authorId, 'avatar_url');

                        if (!empty($customAvatar)) {
                            $avatarImgUrl = SITE_URL . '/uploads/avatars/' . $customAvatar;
                        } else {
                            $avatarImgUrl = 'https://www.habbo.com/habbo-imaging/avatarimage?figure=' . $authorLook . '&head_direction=2&headonly=1&size=l';
                        }
                        ?>
                        <a href="/profil/<?= $authorName; ?>">
                            <div class="newsArticleBackgroundAuthor">
                                <div class="newsArticleBackgroundAuthorAvatar"
                                    style="background-image: url('<?= $avatarImgUrl; ?>');"></div>
                                por <?= $authorName; ?>
                            </div>
                        </a>
                    </div>
                    <article class="newsArticle">
                        <p>
                            <?= $news['body']; ?>
                        </p>
                    </article>
                    <div class="newsArticleDate">
                        <div class="newsArticleDateIcon"></div>
                        <span><?= $contextManager->time_ago($news['created_at'], true); ?> por <a href="/profil/<?= $userManager->getUserColumn($news['user_id'], 'username'); ?>"><?= $userManager->getUserColumn($news['user_id'], 'username'); ?></a></span>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <script type="text/javascript">
            import('<?= ContextManager::fileTime('/website/news/news.js'); ?>').then((obj) => new obj.News());
        </script>
    </div>
</body>

</html>