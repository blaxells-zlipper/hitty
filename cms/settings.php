<?php
require_once __DIR__ . '/website/global/global.php';
$userManager->checkUserAccess();
?>
<!DOCTYPE html>
<html class="webHtml <?= $userManager->userTheme(); ?>" lang="es">

<head>
    <title><?= SITE_NAME; ?> - Ajustes de Cuenta</title>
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
        <div class="center settingsCenter">
            <div class="settings">
                <div class="settingsBoxContainer">
                    <div class="settingsBox">
                        <div class="settingsBubble settingsBubbleColorYellow">
                            <div class="settingsBubbleBoxHigh">
                                <div class="settingsIconConsole"></div>
                            </div>
                            <div class="settingsBubbleBoxCenter">
                                <span class="settingsBubbleText">Recibir solicitudes de amistad de otros usuarios</span>
                            </div>
                            <div class="settingsBubbleBoxDown">
                                <div class="settingsChoiceBubble" data-action="ignore_invites">
                                    <div class="settingsChoiceBubble<?= $userManager->getUserSettingColumn($_COOKIE['session_player_id'], 'block_friendrequests') == 1 ? 'On' : 'Off'; ?>"></div>
                                </div>
                            </div>
                        </div>

                        <div class="settingsBubble settingsBubbleColorRed">
                            <div class="settingsBubbleBoxHigh">
                                <div class="settingsIconFriends"></div>
                            </div>
                            <div class="settingsBubbleBoxCenter">
                                <span class="settingsBubbleText">Mostrar mi lista de amigos en mi perfil</span>
                            </div>
                            <div class="settingsBubbleBoxDown">
                                <div class="settingsChoiceBubble" data-action="mask_friends">
                                    <div class="settingsChoiceBubble<?= $userManager->getUserSettingColumn($_COOKIE['session_player_id'], 'mask_friends') == 1 ? 'On' : 'Off'; ?>"></div>
                                </div>
                            </div>
                        </div>
                        <div class="settingsBubble settingsBubbleColorOrange">
                            <div class="settingsBubbleBoxHigh">
                                <div class="settingsIconHideonline"></div>
                            </div>
                            <div class="settingsBubbleBoxCenter">
                                <span class="settingsBubbleText">Permitir que otros jugadores me vean en línea</span>
                            </div>
                            <div class="settingsBubbleBoxDown">
                                <div class="settingsChoiceBubble" data-action="hide_online">
                                    <div class="settingsChoiceBubble<?= $userManager->getUserColumn($_COOKIE['session_player_id'], 'online') == 1 ? 'On' : 'Off'; ?>"></div>
                                </div>
                            </div>
                        </div>
                        <div class="settingsBubble settingsBubbleColorLavande">
                            <div class="settingsBubbleBoxHigh">
                                <div class="settingsIconMention"></div>
                            </div>
                            <div class="settingsBubbleBoxCenter">
                                <span class="settingsBubbleText">Silenciar notificaciones cuando me mencionan @</span>
                            </div>
                            <div class="settingsBubbleBoxDown">
                                <div class="settingsChoiceBubble" data-action="mention">
                                    <div class="settingsChoiceBubble<?= $userManager->getUserSettingColumn($_COOKIE['session_player_id'], 'hide_mention') == 1 ? 'On' : 'Off'; ?>"></div>
                                </div>
                            </div>
                        </div>
                        <div class="settingsBubble settingsBubbleColorBrown">
                            <div class="settingsBubbleBoxHigh">
                                <div class="settingsIconArobase"></div>
                            </div>
                            <div class="settingsBubbleBoxCenter">
                                <span class="settingsBubbleText">Recibir correos y noticias del equipo</span>
                            </div>
                            <div class="settingsBubbleBoxDown">
                                <div class="settingsChoiceBubble" data-action="mail_notif">
                                    <div class="settingsChoiceBubble<?= $userManager->getUserSettingColumn($_COOKIE['session_player_id'], 'newsletter') == 1 ? 'On' : 'Off'; ?>"></div>
                                </div>
                            </div>
                        </div>

                        <div class="settingsBubble settingsBubbleColorTurquoise">
                            <div class="settingsBubbleBoxHigh">
                                <div class="settingsIconVersion"></div>
                            </div>
                            <div class="settingsBubbleBoxCenter">
                                <span class="settingsBubbleText">Permitir que mis amigos me sigan a las salas</span>
                            </div>
                            <div class="settingsBubbleBoxDown">
                                <div class="settingsChoiceBubble" data-action="allow_follow">
                                    <div class="settingsChoiceBubble<?= $userManager->getUserSettingColumn($_COOKIE['session_player_id'], 'block_following') == 1 ? 'On' : 'Off'; ?>"></div>
                                </div>
                            </div>
                        </div>

                        <div class="settingsBubble settingsBubbleColorPink">
                            <div class="settingsBubbleBoxHigh">
                                <div class="settingsIconMode"></div>
                            </div>
                            <div class="settingsBubbleBoxCenter">
                                <span class="settingsBubbleText">Activar modo oscuro para una navegación más cómoda</span>
                            </div>
                            <div class="settingsBubbleBoxDown">
                                <div class="settingsChoiceBubble" data-action="website_theme">
                                    <div class="settingsChoiceBubble<?= $userManager->getHWUserColumn($_COOKIE['session_player_id'], 'theme') == 1 ? 'On' : 'Off'; ?>"></div>
                                </div>
                            </div>
                        </div>
                        <div class="settingsBubble settingsBubbleColorGreen">
                            <div class="settingsBubbleBoxHigh">
                                <div class="settingsIconNotification"></div>
                            </div>
                            <div class="settingsBubbleBoxCenter">
                                <span class="settingsBubbleText">Recibir alertas y eventos dentro del hotel</span>
                            </div>
                            <div class="settingsBubbleBoxDown">
                                <div class="settingsChoiceBubble" data-action="NoAlert">
                                    <div class="settingsChoiceBubble<?= $userManager->getUserSettingColumn($_COOKIE['session_player_id'], 'block_alerts') == 1 ? 'On' : 'Off'; ?>"></div>
                                </div>
                            </div>
                        </div>

                        <div class="settingsBubble settingsBubbleColorPurple">
                            <div class="settingsBubbleBoxHigh">
                                <div class="settingsIconChat"></div>
                            </div>
                            <div class="settingsBubbleBoxCenter">
                                <span class="settingsBubbleText">Permitir mensajes directos de usuarios no amigos</span>
                            </div>
                            <div class="settingsBubbleBoxDown">
                                <div class="settingsChoiceBubble" data-action="allow_messages_not_friends">
                                    <div class="settingsChoiceBubble<?= $userManager->getUserSettingColumn($_COOKIE['session_player_id'], 'allow_messages_not_friends') == 1 ? 'On' : 'Off'; ?>"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="settingsSearchContainer" style="display: flex; justify-content: center; margin-top: 15px; width: 100%; position: relative; z-index: 20;">
                    <div class="profilSearchBubble" style="max-width: 500px; width: 100%; background-color: var(--city-white); pointer-events: auto; position: relative; z-index: 20;">
                        <div class="profilSearchBubbleLeft" style="height: 100%;">
                            <input type="text" name="inptSearchUser" autocomplete="off" class="profilSearchWrite"
                                placeholder="Buscar un usuario..." style="color: var(--city-black); position: relative; z-index: 21;">
                        </div>
                        <div class="profilSearchBubbleRight" style="cursor: pointer; height: 100%;">
                            <div class="profilSearchBoxIcon"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script type="text/javascript">
            import('<?= ContextManager::fileTime('/website/settings/settings.js'); ?>').then((obj) => new obj.Settings());
        </script>
    </div>
</body>

</html>