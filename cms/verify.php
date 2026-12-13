<?php
require_once __DIR__ . '/website/global/global.php';
$userManager->checkUserAccess();
?>
<!DOCTYPE html>
<html class="webHtml <?= $userManager->userTheme(); ?>" lang="es">

<head>
    <title><?= SITE_NAME; ?> - Seguridad de la cuenta</title>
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

    <script src="<?= ContextManager::fileTime('/assets/js/jquery.js'); ?>" type="text/javascript"></script>
    <script type="module" src="<?= ContextManager::fileTime('/website/website.js'); ?>" crossorigin="anonymous"></script>
    <link rel="stylesheet" type="text/css" href="<?= ContextManager::fileTime('/website/verify/verify.css'); ?>">
</head>

<body class="webBody">

    <div class="webContainer">
        <div class="center centerFull verifyCenter">
            <div class="verify">

                <div class="verifyBanner">
                    <div class="verifyBannerLeft">
                        <div class="verifyBannerIcon"></div>
                    </div>
                    <div class="verifyBannerRight">
                        Verificar correo electrónico
                    </div>
                </div>

                <form class="verifyBox" action="/website/verify/action/ActionMailCheck.php" method="POST" id="verifyForm">

                    <span class="verifyLabel">Ingresa tu correo electrónico:</span>

                    <div class="verifyFormBox">
                        <input type="email" id="emailInput" class="verifyInput verifyEmail" name="email"
                            placeholder="correo@ejemplo.com" required>

                        <div id="sendCodeButtonDiv">
                            <button type="button" id="sendCodeButton" class="verifyButton verifyButtonBlue verifySendCode">
                                Enviar código
                            </button>
                        </div>
                    </div>

                    <div class="verifySeparator"></div>

                    <span class="verifyLabel">Código de confirmación:</span>

                    <div class="verifyFormBox">
                        <div id="codeInputDiv">
                            <input type="text" id="code" class="verifyInput verifyCode" name="code"
                                placeholder="Código de 6 dígitos">
                        </div>
                        <div id="submitButtonDiv">
                            <button type="submit" class="verifyButton verifyButtonGreen verifyProtect">Verificar</button>
                        </div>
                    </div>

                    <a href="/home" style="display:block;margin-top:10px;text-align:center;color:var(--city-blue);text-decoration:underline;">Volver al Inicio</a>
                </form>

            </div>
        </div>
        <script type="module" src="<?= ContextManager::fileTime('/website/verify/verify.js'); ?>"></script>
    </div>
</body>

</html>