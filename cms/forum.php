<?php
require_once __DIR__ . '/website/global/global.php';
$userManager->checkUserAccess();

$titlePages = [
    "new" => "Crear un tema",
    "drafts" => "Mis borradores",
    "my" => "Mis temas",
    "settings" => "Ajustes del foro"
];

$type = $_GET['type'] ?? null;
$topicId = isset($_GET['forumid']) ? $securityManager->sanitize($_GET['forumid']) : null;
$editId = isset($_GET['editid']) ? $securityManager->sanitize($_GET['editid']) : null;

$hiddenCategories = [];
if (isset($_COOKIE['session_player_id'])) {
    $stmtHidden = $pdo->prepare("SELECT forum_hidden_categories FROM habboworld_users WHERE user_id = :uid");
    $stmtHidden->execute(['uid' => $userSID]);
    $hiddenStr = $stmtHidden->fetchColumn();
    if ($hiddenStr) {
        $hiddenCategories = array_filter(explode(',', (string)$hiddenStr), 'strlen');
    }
}

if ($type === "settings" && !$userManager->checkSessionPlayerId()) {
    header('Location: /index');
    exit;
}

if ($topicId) {
    $stmt = $pdo->prepare("SELECT * FROM habboworld_forums WHERE id = :id");
    $stmt->execute(['id' => $topicId]);
    $topic = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($topic) {
        $titlePage = $securityManager->sanitize($topic['title']);
    } else {
        $titlePage = "Foro";
    }
} else {
    $titlePage = isset($titlePages[$type]) ? $titlePages[$type] : "Foro";
}

