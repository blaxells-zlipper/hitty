<div class="app-header header-shadow">
    <div class="app-header__logo">
        <div class="logo-src"></div>
        <div class="header__pane ml-auto">
            <div>
                <button type="button" class="hamburger close-sidebar-btn hamburger--elastic" data-class="closed-sidebar">
                    <span class="hamburger-box">
                        <span class="hamburger-inner"></span>
                    </span>
                </button>
            </div>
        </div>
    </div>
    <div class="app-header__mobile-menu">
        <div>
            <button type="button" class="hamburger hamburger--elastic mobile-toggle-nav">
                <span class="hamburger-box">
                    <span class="hamburger-inner"></span>
                </span>
            </button>
        </div>
    </div>
    <div class="app-header__menu">
        <span>
            <button type="button" class="btn-icon btn-icon-only btn btn-primary btn-sm mobile-toggle-header-nav">
                <span class="btn-icon-wrapper">
                    <i class="fa fa-ellipsis-v fa-w-6"></i>
                </span>
            </button>
        </span>
    </div>
    <div class="app-header__content">
        <div class="app-header-left">
            <div class="search-wrapper">
                <div class="input-holder">
                    <input type="text" class="search-input" id="player-input" placeholder="Rechercher un joueur">
                    <button class="search-icon" id="search-button"><span></span></button>
                </div>
                <button class="close"></button>
            </div>
        </div>
        <div class="app-header-right">
            <div class="pr-0">
                <div class="widget-content p-0">
                    <div class="widget-content-wrapper">
                        <div class="widget-content-left">
                            <div class="btn-group">
                                <div tabindex="-1" role="menu" aria-hidden="true" class="rm-pointers dropdown-menu-lg dropdown-menu dropdown-menu-right" style="height:60px;">
                                    <div class="dropdown-menu-header">
                                        <div class="dropdown-menu-header-inner bg-info">
                                            <div class="menu-header-content text-left">
                                                <div class="widget-content p-0">
                                                    <div class="widget-content-wrapper">
                                                        <div class="widget-content-right mr-2">
                                                            <a href="<?= SITE_URL; ?>" class="btn-pill btn-shadow btn-shine btn btn-focus">Quitter la console</a>
                                                        </div>
                                                        <div class="widget-content-right mr-2">
                                                            <a href="<?= SITE_URL; ?>/website/index/action/ActionLogout.php" class="btn-pill btn-shadow btn-shine btn btn-focus">Se déconnecter</a>
                                                        </div>

                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <a data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" class="p-0 btn">
                                    <img width="42" class="rounded-circle mt-4" src="https://www.habbo.com/habbo-imaging/avatarimage?figure=<?= $userManager->getUserColumn($userSID, 'look'); ?>&direction=2&head_direction=2&headonly=1" alt="" style="margin-right:-9px;margin-top:10px">
                                    <i class="fa fa-angle-down ml-2 opacity-8"></i>
                                </a>
                            </div>
                        </div>
                        <div class="widget-content-left  ml-3 header-user-info">
                            <div class="widget-heading"><?= $userManager->getUserColumn($userSID, 'username'); ?></div>
                            <div class="widget-subheading"><?= $userManager->getUserColumn($userSID, 'motto'); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="app-main">
    <div class="app-sidebar sidebar-shadow">
        <div class="app-header__logo">
            <div class="logo-src"></div>
            <div class="header__pane ml-auto">
                <div>
                    <button type="button" class="hamburger close-sidebar-btn hamburger--elastic" data-class="closed-sidebar">
                        <span class="hamburger-box">
                            <span class="hamburger-inner"></span>
                        </span>
                    </button>
                </div>
            </div>
        </div>
        <div class="app-header__mobile-menu">
            <div>
                <button type="button" class="hamburger hamburger--elastic mobile-toggle-nav">
                    <span class="hamburger-box">
                        <span class="hamburger-inner"></span>
                    </span>
                </button>
            </div>
        </div>
        <div class="app-header__menu">
            <span>
                <button type="button" class="btn-icon btn-icon-only btn btn-primary btn-sm mobile-toggle-header-nav">
                    <span class="btn-icon-wrapper">
                        <i class="fa fa-ellipsis-v fa-w-6"></i>
                    </span>
                </button>
            </span>
        </div>
        <div class="scrollbar-sidebar pre-scrollable">
            <div class="app-sidebar__inner">
                <ul class="vertical-nav-menu">
                    <li class="app-sidebar__heading">Console</li>
                    <li>
                        <a href="<?= SITE_URL; ?>/console/index">
                            <i class="metismenu-icon pe-7s-home"></i>Accueil
                        </a>
                    </li>
                    <?php if ($userManager->getUserColumn($userSID, 'rank') >= 7) : ?>
                        <li class="app-sidebar__heading">Administration</li>
                        <li>
                            <a href="<?= SITE_URL; ?>/console/player" <?php if (isset($page) && $page === "player") : ?>class="mm-active" <?php endif; ?>>
                                <i class="metismenu-icon pe-7s-users"></i>Gestion des joueurs
                            </a>
                        </li>
                        <li>
                            <a href="<?= SITE_URL; ?>/console/forum" <?php if (isset($page) && $page === "forum") : ?>class="mm-active" <?php endif; ?>>
                                <i class="metismenu-icon pe-7s-bookmarks"></i>Gestion du forum
                            </a>
                        </li>
                        <li>
                            <a href="<?= SITE_URL; ?>/console/orga" <?php if (isset($page) && $page === "orga") : ?>class="mm-active" <?php endif; ?>>
                                <i class="metismenu-icon pe-7s-network"></i>Gestion des organisations
                            </a>
                        </li>
                        <li>
                            <a href="<?= SITE_URL; ?>/console/alert" <?php if (isset($page) && $page === "alert") : ?>class="mm-active" <?php endif; ?>>
                                <i class="metismenu-icon pe-7s-ribbon"></i>Envoyer une alerte
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if ($userManager->getUserColumn($userSID, 'rank') >= 5) : ?>
                        <li class="app-sidebar__heading">Animation</li>
                        <li>
                            <a href="<?= SITE_URL; ?>/console/news" <?php if (isset($page) && $page === "news") : ?>class="mm-active" <?php endif; ?>>
                                <i class="metismenu-icon pe-7s-news-paper"></i>Gestion des articles
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if ($userManager->getUserColumn($userSID, 'rank') >= 4) : ?>
                        <li class="app-sidebar__heading">Modérations</li>
                        <li>
                            <a href="<?= SITE_URL; ?>/console/ban" <?php if (isset($page) && $page === "ban") : ?>class="mm-active" <?php endif; ?>>
                                <i class="metismenu-icon pe-7s-delete-user"></i>Gestion des bans
                            </a>
                        </li>
                        <li>
                            <a href="<?= SITE_URL; ?>/console/wordfilter" <?php if (isset($page) && $page === "wordfilter") : ?>class="mm-active" <?php endif; ?>>
                                <i class="metismenu-icon pe-7s-shield"></i>Gestion des mots interdits
                            </a>
                        </li>
                        <li>
                            <a href="<?= SITE_URL; ?>/console/chatlogs" <?php if (isset($page) && $page === "chatlogs") : ?>class="mm-active" <?php endif; ?>>
                                <i class="metismenu-icon pe-7s-chat"></i>Gestion des messages
                            </a>
                        </li>
                    <?php endif; ?>
                    <!--
                    <li class="app-sidebar__heading">City Center</li>
                    <li>
                        <a href="./badges">
                            <i class="metismenu-icon pe-7s-id"></i>Gestion des badges
                        </a>
                    </li>
                    <li>
                        <a href="./craftings">
                            <i class="metismenu-icon pe-7s-magic-wand"></i>Gestion du crafting
                        </a>
                    </li>
                    <li>
                        <a href="./coffres">
                            <i class="metismenu-icon pe-7s-safe"></i>Gestion des coffres
                        </a>
                    </li>
                    <li>
                        <a href="./bonamigo">
                            <i class="metismenu-icon pe-7s-piggy"></i>Gestion du bonamigo
                        </a>
                    </li>
                    <li>
                        <a href="./craftings">
                            <i class="metismenu-icon pe-7s-speaker"></i>Gestion des SP
                        </a>
                    </li>
                    <li>
                        <a href="./economie">
                            <i class="metismenu-icon pe-7s-graph"></i>Gestion de l'économie
                        </a>
                    </li>-->
                    <?php if ($userManager->getUserColumn($userSID, 'rank') >= 4) : ?>
                        <li class="app-sidebar__heading">Support</li>
                        <li>
                            <a href="<?= SITE_URL; ?>/console/help">
                                <i class="metismenu-icon pe-7s-call"></i>Gestion des tickets
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>