<?php
require_once __DIR__ . '/website/global/global.php';
$userManager->checkUserAccess();

require PATH . '/website/auth/GoogleAuthenticator.php';
$g = new PHPGangsta_GoogleAuthenticator();
$secret = $g->createSecret();

$otpAuthUrl = "otpauth://totp/" . urlencode(SITE_NAME . " - " . $userSID) . "?secret=" . $secret;
$qrCodeUrl = "https://qrcode.tec-it.com/API/QRCode?data=" . urlencode($otpAuthUrl);
?>
<!DOCTYPE html>
<html class="webHtml <?= $userManager->userTheme(); ?>" lang="fr">

<head>
    <title><?= SITE_NAME; ?> - Sécurité</title>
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


    <script src="<?= ContextManager::fileTime('/assets/js/jquery.js'); ?>" type="text/javascript"></script>
    <script type="module" src="<?= ContextManager::fileTime('/website/website.js'); ?>" crossorigin="anonymous"></script>
</head>

<body class="webBody">
    <?php require_once __DIR__ . '/website/global/header/header.php'; ?>
    <div class="webContainer">
        <link rel="stylesheet" type="text/css" href="<?= ContextManager::fileTime('/website/auth/auth.css'); ?>">
        <div class="center centerFull pinCenter">
            <div class="pin">
                <div class="pinBanner">
                    <div class="pinBannerLeft">
                        <div class="pinBannerIcon"></div>
                    </div>
                    <div class="pinBannerRight">
                        Doble autenticación (2FA)
                    </div>
                </div>
                <?php if ($userManager->getHWUserColumn($userSID, '2fa_enabled') == 1) : ?>
                    <div>
                        <div class="pinTitle">Último paso antes de jugar</div>
                        <div>
                            <div class="pinLabel">Código de seguridad</div>
                            <input type="text" class="pinInput securityPinCode" placeholder="Código de 6 dígitos">
                        </div>
                        <div class="pinButton securityPinButton">Entrar al hotel</div>
                    </div>
                <?php else : ?>
                    <div>
                        <div class="pinTitle">En tu aplicación Google Authenticator u otra app 2FA</div>
                        <div>
                            <div class="pinLabel">Escanea este código QR (Fecha y hora: <?= date('Y-m-d H:i:s', time()); ?>)</div>
                            <img style="height: 100px;width: 100px;" src="<?= $qrCodeUrl; ?>">
                            <div>
                                <div class="pinLabel">O copia esta clave secreta</div>
                                <div class="pinSecret"><?= $secret; ?></div>
                            </div>
                            <div>
                                <div class="pinLabel">
                                    Código de recuperación (Guárdalo bien, deberás proporcionarlo a soporte si pierdes el acceso a tu aplicación).
                                </div>
                                <input type="text" autocomplete="off" name="emergency" class="pinInput pinEmergency"
                                    placeholder="Código de recuperación">
                            </div>
                            <div>
                                <div class="pinLabel">Tu contraseña</div>
                                <input type="password" autocomplete="off" name="pass" class="pinInput pinPassword"
                                    placeholder="Contraseña actual">
                            </div>
                            <div>
                                <div class="pinLabel">
                                    Luego introduce el código de 6 dígitos generado
                                </div>
                                <input type="text" class="pinInput pinCode" name="code" placeholder="Código de 6 dígitos">
                            </div>
                            <div class="pinButton pinProtect">Proteger mi cuenta</div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <script type="text/javascript">
            import('<?= ContextManager::fileTime('/website/auth/auth.js'); ?>').then((obj) => new obj.Auth());
        </script>
    </div>
</body>

</html>