<?php
require_once __DIR__ . '/website/global/global.php';
$userManager->checkUserAccess();

$articles = [];

$titlePages = [
    "new" => "Enviar un ticket",
    "my" => "Mis tickets"
];

$type = $_GET['type'] ?? null;
$topicId = isset($_GET['supportid']) ? $securityManager->sanitize($_GET['supportid']) : null;
$editId = isset($_GET['editid']) ? $securityManager->sanitize($_GET['editid']) : null;

if ($topicId) {
    $stmt = $pdo->prepare("SELECT * FROM habboworld_supports WHERE id = :id");
    $stmt->execute(['id' => $topicId]);
    $topic = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($topic) {
        $titlePage = $securityManager->sanitize($topic['title']);
    } else {
        $titlePage = "Soporte";
    }
} else {
    $titlePage = isset($titlePages[$type]) ? $titlePages[$type] : "Soporte";
}

if ($type === "new" && $editId) {
    $stmt = $pdo->prepare("SELECT * FROM habboworld_supports WHERE id = :id AND user_id = :user_id");
    $stmt->execute(['id' => $editId, 'user_id' => $userSID]);
    $topic = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($topic) {
        $titlePage = "Editar el ticket : " . $securityManager->sanitize($topic['title']);

        $stmt = $pdo->prepare("SELECT * FROM habboworld_support_comments WHERE support_id = :support_id ORDER BY id ASC LIMIT 1");
        $stmt->execute(['support_id' => $editId]);
        $firstComment = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($firstComment) {
            $escapedContent = json_encode($firstComment['body'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        }
    } else {
        $titlePage = "Enviar un ticket";
        $editId = null;
    }
}
?>
<!DOCTYPE html>
<html class="webHtml <?= $userManager->userTheme(); ?>" lang="es">

<head>
    <title><?= SITE_NAME; ?>: <?= $titlePage ?></title>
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
    <meta name="description" content="<?= SITE_NAME; ?> est un jeu en ligne Habbo totalmente gratuit où tu pourras rencontrer de nouvelles personnes et te faire de nouveaux amis comme sur Habbo.">
    <meta name="keywords" content="<?= SITE_NAME; ?>, Habbo, Habbocity, Habboz, Habbix, Wibbo, rétro habbo, habbo rétro, jeu comme habbo">
    <meta property="og:title" content="<?= SITE_NAME; ?> - Nouveau monde Habbo | Le sublime jeu Habbo">
    <meta property="og:description" content="<?= SITE_NAME; ?> est un jeu en ligne Habbo totalement gratuit où tu pourras rencontrer de nouvelles personnes et te faire de nouveaux amis comme sur Habbo.">
    <meta property="og:site_name" content="<?= SITE_NAME; ?>">
    <meta property="og:image" content="<?= ASSETS_PATH; ?>/img/logohwmetakey.png">
    <meta name="twitter:card" content="<?= SITE_NAME; ?>">
    <meta name="twitter:site" content="@<?= TWITTER; ?>">

    <link rel="icon" type="image/x-icon" href="https://www.habboworld.be/favicon.ico">

    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/style/style.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/style/theme.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/website/website.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/website/global/header/header.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/modules/modules.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/modules/center/modules-center.css'); ?>">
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
        <?php if ($type || $topicId || $editId): ?>
            <div class="mobileSupportBackbar mobileSupportStaticBackbar">
                <a href="<?= $topicId && $type !== 'new' ? '/support/my' : '/support' ?>" class="mobileSupportBack" aria-label="Volver">‹</a>
                <span><?= htmlspecialchars($titlePage, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>
        <?php if ($type !== "new" && !$editId) : ?>
            <div class="center centerFull">
                <?php
                $forbiddenTypes = ["my", "new"];
                $userConnected = $userManager->checkSessionPlayerId();

                $showForumHeader =
                    !$editId &&
                    $type !== "new" &&
                    (
                        $userConnected ||
                        (!in_array($type, $forbiddenTypes) || empty($type))
                    );

                if ($showForumHeader) :
                ?>
                    <div class="forumHeader">
                        <div class="forumHeaderLeft">
                            <div class="forumHeaderPicker ScrollBox">
                                <a href="/support" class="forumHeaderBubbleCategory">
                                    <div class="forumHeaderBubbleCategoryIcon forumHeaderBubbleCategoryIconTopics"></div>
                                    <span>Centro de ayuda</span>
                                </a>
                            </div>

                            <a href="/support/new" class="forumSHeaderBubble">
                                <div class="forumSHeaderBubbleIcon forumHeaderBubbleIconNewTopic"></div>
                                <div class="forumSHeaderBubbleText">Enviar un ticket</div>
                            </a>
                            <a href="/support/my" class="forumSHeaderBubble">
                                <div class="forumSHeaderBubbleIcon forumHeaderBubbleIconMyTicket"></div>
                                <div class="forumSHeaderBubbleText">Mis tickets</div>
                            </a>
                            <a href="/cgu" class="forumSHeaderBubble forumSHeaderBubbleBlue">
                                Términos y condiciones
                            </a>
                        </div>
                        <div class="forumSearchBox">
                            <div class="forumSearchBoxBubble">
                                <div class="forumSearchBoxBubbleLeft">
                                    <input type="text" class="forumSearchBoxWrite" placeholder="Buscar un ticket...">
                                </div>
                                <div class="forumSearchBoxBubbleRight">
                                    <div class="forumSearchBoxIcon"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if ($type === "my") : ?>
                    <?php if (!$userManager->checkSessionPlayerId()) : ?>
                        <div style="height: 400px;" class="Empty">
                            <div class="FrankIcon"></div>
                            <div class="EmptyText">Debes iniciar sesión para consultar tus tickets.</div>
                            <div class="EmptyButton EmptyButtonLogin">Iniciar sesión</div>
                        </div>
                    <?php else : ?>
                        <div class="forumTitleBox">
                            <div class="forumTitleBoxLeft">
                                <span class="forumTitle">Mis tickets</span>
                            </div>
                        </div>

                        <div class="forumTopicsContainer">
                            <?php
                            $sql = "SELECT f.*,
                            (SELECT COUNT(*) FROM habboworld_support_comments c WHERE c.support_id = f.id) AS comments_count
                            FROM habboworld_supports f WHERE f.user_id = :user_id
                            ORDER BY f.update_at DESC
                            LIMIT 60";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute(['user_id' => $userSID]);
                            $supports = $stmt->fetchAll(PDO::FETCH_ASSOC);

                            if ($supports) {
                                foreach ($supports as $support) {
                                    $id = $securityManager->sanitize($support['id']);
                                    $url = $contextManager->generateSeoUrl($support['title']);
                                    $status = ($userManager->getUserColumn($support['user_id'], 'online') == 1) ? "On" : "Off";
                                    $title = $securityManager->sanitize($support['title']);
                                    $category = match ($support['category_id']) {
                                        21 => "Reportar usuario",
                                        22 => "Reclutamiento",
                                        23 => "Preguntas",
                                        24 => "Problemas de cuenta",
                                        default => "Categoría no encontrada",
                                    };
                                    $last_activity = "Última actividad " . strtolower($contextManager->time_ago($support['update_at'], true));
                                    $closed = ($support['is_close'] == 0) ? '' : '<div class="forumTopicsBubbleClosedIcon"></div>';
                                    $comments = $support['comments_count'] ?? 0;

                                    if ($userManager->getHWUserColumn($support['user_id'], 'avatar_url') != "") {
                                        $avatar = '<img class="AvatarImage" src="' . SITE_URL . '/uploads/avatars/' . $userManager->getHWUserColumn($support['user_id'], 'avatar_url') . '">';
                                    } else {
                                        $avatar = '<img src="/mobile/avatar-image?head=2&amp;look=' . rawurlencode($userManager->getUserColumn($support['user_id'], 'look')) . '" class="AvatarFigureCustom">';
                                    }
                                    echo '
                                <a href="/support/' . $id . '-' . $url . '"
                                    class="forumTopicsBubble ">
                                    <div class="forumTopicsBubbleIcons">' . $closed . '</div>

                                    <div class="forumAvatar">
                                        <div class="forumAvatarBubble">' . $avatar . '</div>

                                        <div class="forumPlayer' . $status . 'line"></div>


                                    </div>
                                    <div class="forumData">
                                        <div class="forumDataTitle">' . $title . '</div>
                                        <div class="forumDataActivity">
                                            Categoría:
                                            ' . $category . ' <br>
                                            ' . $last_activity . ' </div>
                                    </div>
                                    <div class="forumView">
                                        <div class="forumViewBar"></div>
                                        <div class="forumViewIcon">
                                            <div class="forumViewIconChat"></div>
                                            <div class="forumViewText">' . $comments . '</div>
                                        </div>
                                    </div>
                                </a>';
                                }
                            } else {
                                echo '</div><div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">No tienes ningún ticket creado.</div></div>';
                            }
                            ?>
                        </div>
                    <?php endif; ?>
                <?php elseif ($topicId) : ?>
                    <?php if (!$userManager->checkSessionPlayerId()) : ?>
                        <div style="height: 400px;" class="Empty">
                            <div class="FrankIcon"></div>
                            <div class="EmptyText">Debes iniciar sesión para ver este ticket.</div>
                            <div class="EmptyButton EmptyButtonLogin">Iniciar sesión</div>
                        </div>
                    <?php else : ?>
                        <div class="postThreadId JavaScriptData"><?= $topic['id']; ?></div>
                        <div class="forumTitleBox">
                            <div class="forumTitleBoxLeft">
                                <div onclick="history.go(-1);" class="forumTitleBoxLeftBubble">
                                    <div class="forumPaginationFlecheLeftIcon" style="margin-right: 3px !important;"></div>
                                </div>
                                <span class="forumTitle"><?= $securityManager->sanitize($topic['title']); ?></span>
                            </div>
                        </div>

                        <div class="forumPostWriteContainer">
                            <?php
                            $sql = "SELECT c.*, 
                    (SELECT COUNT(*) FROM habboworld_support_comments WHERE user_id = c.user_id) AS total_comments,
                    (SELECT MIN(id) FROM habboworld_support_comments WHERE support_id = c.support_id) AS first_comment_id
                    FROM habboworld_support_comments c
                    WHERE c.support_id = :support_id
                    ORDER BY c.created_at
                    LIMIT 15";

                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([
                                'support_id' => $topic['id']
                            ]);

                            $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

                            if ($comments) {
                                foreach ($comments as $comment) {
                                    $id = $comment['id'];
                                    $username = $userManager->getUserColumn($comment['user_id'], 'username');
                                    $status = ($userManager->getUserColumn($comment['user_id'], 'online') > 0) ? 'On' : 'Off';
                                    $body = $userManager->convertMentionsToLinks($comment['body']);
                                    $created_at = $contextManager->time_ago($comment['created_at'], true);
                                    $total_comments = $comment['total_comments'];
                                    $accountCreated = date('d-m-Y', $userManager->getUserColumn($comment['user_id'], 'account_created'));
                                    $sentDate = date('d-m-Y H:i', is_numeric($comment['created_at']) ? (int)$comment['created_at'] : strtotime($comment['created_at']));
                                    $mobileAvatar = '<img class="mobileTicketAvatar" alt="Avatar" src="/mobile/avatar-image?head=2&amp;look=' . rawurlencode($userManager->getUserColumn($comment['user_id'], 'look')) . '">';
                                    $accountLastLogged = strtolower($contextManager->time_ago($userManager->getUserColumn($userSID, 'last_online'), true));

                                    if ($userManager->getHWUserColumn($comment['user_id'], 'avatar_url') != "") {
                                        $avatar = '<img class="AvatarImage" src="' . SITE_URL . '/uploads/avatars/' . $userManager->getHWUserColumn($comment['user_id'], 'avatar_url') . '">';
                                    } else {
                                        $avatar = '<img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=' . $userManager->getUserColumn($comment['user_id'], 'look') . '&amp;direction=2&amp;head_direction=2" class="AvatarFigureCustom">';
                                    }

                                    if ($userManager->getHWUserColumn($comment['user_id'], 'banner_url') != "") {
                                        $banner = '<img class="BannerImage" src="' . SITE_URL . '/uploads/banners/' . $userManager->getHWUserColumn($comment['user_id'], 'banner_url') . '">';
                                    } else {
                                        $banner = '<img src="' . SITE_URL . '/assets/img/empty.png">';
                                    }

                                    echo '
                            <div data-id="' . $id . '" data-thread="' . $topic['id'] . '"
    class="forumPostWriteBox forumPostWriteBoxPost forumPostWriteBox' . ((isset($_COOKIE['session_player_id']) && $userSID == $comment['user_id']) ? 'Mind' : 'First') . '">

                                <div class="forumPostPlayerBox">
                                    <a href="/profil/' . $username . '" class="forumPostPlayerRounder">
                                        ' . $mobileAvatar . '
                                        <div class="forumPostPlayerRounderCadre">
                                            <div class="profilInfos">
                                                <div style="height: 46px;width: 46px;" class="forumPostprofilAvatar">
                                                    ' . $avatar . '
                                                </div>
                                                <div class="forumPlayer' . $status . 'lineOnPost"></div>
                                                <div class="profilCoverBox forumPostPlayerProfil">
                                                    <div class="profilCover">
                                                        <div class="profilCoverContainer">
                                                            ' . $banner . '
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="profilUserBox">
                                                    <div class="profilUserBoxUsername">' . $username . '</div>
                                                </div>
                                            </div>
                                        </div>
                                    </a>

                                    <div class="forumPostMessageBox">
                                        Miembro desde ' . $accountCreated . '
                                    </div>
                                    <div class="mobileTicketSentDate">Enviado el ' . $sentDate . '</div>

                                    <div class="forumPostMessageBox">
                                        Última conexión ' . $accountLastLogged . '
                                    </div>
                                </div>

                                <div class="forumPostContainer"
                                    style=" width: 100% ">

                                    <div class="forumPostTimeBox">
                                        <div class="forumPostTimeIcon"></div>
                                        ' . $created_at . '
                                    </div>

                                    <div class="forumPostWriteBubble webHtmlThread">
                                        <div class="forumPostWriteBubbleText">
                                            ' . htmlspecialchars_decode($body) . '
                                            ' . ((isset($_COOKIE['session_player_id']) && $userSID == $comment['user_id']) ? '
                                             <div class="forumPostWriteBubbleButtons">
                                            ' . (($userSID == $comment['user_id'] && $comment['id'] == $comment['first_comment_id']) ? '<div class="forumPostWriteBubbleButton forumPostWriteBubbleButtonClose">' . ($topic['is_close'] == 0 ? 'Cerrar' : 'Abrir') . ' ticket</div><a href="/support/new/' . $topicId . '">
                                                    <div class="forumPostWriteBubbleButton">Editar</div>
                                                </a>' : '') . '
                                                ' . (($userSID == $comment['user_id'] && $comment['id'] != $comment['first_comment_id']) ? '<div class="forumPostWriteBubbleButton forumPostWriteBubbleButtonEdit">Editar</div>' : '') . '
                                                <div class="forumPostWriteBubbleButton forumPostWriteBubbleButtonDelete">Eliminar</div>
                                            </div>' : '') . '
                                        </div>
                                    </div>
                                </div>
                            </div>';
                                }
                            }
                            ?>
                            <div class="forumTitleBox">
                                <div class="forumTitleBoxLeft">
                                    <span class="forumTitle">Responder al ticket</span>
                                </div>
                            </div>
                            <?php if ($topic['is_close'] === 1) : ?>
                                <div class="forumPostBanner">
                                    <p>Este ticket está cerrado.</p>
                                    <div class="forumPostBannerIcon"></div>
                                </div>
                            <?php else : ?>
                                <div class="forumPostWriteBoxEditor">
                                    <div class="forumPostWriteEditor webHtmlThread">
                                        <div class="mytextarea">
                                            <div id="editor"></div>
                                            <input type="file" id="file-upload" style="display:none;"
                                                accept="video/mp4, image/jpeg, image/gif, image/png">
                                        </div>
                                    </div>
                                </div>
                                <div class="forumPostWriteBoxSep">
                                    <div class="forumPostWriteBoxButton">Publicar respuesta</div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php else : ?>
                    <div class="forumInformation">
                        <div class="forumInformationAvatar">
                            <div class="forumInformationImage"></div>
                        </div>
                        <div class="forumInformationContainer">
                            <div class="forumInformationContainerTitle">¡Bienvenido al nuevo centro de ayuda y soporte! 🎉</div>
                            <div class="forumInformationContainerText">
                                <p>El centro de soporte está disponible para ayudarte en tu aventura dentro de <?= SITE_NAME; ?>. En esta sección puedes consultar artículos de ayuda y guías.<br>
                                    <strong>Si tienes dudas o solicitudes específicas sobre el juego o tu cuenta, puedes abrir un ticket de soporte y un miembro del equipo te responderá rápidamente.</strong>
                                </p>
                            </div>
                        </div>
                    </div>

                    <h2>Artículos de ayuda</h2>
                    <div class="forumSupportNews">
                        <div class="forumSupportNewsBox" data-name="HelpPresentation">
                            <img src="<?= SITE_URL; ?>/assets/img/forum/support_news_presentation.png">
                            <div class="forumSupportNewsBoxBubble">
                                <div class="forumSupportNewsBoxContent">
                                    ¿Qué es <?= SITE_NAME; ?>?
                                </div>
                            </div>
                        </div>

                        <div class="forumSupportNewsBox" data-name="HelpHowToPlay">
                            <img src="<?= SITE_URL; ?>/assets/img/forum/support_news_howtoplay.png">
                            <div class="forumSupportNewsBoxBubble">
                                <div class="forumSupportNewsBoxContent">
                                    ¿Cómo jugar?
                                </div>
                            </div>
                        </div>

                        <div class="forumSupportNewsBox" data-name="HelpCityAttitude">
                            <img src="<?= SITE_URL; ?>/assets/img/forum/support_news_cityattitude.png">
                            <div class="forumSupportNewsBoxBubble">
                                <div class="forumSupportNewsBoxContent">
                                    Normas de la comunidad
                                </div>
                            </div>
                        </div>

                        <div class="forumSupportNewsBox" data-name="HelpSecurity">
                            <img src="<?= SITE_URL; ?>/assets/img/forum/support_news_security.png">
                            <div class="forumSupportNewsBoxBubble">
                                <div class="forumSupportNewsBoxContent">
                                    Consejos de seguridad
                                </div>
                            </div>
                        </div>

                        <div class="forumSupportNewsBox" data-name="HelpProblem">
                            <img src="<?= SITE_URL; ?>/assets/img/forum/support_news_problems.png">
                            <div class="forumSupportNewsBoxBubble">
                                <div class="forumSupportNewsBoxContent">
                                    ¿Problemas con un usuario?
                                </div>
                            </div>
                        </div>

                        <div class="forumSupportNewsBox" data-name="HelpCasino">
                            <img src="<?= SITE_URL; ?>/assets/img/forum/support_news_casino.png">
                            <div class="forumSupportNewsBoxBubble">
                                <div class="forumSupportNewsBoxContent">
                                    ¿Cómo jugar en el casino?
                                </div>
                            </div>
                        </div>

                        <div class="forumSupportNewsBox" data-name="HelpCmds">
                            <img src="<?= SITE_URL; ?>/assets/img/forum/support_news_commands.png">
                            <div class="forumSupportNewsBoxBubble">
                                <div class="forumSupportNewsBoxContent">
                                    Lista de comandos
                                </div>
                            </div>
                        </div>

                        <div class="forumSupportNewsBox" data-name="HelpEnables">
                            <img src="<?= SITE_URL; ?>/assets/img/forum/support_news_enables.png">
                            <div class="forumSupportNewsBoxBubble">
                                <div class="forumSupportNewsBoxContent">
                                    Lista de efectos
                                </div>
                            </div>
                        </div>

                        <div class="forumSupportNewsBox" data-name="HelpHanditems">
                            <img src="<?= SITE_URL; ?>/assets/img/forum/support_news_listhanditems.png">
                            <div class="forumSupportNewsBoxBubble">
                                <div class="forumSupportNewsBoxContent">
                                    Lista de handitems (objetos)
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (!$type && !$topicId): ?>
                    <a href="/cgu" class="mobileSupportTerms">Términos y condiciones</a>
                <?php endif; ?>
                <div class="forumTopicsSearch"></div>
                <br>
            </div>
        <?php else : ?>
            <?php if (!$userManager->checkSessionPlayerId()) : ?>
                <div style="height: 400px;" class="Empty">
                    <div class="FrankIcon"></div>
                    <div class="EmptyText">Debes iniciar sesión para enviar un ticket.</div>
                    <div class="EmptyButton EmptyButtonLogin">Iniciar sesión</div>
                </div>
            <?php else : ?>
                <div class="threadEditId JavaScriptData"><?= $editId ? $topic['id'] : '' ?></div>
                <div class="threadEditCategory JavaScriptData"><?= $editId ? $topic['category_id'] : '' ?></div>
                <script type="application/json" class="threadEditContent"><?= $escapedContent ?? '""' ?></script>
                <div class="floater">
                    <div class="left leftNoBorder">
                        <div class="forumSearch">
                            <div class="forumMyNavigationContainer">
                                <a href="/support" class="forumMyNavigationButtonBlue">
                                    <div class="forumMyNavigationButtonBlueIcon"></div>
                                </a>
                                <a href="/support/my" class="forumSMyNavigationButton">
                                    <div class="forumNavigationButtonIcon forumSNavigationButtonIconMyTopic"></div>
                                    <span class="forumMyNavigationButtonText">Mis tickets</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="center centerLarge forumCreate">
                    <div class="topbar">
                        <input type="text" class="title" id="title" name="title"
                            value="<?= $editId ? htmlspecialchars($topic['title'], ENT_QUOTES, 'UTF-8') : '' ?>"
                            placeholder="Título del ticket">
                        <select class="select">
                            <option value="21">Reportar usuario</option>
                            <option value="22">Reclutamiento</option>
                            <option value="23">Preguntas y dudas</option>
                            <option value="24">Problemas de cuenta</option>
                        </select>
                    </div>
                    <div style="padding: 12px 16px;text-align: center;font-size: 15px;margin: 12px 0;background: var(--city-grey);border-radius: 8px;font-weight:600;">
                        Para ayudarnos a resolver tu consulta más rápido, ¡por favor adjunta capturas de pantalla si es posible!
                    </div>
                    <div class="mytextarea">
                        <div id="editor"></div>
                        <input type="file" id="file-upload" style="display:none;"
                            accept="video/mp4, image/jpeg, image/gif, image/png">
                    </div>
                    <div class="buttons">
                        <div class="button publish">
                            Enviar ticket
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        <script type="text/javascript">
            import('<?= ContextManager::fileTime('/website/support/support.js'); ?>').then((obj) => new obj.Support());
        </script>
        <?php if ($topicId) : ?>
            <script type="text/javascript">
                import('<?= ContextManager::fileTime('/website/support/post/support-post.js'); ?>').then((obj) => new obj.SupportPost());
            </script>
        <?php elseif ($type === "new" || $editId) : ?>
            <script type="text/javascript">
                import('<?= ContextManager::fileTime('/website/support/create/support-create.js'); ?>').then((obj) => new obj.SupportCreate());
            </script>
        <?php else : ?>
            <script type="text/javascript">
                import('<?= ContextManager::fileTime('/modules/help/module-help.js'); ?>').then((obj) => new obj.ModuleHelp());
            </script>
        <?php endif; ?>
    </div>
</body>

</html>
