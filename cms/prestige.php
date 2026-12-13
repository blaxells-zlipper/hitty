<?php
require_once __DIR__ . '/website/global/global.php';
$userManager->checkUserAccess();
?>
<!DOCTYPE html>
<html class="webHtml <?= $userManager->userTheme(); ?>" lang="fr">

<head>
    <title><?= SITE_NAME; ?> - Prestiges</title>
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
        <?php require_once __DIR__ . '/modules/profile/ModuleProfiles.php'; ?>
        <div class="center centerLarge prestigeCenter">
            <div class="content">
                <div class="moduleGamer">

                    <div class="moduleGamerMenu">
                        <div class="moduleGamerMenuButton moduleGamerMenuButtonGamers">
                            <div class="moduleGamerMenuButtonText">Gamers</div>
                            <div class="moduleGamerMenuIcon moduleGamerMenuIconGamer"></div>
                        </div>
                        <div class="moduleGamerMenuButton moduleGamerMenuButtonWealth">
                            <div class="moduleGamerMenuButtonText">Riches</div>
                            <div class="moduleGamerMenuIcon moduleGamerMenuIconRiches"></div>
                        </div>
                        <div class="moduleGamerMenuButton moduleGamerMenuButtonForum">
                            <span class="moduleGamerMenuButtonText">Forum</span>
                            <div class="moduleGamerMenuIcon moduleGamerMenuIconForum"></div>
                        </div>
                        <div class="moduleGamerMenuButton moduleGamerMenuButtonActive">
                            <span class="moduleGamerMenuButtonText">Actifs</span>
                            <div class="moduleGamerMenuIcon moduleGamerMenuIconActive"></div>
                        </div>
                    </div>

                    <div class="moduleGamerMenuTitle">Meilleurs joueurs aux animations</div>

                    <div class="moduleGamerInformation">
                        <div class="moduleGamerInformationLeft">
                            <span class="moduleGamerInformationText">
                                Ce classement est destiné aux Pros Gameurs de l'hôtel, les "PGM" sont des personnes qui détiennent une
                                popularité et une acquisition extrême des jeux animés par les Animateurs de l'hôtel, tu les retrouveras
                                généralement dans les premières positions. Toi aussi grâce à cette page, deviens un Gameur et bats des
                                records aux animations !
                            </span>
                        </div>
                        <div class="moduleGamerInformationRight">
                            <div class="moduleGamerInformationImage"></div>
                        </div>
                    </div>

                    <div class="moduleGamerContainer ScrollBox">
                    </div>
                </div>

                <script type="text/javascript">
                    import('<?= ContextManager::fileTime('/modules/gamers/module-gamers.js'); ?>').then((obj) => new obj.ModuleGamers());
                </script>
            </div>
        </div>
    </div>
</body>

</html>