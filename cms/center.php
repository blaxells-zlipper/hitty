<?php
require_once __DIR__ . '/website/global/global.php';

$userManager->checkUserAccess();

$type = $_GET['type'] ?? null;
$title = ($type === "citycash") ? "Achats" : "Boutique";

if (!empty($_GET['payment']) && $_GET['payment'] === 'check') {
    $code = $_POST['code'] ?? '';
    $code = preg_replace('/[^a-zA-Z0-9]+/', '', $code);

    if (empty($code)) {
        $errorMessage = '<div class="cityCashError">Le code est incorrect.</div>';
    } else {
        $apiUrl = sprintf(
            'http://api.dedipass.com/v1/pay/?public_key=%s&private_key=%s&code=%s',
            '3f448991c7bb64788c597033bb043de3',
            '9a816042a63bd8b434dfe1164b97e1bd83185d55',
            $code
        );

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $apiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
        ]);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            $errorMessage = '<div class="cityCashError">Erreur de communication avec le service Dedipass : ' . htmlspecialchars($curlError) . '</div>';
        } else {
            $dedipass = json_decode($response);

            if (isset($dedipass->status) && $dedipass->status === 'success') {
                $sql = "UPDATE users_currency SET amount = amount + :amount WHERE user_id = :user_id AND `type` = :monnaie";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'amount' => 500,
                    'user_id' => $userSID,
                    'monnaie' => 12
                ]);

                $username = htmlspecialchars($userManager->getUserColumn($userSID, 'username'));
                $successMessage = "<div class='cityCashSuccess'>Félicitations $username, tu es maintenant crédité de <u>500 CityCash</u> en plus.</div>";
            } else {
                $errorMessage = '<div class="cityCashError">Le code est incorrect.</div>';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html class="webHtml <?= $userManager->userTheme(); ?>" lang="fr">

<head>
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
    <title><?= SITE_NAME; ?> - <?= $title; ?></title>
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


    <script src="<?= ContextManager::fileTime('/assets/js/jquery.js'); ?>" type="text/javascript"></script>
    <script type="module" src="<?= ContextManager::fileTime('/website/website.js'); ?>" crossorigin="anonymous"></script>
</head>

<body class="webBody">
    <?php require_once __DIR__ . '/website/global/header/header.php'; ?>
    <div class="webContainer">
        <?php if ($type == null) : ?>
            <link rel="stylesheet" type="text/css" href="<?= ContextManager::fileTime('/assets/comp/players/research/comp-players-research.css'); ?>">
            <link rel="stylesheet" type="text/css" href="<?= ContextManager::fileTime('/assets/comp/buttons/comp-buttons.css'); ?>">
            <link rel="stylesheet" type="text/css" href="<?= ContextManager::fileTime('/assets/comp/uploader/comp-uploader.css'); ?>">

            <script type="text/javascript" src="<?= ContextManager::fileTime('/assets/js/masonry.js'); ?>"></script>
            <script type="text/javascript" src="<?= ContextManager::fileTime('/assets/js/detect-zoom.js'); ?>"></script>
            <div class="center centerLarge centerFull centerCenter">
                <?php if (isset($successMessage)) : echo $successMessage; endif; ?>
                <?php if (isset($errorMessage)) : echo $errorMessage; endif; ?>
                <div class="content">
                    <div class="moduleCenter">
                        <div class="moduleCenterMenu">
                            <?php require_once PATH . '/modules/center/module-center.php'; ?>
                            <div class="moduleCenterMenuRight">
                            </div>
                        </div>
                    </div>

                    <script type="text/javascript">
                        import('<?= ContextManager::fileTime('/modules/center/module-center.js'); ?>').then((obj) => new obj.ModuleCenter());
                    </script>
                </div>
            </div>
        <?php elseif ($type == "citycash") : ?>
            <?php require_once __DIR__ . '/modules/profile/ModuleProfiles.php'; ?>
            <div class="center centerLarge">
                <div style="padding: 14px;" class="content">
                    <div class="cityCashHead">
                        <div class="image">
                            <img src="/assets/img/citycash_buy.png">
                        </div>
                        <div>
                            <div class="title">Acheter des CityCash's</div>
                            <div>Procure-toi des CityCash's en toute confiance et simplicité : notre plateforme garantit
                                une transaction sécurisée et un processus d'achat fluide.
                            </div>
                        </div>
                    </div>
                    <div class="cityCashDedi">
                        <div style="zoom:1;" data-dedipass="3f448991c7bb64788c597033bb043de3"></div>
                    </div>
                    <div class="cityCashBottom">
                        <img src="/assets/img/citycash_buy_end.png">
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>