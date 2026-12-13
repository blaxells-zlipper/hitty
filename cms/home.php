<?php
require_once __DIR__ . '/website/global/global.php';

if (!$userManager->checkSessionPlayerId()) {
    header('Location: /index');
    exit;
}

$userManager->checkUserAccess();

$alerts = [];
$articles = [];
?>
<!DOCTYPE html>
<html class="webHtml <?= $userManager->userTheme(); ?>" lang="es">

<head>
    <title><?= SITE_NAME; ?> - Inicio</title>
    <meta charset="utf-8">
    <meta name="robots" content="index,follow,all" />
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="turbolinks-cache-control" content="no-cache">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    <meta name="apple-mobile-web-app-title" content="<?= SITE_NAME; ?>">
    <meta name="application-name" content="<?= SITE_NAME; ?>">
    <link rel="canonical" href="<?= SITE_URL; ?>/" hreflang="es" />
    <meta name="Language" content="Spanish" />
    <link rel="dns-prefetch" href="<?= SITE_URL; ?>/" />
    <meta name="Habbo" content="Habbo" />
    <meta name="<?= SITE_NAME; ?>" content="<?= SITE_NAME; ?>" />
    <meta name="theme-color" content="#ffb515">

    <link rel="icon" type="image/x-icon" href="/favicon.ico">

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
        <div class="settingsPopup"></div>

        <?php require_once PATH . '/modules/profile/ModuleProfiles.php'; ?>
        <div class="center homeProfileCenter">
            <div class="home">
                <?php
                $sql = "SELECT * FROM habboworld_informations ORDER BY type, created_at DESC LIMIT 3";
                $stmt = $pdo->prepare($sql);
                $stmt->execute();

                $alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($alerts as $alert) {
                    $body = $alert['body'];
                    $type = ($alert['type'] ?? "") === "Normal" ? "" : "Important";
                    $typeTitle = ($alert['type'] === "Normal") ? "Información importante" : "Anuncio del Hotel";
                    echo '<div class="homeInformation' . $type . '">
                        <div class="homeInformationAvatar">
                            <div class="homeInformationImage"></div>
                        </div>
                        <div class="homeInformationContainer">
                            <div class="homeInformationContainerTitle">' . $typeTitle . '</div>
                            <div class="homeInformationContainerText">
                                <p>' . htmlspecialchars_decode($body) . '</p>
                            </div>
                        </div>
                    </div>';
                }
                ?>

                <div class="homeNews">
                    <div class="homeNewsHead">
                        <div class="homeNewsHeadImage"></div>
                        <div class="homeNewsHeadTitle">Últimas noticias</div>
                    </div>

                    <div class="homeNewsBody" style="display: flex; flex-wrap: wrap; gap: 15px; padding: 0 16px 16px 16px;">
                        <?php
                        $sql = "SELECT * FROM habboworld_news ORDER BY created_at DESC LIMIT 6";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute();

                        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($articles as $article) {
                            $id = $securityManager->sanitize($article['id']);
                            $title = $securityManager->sanitize($article['title']);
                            $image = $securityManager->sanitize($article['image_url']);
                            $url = $contextManager->generateSeoUrl($article['title']);
                            $created_at = $contextManager->time_ago($article['created_at'], true);
                            echo '
                            <a href="/news/' . $id . '-' . $url . '"
                            class="homeNewsBodyContainer" style="width: calc(50% - 8px); text-decoration: none;">
                            <div class="homeNewsBodyContainerBubble" style="width: 100%; height: 110px;">
                                <img class="homeNewsBodyContainerBubbleImage" src="' . $image . '" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.src=\'/assets/img/empty.png\'" />
                                <div class="homeNewsBodyContainerBubbleImageTime">
                                    <div class="homeNewsBodyContainerBubbleImageTimeIcon"></div>
                                    ' . $created_at . '
                                </div>
                            </div>
                            <div class="homeNewsBodyContainerBox" style="width: 100%;">
                                <div class="homeNewsBodyContainerBoxTitle" style="color: var(--city-black); font-weight: 500;">' . $title . ' </div>
                            </div>
                            </a>
                            ';
                        }
                        ?>
                    </div>
                </div>

                <a href="/news" class="homeMore" style="margin-top: 15px;">Ver todas las noticias</a>
            </div>
        </div>
    </div>
</body>

</html>
