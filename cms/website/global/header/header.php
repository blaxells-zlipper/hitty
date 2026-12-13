<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';
$isHittyMobileApp = stripos($_SERVER['HTTP_USER_AGENT'] ?? '', 'HittyHotelApp/') !== false;
?>
<header>
    <?php if ($isHittyMobileApp) : ?>
        <nav class="mobileAppHud" aria-label="Navegación principal de Hitty Hotel">
            <a class="mobileAppHudButton" data-mobile-app-section="profile" href="/home">
                <span class="mobileAppHudIcon mobileAppHudIconProfile" aria-hidden="true"></span>
                <span>Perfil</span>
            </a>
            <a class="mobileAppHudButton" data-mobile-app-section="support" href="/support">
                <span class="mobileAppHudIcon mobileAppHudIconSupport" aria-hidden="true"></span>
                <span>Cómo jugar</span>
            </a>
        </nav>
    <?php endif; ?>
    <div class="header">
        <div class="headerLogged JavaScriptData"><?= $userManager->checkSessionPlayerId() ? '1' : ''; ?></div>
        <?php if (basename($_SERVER['SCRIPT_NAME']) == 'hotel.php') : ?>
            <div class="headerLeft headerLeftMinimal" style="display: flex;">
                <div class="headerButton headerButtonHome">
                    <a href="/home">
                        <div class="headerIcon headerIconCityMinimal"></div>
                    </a>
                    <div class="headerButtonText">Inicio</div>
                </div>
            </div>
        <?php endif; ?>
        <div class="headerLeft<?php if (basename($_SERVER['SCRIPT_NAME']) == 'hotel.php') : ?> headerLeftHidden" style="display: none;" <?php else : ?>"<?php endif; ?>>
            <div class="headerButton headerButtonHome">
                <a href="/home">
                    <div class="headerIcon headerIconCity"></div>
                </a>
                <div class="headerButtonText">Inicio</div>
            </div>
            <div class="headerButton headerWebsiteOnly">
                <a href="/news">
                    <div class="headerIcon headerIconNews"></div>
                </a>
                <div class="headerButtonText">Noticias</div>
            </div>
            <div class="headerButton headerWebsiteOnly">
                <a href="/forum">
                    <div class="headerIcon headerIconForum"></div>
                </a>
                <div class="headerButtonText">Foro</div>
            </div>
            <div class="headerGeneralButtonHotelBox headerWebsiteOnly">
                <a href="<?php if ($userManager->checkSessionPlayerId()) : ?>/world<?php else : ?>/index<?php endif; ?>">
                    <div class="headerGeneralButtonHotel">Entrar al mundo</div>
                </a>
            </div>
            <?php if ($userManager->checkSessionPlayerId() && $userManager->getUserColumn($userSID, 'rank') >= 3) : ?>
                <div class="headerButton">
                    <a href="/console/login.php" target="_blank">
                        <div class="headerIcon headerIconFleche"></div>
                    </a>
                    <div class="headerButtonText">Consola</div>
                </div>
            <?php endif; ?>
        </div>

        <div id="companionBannerDiv" style="display: none;"></div>
        <?php if (basename($_SERVER['SCRIPT_NAME']) == 'hotel.php') : ?>
    </div><?php endif; ?>

<div class="headerRight">
    <div class="headerRightBoxOne">
        <?php if ($userManager->checkSessionPlayerId()) : ?>
            <div class="headerButton">
                <div class="headerRightIcon headerRightIconNotification"></div>
                <div class="headerButtonText">Notificaciones</div>
                <div class="headerButtonNotifications headerButtonNotificationsNotification">0</div>
            </div>
            <div class="headerButton headerWebsiteOnly">
                <a href="/settings">
                    <div class="headerRightIcon headerRightIconSettings"></div>
                </a>
                <div class="headerButtonText">Ajustes</div>
            </div>
        <?php endif; ?>
        <div class="headerButton headerWebsiteOnly">
            <a href="/support">
                <div class="headerRightIcon headerRightIconHelp"></div>
            </a>
            <div class="headerButtonText">Soporte</div>
        </div>
        <div class="headerButton headerWebsiteOnly headerThemeButton headerRightIcon<?= isset($_COOKIE['session_player_id']) && $userManager->userTheme() === "black" ? 'Dark' : '' ?>Mode">
            <div class="headerRightIcon"></div>
            <div class="headerButtonText"><?= isset($_COOKIE['session_player_id']) && $userManager->userTheme() === "black" ? 'Modo claro' : 'Modo oscuro' ?></div>
        </div>
    </div>
    <?php if ($userManager->checkSessionPlayerId()) : ?>
        <div class="headerRightBoxtwo headerWebsiteOnly">
            <div class="headerButton headerLogout">
                <div class="headerRightIcon headerRightIconLogout"></div>
                <div class="headerButtonText">Salir</div>
            </div>
        </div>
    <?php endif; ?>
</div>
</div>

<div class="headerLoader">
    <div class="headerLoaderLogo"></div>
</div>

<div class="headerClient"></div>
<div class="headerScreen">
    <?php if ($userManager->checkSessionPlayerId() && ($userManager->getHWUserColumn($userSID, '2fa_enabled') === 1 ? $userManager->getHWUserColumn($userSID, 'user_2fa') === 1 : true)) : ?>
        <div class="headerNotifications"></div>
    <?php endif; ?>

    <div class="headerHelp"></div>
</div>
<div class="headerOrientation"></div>

</header>