if ($type === "new" && $editId) {
    $stmt = $pdo->prepare("SELECT * FROM habboworld_forums WHERE id = :id AND user_id = :user_id");
    $stmt->execute(['id' => $editId, 'user_id' => $userSID]);
    $topic = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($topic) {
        $titlePage = "Editar el tema : " . $securityManager->sanitize($topic['title']);

        $stmt = $pdo->prepare("SELECT * FROM habboworld_forum_comments WHERE forum_id = :forum_id ORDER BY id ASC LIMIT 1");
        $stmt->execute(['forum_id' => $editId]);
        $firstComment = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($firstComment) {
            $escapedContent = json_encode($firstComment['body']);
        }
    } else {
        $titlePage = "Crear un tema";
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

    <link rel="icon" type="image/x-icon" href="/favicon.ico">

    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/style/style.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/style/theme.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/website/website.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/website/global/header/header.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/modules/modules.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/modules/center/modules-center.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/website/forum/forum.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/website/forum/create/forum-create.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/website/forum/post/forum-post.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/website/forum/settings/forum-settings.css'); ?>">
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
        <?php
        $forbiddenTypes = ["my", "drafts", "edit", "settings"];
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
            <div class="center centerFull">
                <div class="forumHeader">
                    <div class="forumHeaderLeft">
                        <div class="forumHeaderBubbleCategory forumHeaderBubbleCategoryFirst">
                            <?php
                            $categorie = isset($_GET['categorie']) ? (int) $_GET['categorie'] : 0;

                            $title = 'Todos los temas';
                            $catType = null;

                            if ($categorie) {
                                $stmt = $pdo->prepare("SELECT title, `type` FROM habboworld_forum_categories WHERE id = :id");
                                $stmt->execute(['id' => $categorie]);
                                if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    $title = $securityManager->sanitize($row['title']);
                                    $catType = $securityManager->sanitize($row['type']);
                                }
                            }

                            if ($catType === null) {
                                echo "<div class=\"forumHeaderBubbleCategoryIcon forumHeaderBubbleCategoryIconTopics\"></div><span>{$title}</span>";
                            } else {
                                echo "<div class=\"forumHeaderBubbleCategoryIcon\">
                                        <img src=\"" . SITE_URL . "/assets/img/forum/icon_{$catType}.png\">
                                    </div><span>{$title}</span>";
                            }
                            ?>
                            <div class="forumHeaderBubbleCategoryMore">
                                <div class="forumHeaderBubbleCategoryMoreIcon"></div>
                            </div>
                        </div>
                        <div class="forumHeaderPicker ScrollBox">
                            <a href="/forum" class="forumHeaderBubbleCategory">
                                <div class="forumHeaderBubbleCategoryIcon forumHeaderBubbleCategoryIconTopics"></div>
                                <span>Todos los temas</span>
                            </a>
                            <?php
                            $stmt = $pdo->query("SELECT id, title, `type` FROM habboworld_forum_categories ORDER BY id");
                            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $categorieItem) {
                                $id = (int) $categorieItem['id'];
                                $isHidden = in_array((string)$id, $hiddenCategories);
                                $displayStyle = $isHidden ? ' style="display: none;"' : '';
                                $title = $securityManager->sanitize($categorieItem['title']);
                                $catType = $securityManager->sanitize($categorieItem['type']);
                                $url = $contextManager->generateSeoUrl($categorieItem['title']);

                                echo "
                                <a href=\"/forum/categorie/{$id}/1/{$url}\" class=\"forumHeaderBubbleCategory forumHeaderCategoryItem_{$id}\" data-category-id=\"{$id}\"{$displayStyle}>
                                    <div class=\"forumHeaderBubbleCategoryIcon\">
                                        <img src=\"" . SITE_URL . "/assets/img/forum/icon_{$catType}.png\">
                                    </div>
                                    <span>{$title}</span>
                                </a>";
                            }
                            ?>
                        </div>

                        <a href="/forum/new" class="forumHeaderBubble">
                            <div class="forumHeaderBubbleIcon forumHeaderBubbleIconNewTopic"></div>
                            <div class="forumHeaderBubbleText">Crear un tema</div>
                        </a>
                        <a href="/forum/drafts" class="forumHeaderBubble">
                            <div class="forumHeaderBubbleIcon forumHeaderBubbleIconMyDraft"></div>
                            <div class="forumHeaderBubbleText">Mis borradores</div>
                        </a>
                        <a href="/forum/my" class="forumHeaderBubble">
                            <div class="forumHeaderBubbleIcon forumHeaderBubbleIconMyTopic"></div>
                            <div class="forumHeaderBubbleText">Mis temas</div>
                        </a>
                        <a href="/forum/settings" class="forumHeaderBubble">
                            <div class="forumHeaderBubbleIcon forumHeaderBubbleIconSettings"></div>
                            <div class="forumHeaderBubbleText">Ajustes del foro</div>
                        </a>
                    </div>
                    <div class="forumSearchBox">
                        <div class="forumSearchBoxBubble">
                            <div class="forumSearchBoxBubbleLeft">
                                <input type="text" class="forumSearchBoxWrite" placeholder="Buscar un tema...">
                            </div>
                            <div class="forumSearchBoxBubbleRight">
                                <div class="forumSearchBoxIcon"></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($type === "new" || $editId) : ?>
                <?php if ($userManager->checkSessionPlayerId()) : ?>
                    <div class="threadEditId JavaScriptData"><?= $editId ? $topic['id'] : '' ?></div>
                    <div class="threadEditCategory JavaScriptData"><?= $editId ? $topic['category_id'] : '' ?></div>
                    <div class="floater">
                        <div class="left leftNoBorder">
                            <div class="forumSearch">
                                <div class="forumMyNavigationContainer">
                                    <a href="/forum" class="forumMyNavigationButtonBlue">
                                        <div class="forumMyNavigationButtonBlueIcon"></div>
                                    </a>
                                    <a href="/forum/drafts" class="forumMyNavigationButton">
                                        <div class="forumNavigationButtonIcon forumNavigationButtonIconMyDraft"></div>
                                        <span class="forumMyNavigationButtonText">Mis borradores</span>
                                    </a>
                                    <a href="/forum/my" class="forumMyNavigationButton">
                                        <div class="forumNavigationButtonIcon forumNavigationButtonIconMyTopic"></div>
                                        <span class="forumMyNavigationButtonText">Mis temas</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="center centerLarge forumCreate">
                        <div class="topbar">
                            <input type="text" class="title" id="title" name="title"
                                placeholder="Título de tu tema..."
                                value="<?= $editId ? $securityManager->sanitize($topic['title']) : '' ?>">
                            <select class="select" id="select" name="select">
                                <option value="">Selecciona una categoría</option>
                                <?php
                                $stmt = $pdo->prepare("SELECT * FROM habboworld_forum_categories WHERE min_rank <= :min_rank ORDER BY id ASC");
                                $stmt->execute(['min_rank' => $userManager->getUserColumn($userSID, 'rank')]);
                                $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                if ($categories) {
                                    foreach ($categories as $cat) {
                                        $selected = ($editId && $topic['category_id'] == $cat['id']) ? 'selected' : '';
                                        echo '<option value="' . $cat['id'] . '" ' . $selected . '>' . $securityManager->sanitize($cat['title']) . '</option>';
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="mytextarea">
                            <div id="editor"></div>
                            <input type="file" id="file-upload" style="display:none;"
                                accept="video/mp4, image/jpeg, image/gif, image/png">
                        </div>
                        <div class="buttons">
                            <div class="button draft">Guardar borrador</div>
                            <div class="button publish">Publicar tema</div>
                        </div>
                    </div>
                <?php else : ?>
                    <div style="height: 400px;" class="Empty">
                        <div class="FrankIcon"></div>
                        <div class="EmptyText">Debes iniciar sesión para crear un tema en el foro.</div>
                        <div class="EmptyButton EmptyButtonLogin">Iniciar sesión</div>
                    </div>
                <?php endif; ?>
            <?php elseif ($topicId) : ?>
                <div class="postThreadId JavaScriptData"><?= $topic['id'] ?></div>
                <div class="forumPostWriteContainer">
                    <?php
                    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
                    $limit = 10;
                    $offset = ($page - 1) * $limit;

                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM habboworld_forum_comments WHERE forum_id = :forum_id");
                    $stmt->execute(['forum_id' => $topicId]);
                    $totalPosts = $stmt->fetchColumn();
                    $totalPages = ceil($totalPosts / $limit);

                    $stmt = $pdo->prepare("SELECT * FROM habboworld_forum_comments WHERE forum_id = :forum_id ORDER BY id ASC LIMIT :offset, :limit");
                    $stmt->bindValue(':forum_id', $topicId, PDO::PARAM_INT);
                    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
                    $stmt->execute();
                    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    if ($posts) {
                        $isFirst = ($page === 1);
                        foreach ($posts as $post) {
                            $postId = (int)$post['id'];
                            $authorId = (int)$post['user_id'];
                            $authorName = $userManager->getUserColumn($authorId, 'username');
                            $authorLook = $userManager->getUserColumn($authorId, 'look');
                            $authorMotto = $userManager->getUserColumn($authorId, 'motto');
                            $authorOnline = ($userManager->getUserColumn($authorId, 'online') == 1);
                            $body = $post['body'];
                            $createdAt = $contextManager->time_ago($post['created_at'], true);
                            $avatarUrl = $userManager->getHWUserColumn($authorId, 'avatar_url');

                            if ($avatarUrl) {
                                $avatarImg = '<img class="AvatarImage" src="' . SITE_URL . '/uploads/avatars/' . $avatarUrl . '">';
                            } else {
                                $avatarImg = '<img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=' . $authorLook . '&amp;direction=2&amp;head_direction=2" class="AvatarFigureCustom">';
                            }

                            $bannerUrl = $userManager->getHWUserColumn($authorId, 'banner_url');
                            $accountCreated = date('d-m-Y', $userManager->getUserColumn($authorId, 'account_created'));
                            $accountLastLogged = strtolower($contextManager->time_ago($userManager->getUserColumn($authorId, 'last_online'), true));
                            $status = $authorOnline ? 'On' : 'Off';

                            if (!empty($bannerUrl)) {
                                $bannerImg = '<img class="BannerImage" src="' . SITE_URL . '/uploads/banners/' . $bannerUrl . '">';
                            } else {
                                $bannerImg = '<img src="' . SITE_URL . '/assets/img/empty.png">';
                            }

                            $firstClass = $isFirst ? ' forumPostWriteBoxFirst' : '';
                            
                            $buttonsHtml = '';
                            $hasButtons = false;
                            if ($userManager->checkSessionPlayerId() && ($userSID == $authorId || $userManager->getUserColumn($userSID, 'rank') >= 5)) {
                                $buttonsHtml .= '<div class="forumPostWriteBubbleButton forumPostWriteBubbleButtonEdit">Editar</div>';
                                $buttonsHtml .= '<div class="forumPostWriteBubbleButton forumPostWriteBubbleButtonDelete">Eliminar</div>';
                                $hasButtons = true;
                            }
                            if ($userManager->checkSessionPlayerId() && $userManager->getUserColumn($userSID, 'rank') >= 5 && $isFirst) {
                                $buttonsHtml .= '<div class="forumPostWriteBubbleButton forumPostWriteBubbleButtonClose">' . ($topic['is_close'] ? 'Abrir tema' : 'Cerrar tema') . '</div>';
                                $buttonsHtml .= '<div class="forumPostWriteBubbleButton forumPostWriteBubbleButtonStick">' . ($topic['is_pin'] ? 'Desfijar tema' : 'Fijar tema') . '</div>';
                                $hasButtons = true;
                            }
                            $buttonsBlock = $hasButtons ? '<div class="forumPostWriteBubbleButtons">' . $buttonsHtml . '</div>' : '';

                            echo '
                            <div class="forumPostWriteBox' . $firstClass . ' forumPostWriteBoxPost" data-id="' . $postId . '" data-thread="' . $topicId . '">
                                <div class="forumPostPlayerBox">
                                    <a href="/profil/' . $authorName . '" class="forumPostPlayerRounder">
                                        <div class="forumPostPlayerRounderCadre">
                                            <div class="profilInfos">
                                                <div style="height: 46px;width: 46px;" class="forumPostprofilAvatar">
                                                    ' . $avatarImg . '
                                                </div>
                                                <div class="forumPlayer' . $status . 'lineOnPost"></div>
                                                <div class="profilCoverBox forumPostPlayerProfil">
                                                    <div class="profilCover">
                                                        <div class="profilCoverContainer">
                                                            ' . $bannerImg . '
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="profilUserBox">
                                                    <div class="profilUserBoxUsername">' . $authorName . '</div>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                    <div class="forumPostMessageBox">
                                        Miembro desde ' . $accountCreated . '
                                    </div>
                                    <div class="forumPostMessageBox">
                                        Última conexión ' . $accountLastLogged . '
                                    </div>
                                </div>

                                <div class="forumPostContainer" style="width: 100%;">
                                    <div class="forumPostTimeBox">
                                        <div class="forumPostTimeIcon"></div>
                                        <span>' . $createdAt . '</span>
                                    </div>
                                    <div class="forumPostWriteBubble webHtmlThread">
                                        <div class="forumPostWriteBubbleContent webHtmlContent">' . $body . '</div>
                                        ' . $buttonsBlock . '
                                    </div>
                                </div>
                            </div>';
                            $isFirst = false;
                        }
                    }
                    ?>
                    <div class="forumTitleBox">
                        <div class="forumTitleBoxLeft">
                            <span class="forumTitle">Responder al tema</span>
                        </div>
                        <?php
                        if ($totalPages > 1) {
                            $baseUrl = "/forum/" . $topicId . "-" . $contextManager->generateSeoUrl($topic['title']);
                            echo '<div class="forumTitleBoxRight">';

                            if ($page > 1) {
                                echo '<a href="' . $baseUrl . '/' . ($page - 1) . '" class="forumPaginationFlecheLeftIcon"></a>';
                            } else {
                                echo '<div class="forumPaginationFlecheLeftIcon forumPaginationDisabled"></div>';
                            }

                            for ($i = 1; $i <= $totalPages; $i++) {
                                $active = ($i == $page) ? 'forumPaginationCurrent' : '';
                                echo '<a href="' . $baseUrl . '/' . $i . '" class="forumPaginationBubble ' . $active . '">' . $i . '</a>';
                            }

                            if ($page < $totalPages) {
                                echo '<a href="' . $baseUrl . '/' . ($page + 1) . '" class="forumPaginationFlecheRightIcon"></a>';
                            } else {
                                echo '<div class="forumPaginationFlecheRightIcon forumPaginationDisabled"></div>';
                            }

                            echo '</div>';
                        }
                        ?>
                    </div>
                    <?php if ($topic['is_draft'] === 1) : ?>
                        <div class="forumPostBanner">
                            <p>Este tema es un borrador y no admite comentarios aún.</p>
                            <div class="forumPostBannerIcon"></div>
                        </div>
                    <?php elseif ($topic['is_close'] === 1) : ?>
                        <div class="forumPostBanner">
                            <p>Este tema está actualmente cerrado.</p>
                            <div class="forumPostBannerIcon"></div>
                        </div>
                    <?php else : ?>
                        <?php if ($userManager->checkSessionPlayerId()) : ?>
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
                        <?php else : ?>
                            <div style="height: 400px;" class="Empty">
                                <div class="FrankIcon"></div>
                                <div class="EmptyText">Debes iniciar sesión para participar en el foro.</div>
                                <div class="EmptyButton EmptyButtonLogin">Iniciar sesión</div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php elseif (!$userManager->checkSessionPlayerId() && in_array($type, ["my", "drafts", "settings"])) : ?>
                <div class="center centerFull">
                    <div style="height: 400px;" class="Empty">
                        <div class="FrankIcon"></div>
                        <div class="EmptyText">Debes iniciar sesión para ver tus borradores y temas.</div>
                        <div class="EmptyButton EmptyButtonLogin">Iniciar sesión</div>
                    </div>
                    <div class="forumTopicsSearch"></div>
                    <br>
                </div>
            <?php elseif ($type === null || $type === "drafts" || $type === "my") : ?>
                <div class="forumTopicsContainer">
                    <?php
                    $topicsPerPage = 24;
                    $currentPage = isset($_GET['page']) ? max(1, $_GET['page']) : 1;
                    $categorie = isset($_GET['categorie']) ? $_GET['categorie'] : '0';
                    $isDraftsPage = isset($_GET['type']) && $_GET['type'] == "drafts";
                    $isMyPage = isset($_GET['type']) && $_GET['type'] == "my";

                    $category_name = 'todos-los-temas';
                    if (!$isDraftsPage && !$isMyPage && !empty($categorie) && $categorie != '0') {
                        $stmtCat = $pdo->prepare("SELECT title FROM habboworld_forum_categories WHERE id = :category_id");
                        $stmtCat->bindValue(':category_id', $categorie, PDO::PARAM_INT);
                        $stmtCat->execute();
                        $category_name = $contextManager->generateSeoUrl($stmtCat->fetchColumn()) ?: 'todos-los-temas';
                    }

                    if ($isDraftsPage && $userManager->checkUserAccess()) {
                        $sqlCount = "SELECT COUNT(*) FROM habboworld_forums WHERE user_id = :user_id AND is_draft = 1";
                    } elseif ($isMyPage && $userManager->checkUserAccess()) {
                        $sqlCount = "SELECT COUNT(*) FROM habboworld_forums WHERE user_id = :user_id";
                    } elseif ($categorie == '0') {
                        $sqlCount = "SELECT COUNT(*) FROM habboworld_forums WHERE is_draft = 0";
                    } else {
                        $sqlCount = "SELECT COUNT(*) FROM habboworld_forums WHERE category_id = :category_id AND is_draft = 0";
                    }

                    $stmtCount = $pdo->prepare($sqlCount);
                    if (($isDraftsPage || $isMyPage) && $userManager->checkUserAccess()) {
                        $stmtCount->bindValue(':user_id', $userSID, PDO::PARAM_INT);
                    } elseif ($categorie != '0') {
                        $stmtCount->bindValue(':category_id', $categorie, PDO::PARAM_INT);
                    }
                    $stmtCount->execute();
                    $totalTopics = $stmtCount->fetchColumn();
                    $totalPages = max(1, ceil($totalTopics / $topicsPerPage));
                    $currentPage = min($currentPage, $totalPages);
                    $offset = ($currentPage - 1) * $topicsPerPage;

                    if ($isDraftsPage) {
                        $sql = "SELECT f.*, NULL AS category_name,
                (SELECT COUNT(*) FROM habboworld_forum_views v WHERE v.forum_id = f.id) AS views_count,
                (SELECT COUNT(*) FROM habboworld_forum_comments c WHERE c.forum_id = f.id) AS comments_count
                FROM habboworld_forums f
                WHERE f.user_id = :user_id AND f.is_draft = 1
                ORDER BY f.update_at DESC
                LIMIT :offset, :limit";
                    } elseif ($isMyPage) {
                        $sql = "SELECT f.*, c.title AS category_name,
                (SELECT COUNT(*) FROM habboworld_forum_views v WHERE v.forum_id = f.id) AS views_count,
                (SELECT COUNT(*) FROM habboworld_forum_comments c WHERE c.forum_id = f.id) AS comments_count
                FROM habboworld_forums f
                LEFT JOIN habboworld_forum_categories c ON f.category_id = c.id
                WHERE f.user_id = :user_id
                ORDER BY f.update_at DESC
                LIMIT :offset, :limit";
                    } elseif ($categorie == '0') {
                        $sql = "SELECT f.*, c.title AS category_name,
                (SELECT COUNT(*) FROM habboworld_forum_views v WHERE v.forum_id = f.id) AS views_count,
                (SELECT COUNT(*) FROM habboworld_forum_comments c WHERE c.forum_id = f.id) AS comments_count
                FROM habboworld_forums f
                LEFT JOIN habboworld_forum_categories c ON f.category_id = c.id
                WHERE f.is_draft = 0
                ORDER BY f.update_at DESC
                LIMIT :offset, :limit";
                    } else {
                        $sql = "SELECT f.*, c.title AS category_name,
                (SELECT COUNT(*) FROM habboworld_forum_views v WHERE v.forum_id = f.id) AS views_count,
                (SELECT COUNT(*) FROM habboworld_forum_comments c WHERE c.forum_id = f.id) AS comments_count
                FROM habboworld_forums f
                LEFT JOIN habboworld_forum_categories c ON f.category_id = c.id
                WHERE f.category_id = :category_id AND f.is_draft = 0
                ORDER BY f.update_at DESC
                LIMIT :offset, :limit";
                    }

                    $stmt = $pdo->prepare($sql);

                    if ($isDraftsPage || $isMyPage) {
                        if (isset($_COOKIE['session_player_id'])) {
                            $stmt->bindValue(':user_id', $userSID, PDO::PARAM_INT);
                        } else {
                            exit;
                        }
                    } elseif ($categorie != '0') {
                        $stmt->bindValue(':category_id', $categorie, PDO::PARAM_INT);
                    }

                    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                    $stmt->bindValue(':limit', $topicsPerPage, PDO::PARAM_INT);
                    $stmt->execute();
                    $forums = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    if ($forums) {
                        foreach ($forums as $forum) {
                            $id = $securityManager->sanitize($forum['id']);
                            $url = $contextManager->generateSeoUrl($forum['title']);
                            $status = ($userManager->getUserColumn($forum['user_id'], 'online') == 1) ? "On" : "Off";
                            $title = $securityManager->sanitize($forum['title']);
                            $last_activity = ($forum['is_draft'] == 0) ? "Última actividad " . strtolower($contextManager->time_ago($forum['update_at'], true)) : "No publicado";
                            $pin = ($forum['is_pin'] == 1) ? '<div class="forumTopicsBubbleEpingleIcon"></div>' : '';
                            $closed = ($forum['is_close'] == 0) ? '' : '<div class="forumTopicsBubbleClosedIcon"></div>';
                            $views = $forum['views_count'] ?? 0;
                            $comments = $forum['comments_count'] ?? 0;

                            if ($userManager->getHWUserColumn($forum['user_id'], 'avatar_url') != "") {
                                $avatar = '<img class="AvatarImage" src="' . SITE_URL . '/uploads/avatars/' . $userManager->getHWUserColumn($forum['user_id'], 'avatar_url') . '">';
                            } else {
                                $avatar = '<img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=' . $userManager->getUserColumn($forum['user_id'], 'look') . '&amp;direction=2&amp;head_direction=2" class="AvatarFigureCustom">';
                            }
                            echo '
                                <a href="/forum/' . $id . '-' . $url . '" class="forumTopicsBubble">
                                    ' . $pin . '
                                    <div class="forumTopicsBubbleIcons">' . $closed . '</div>
                                    <div class="forumAvatar">
                                        <div class="forumAvatarBubble">' . $avatar . '</div>
                                        <div class="forumPlayer' . $status . 'line"></div>
                                    </div>
                                    <div class="forumData">
                                        <div class="forumDataTitle">' . $title . '</div>
                                        <div class="forumDataActivity">' . $last_activity . '</div>
                                    </div>
                                    <div class="forumView">
                                        <div class="forumViewBar"></div>
                                        <div class="forumViewIcon">
                                            <div class="forumViewIconChat"></div>
                                            <div class="forumViewText">' . $comments . '</div>
                                        </div>
                                        <div class="forumViewIcon">
                                            <div class="forumViewIconEyes"></div>
                                            <div class="forumViewText">' . $views . '</div>
                                        </div>
                                    </div>
                                </a>';
                        }
                    } else {
                        echo '</div><div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">No hay temas disponibles en el foro.</div></div>';
                    }
                    ?>

                    <?php if ($totalPages > 1): ?>
                        <div class="forumPagination">
                            <?php
                            $paginationBaseUrl = $isMyPage ? "/forum/my" : ($isDraftsPage ? "/forum/drafts" : "/forum/categorie/{$categorie}");
                            echo '<a href="' . $paginationBaseUrl . '/' . max(1, $currentPage - 1) . ($isDraftsPage ? '' : '/' . urlencode($category_name)) . '" class="forumPaginationFlecheLeftIcon"></a>';
                            for ($i = 1; $i <= $totalPages; $i++) {
                                echo '<a href="' . $paginationBaseUrl . '/' . $i . ($isMyPage ? '' : ($isDraftsPage ? '' : '/' . urlencode($category_name))) . '" class="forumPaginationBubble ' . (($i == $currentPage) ? 'forumPaginationCurrent' : '') . '">' . $i . '</a>';
                            }
                            echo '<a href="' . $paginationBaseUrl . '/' . min($totalPages, $currentPage + 1) . ($isDraftsPage ? '' : '/' . urlencode($category_name)) . '" class="forumPaginationFlecheRightIcon"></a>';
                            ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="forumTopicsSearch"></div>
                <br>
            <?php elseif ($type === "settings") : ?>
                <?php if ($userManager->checkSessionPlayerId()) : ?>
                    <div class="forumTitleBox">
                        <div class="forumTitleBoxLeft">
                            <span class="forumTitle">Ajustes del foro</span>
                        </div>
                    </div>
                    <div class="forumSettings">
                        <div class="forumSettingsTitle">
                            Activar / Desactivar visualización de categorías
                        </div>
                        <div class="forumSettingsBox">
                            <?php
                            $stmtAllCats = $pdo->query("SELECT * FROM habboworld_forum_categories ORDER BY id");
                            $allCats = $stmtAllCats->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($allCats as $index => $cat) {
                                $catId = (int)$cat['id'];
                                $catTitle = $securityManager->sanitize($cat['title']);
                                $catType = $securityManager->sanitize($cat['type']);
                                $isEnabled = !in_array((string)$catId, $hiddenCategories);
                                $switchClass = $isEnabled ? 'settingsChoiceBubbleOn' : 'settingsChoiceBubbleOff';
                                $isLast = ($index === count($allCats) - 1) ? ' settingsForumLastBubble' : '';
                                echo '
                                <div class="forumSettingsBubble' . $isLast . '">
                                    <div class="settingsBubbleBoxHigh">
                                        <img src="' . SITE_URL . '/assets/img/forum/icon_' . $catType . '.png" alt="" class="forumSettingsIcon">
                                    </div>
                                    <div class="forumSettingsBubbleBoxCenter">
                                        <span class="forumSettingsBubbleText">' . $catTitle . '</span>
                                    </div>
                                    <div class="settingsBubbleBoxDown">
                                        <div class="settingsChoiceBubble" data-action="categories_id.' . $catId . '">
                                            <div class="' . $switchClass . '"></div>
                                        </div>
                                    </div>
                                </div>';
                            }
                            ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <script type="text/javascript">
            import('<?= ContextManager::fileTime('/website/forum/forum.js'); ?>').then((obj) => new obj.Forum());
        </script>
        <?php if ($titlePage === "Crear un tema") : ?>
            <script type="text/javascript">
                import('<?= ContextManager::fileTime('/website/forum/create/forum-create.js'); ?>').then((obj) => new obj.ForumCreate());
            </script>
        <?php elseif ($titlePage === "Ajustes del foro") : ?>
            <script type="text/javascript">
                import('<?= ContextManager::fileTime('/website/forum/settings/forum-settings.js'); ?>').then((obj) => new obj.forumSettings());
            </script>
        <?php elseif ($topicId) : ?>
            <script type="text/javascript">
                import('<?= ContextManager::fileTime('/website/forum/post/forum-post.js'); ?>').then((obj) => new obj.ForumPost());
            </script>
        <?php endif; ?>
    </div>
</body>

</html>