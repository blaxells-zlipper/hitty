<?php
require_once dirname(__DIR__, 1) . '/website/global/global.php';
$userManager->checkUserAccess();

if (!$userManager->checkSessionPlayerId()) {
    header('Location: /console/login');
    exit;
}

if ($userManager->getUserColumn($userSID, 'rank') <= 6) {
    header('Location: /console/login');
    exit;
}

$page = "forum";

if (isset($_POST['submit_action_status'])) {
    if (!empty($_POST['forumid'])) {
        $forumId = $_POST['forumid'];
        $sql = "SELECT id, title, is_close FROM habboworld_forums WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $forumId]);
        $forum = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($forum) {
            if ($forum['is_close'] === 0) {
                $sqlForum = "UPDATE habboworld_forums SET is_close = :is_close WHERE id = :id";
                $stmtForum = $pdo->prepare($sqlForum);
                $stmtForum->execute(['is_close' => "1", 'id' => $forumId]);
                $success = "Le thread a bien été fermé.";
                $userManager->addHistory($userSID, 'Ferme le thread (ID: ' . $forum['id'] . ') ' . $forum['title'] . '.');
            } else {
                $sqlForum = "UPDATE habboworld_forums SET is_close = :is_close WHERE id = :id";
                $stmtForum = $pdo->prepare($sqlForum);
                $stmtForum->execute(['is_close' => "0", 'id' => $forumId]);
                $success = "Le thread a bien été ouvert.";
                $userManager->addHistory($userSID, 'Ouvre le sujet (ID: ' . $forum['id'] . ') ' . $forum['title'] . '.');
            }
        } else {
            $error = "Ce thread est introuvable.";
        }
    } else {
        $error = "Une erreur est survenue.";
    }
}

if (isset($_POST['submit_action_delete'])) {
    if (!empty($_POST['forumid'])) {
        $forumId = $_POST['forumid'];
        $sql = "SELECT id, title FROM habboworld_forums WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $forumId]);
        $forum = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($forum) {
            $sqlForumComments = "DELETE FROM habboworld_forum_comments WHERE forum_id = :forum_id";
            $stmtForumComments = $pdo->prepare($sqlForumComments);
            $stmtForumComments->execute(['forum_id' => $forumId]);
            $success = "Le thread a bien été supprimé.";
            $userManager->addHistory($userSID, 'Supprime le thread (ID: ' . $forum['id'] . ') ' . $forum['title'] . '.');
            $sqlForum = "DELETE FROM habboworld_forums WHERE id = :id";
            $stmtForum = $pdo->prepare($sqlForum);
            $stmtForum->execute(['id' => $forumId]);
        } else {
            $error = "Ce thread est introuvable.";
        }
    } else {
        $error = "Une erreur est survenue.";
    }
}
?>
<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="Content-Language" content="fr">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Console de <?= SITE_NAME; ?></title>
    <meta name="viewport"
        content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, shrink-to-fit=no" />

    <!-- Disable tap highlight on IE -->
    <meta name="msapplication-tap-highlight" content="no">

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.dataTables.min.css">

    <link href="<?= SITE_URL; ?>/console/main.css" rel="stylesheet">
    <link rel="icon" href="assets/images/icon/favicon.png" type="image/x-icon" />
    <link rel="shortcut icon" href="assets/images/icon/favicon.png" type="image/x-icon" />
</head>

<body>
    <div class="app-container app-theme-white body-tabs-shadow fixed-header fixed-sidebar">
        <?php require_once 'template/header.php'; ?>
        <div class="app-main__outer">
            <div class="app-main__inner">
                <div class="app-page-title">
                    <div class="page-title-wrapper">
                        <div class="page-title-heading">
                            <div class="page-title-icon">
                                <i class="pe-7s-bookmarks icon-gradient bg-mean-fruit"></i>
                            </div>
                            <div>Forum
                                <div class="page-title-subheading">Fermer/Ouvrir ou même Supprimer les threads du forum qui ne respecte pas les CGU.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <?php if (isset($error)) : ?>
                            <div class="mb-3 card text-white card-body bg-danger">
                                <h5 class="text-white card-title">Une erreur est survenue</h5>
                                <?= $error; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (isset($success)) : ?>
                            <div class="mb-3 card text-white card-body bg-success">
                                <h5 class="text-white card-title">Félicitation !</h5>
                                <?= $success; ?>
                            </div>
                        <?php endif; ?>
                        <div class="main-card mb-3 card">
                            <div class="card-body">
                                <table style="width: 100%;" id="forum" class="table table-hover table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Categorie</th>
                                            <th>Titre</th>
                                            <th>Dernière activité</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $sql = "
                                        SELECT f.*, 
                                            (SELECT c.title 
                                                FROM habboworld_forum_categories c 
                                                WHERE c.id = f.category_id) AS category_title 
                                        FROM habboworld_forums f 
                                        ORDER BY f.update_at DESC
                                    ";
                                        $stmt = $pdo->prepare($sql);
                                        $stmt->execute();

                                        $forums = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($forums as $forum) {
                                            $forumId = $forum['id'];
                                            $forumCategoryTitle = $securityManager->sanitize($forum['category_title']);
                                            $forumTitle = $securityManager->sanitize($forum['title']);
                                            $forumUpdate = date('d/m/Y à H:i:s', $forum['update_at']);
                                            $forumStatus = ($forum['is_close'] === 0) ? '<div class="badge badge-success">Ouvert</div>' : '<div class="badge badge-danger">Fermé</div>';
                                            $forumStatusS = ($forum['is_close'] === 0) ? 'Fermer' : 'Ouvrir';

                                            echo '
                                        <tr>
                                            <td>' . $forumId . '</td>
                                            <td>' . $forumCategoryTitle . '</td>
                                            <td>' . $forumTitle . '</td>
                                            <td>' . $forumUpdate . '</td>
                                            <td>' . $forumStatus . '</td>
                                            <td>
                                                <form method="post">
                                                    <input type="hidden" name="forumid" value="' . $forumId . '">
                                                    <button type="submit" name="submit_action_status" class="btn-icon btn btn-info">
                                                        <i class="pe-7s-switch btn-icon-wrapper"> </i>' . $forumStatusS . '
                                                    </button>
                                                    <button type="submit" name="submit_action_delete" class="btn-icon btn btn-warning" style="margin-left:15px">
                                                        <i class="pe-7s-trash btn-icon-wrapper"> </i>Supprimer
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>';
                                        }
                                        ?>

                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>
    <div class="app-drawer-overlay d-none animated fadeIn"></div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script type="text/javascript" src="<?= SITE_URL; ?>/console/assets/scripts/main.js"></script>

    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.4.1/js/dataTables.responsive.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#forum').DataTable({
                responsive: true,
                order: [
                    [3, 'desc']
                ],
                language: {
                    url: '//cdn.datatables.net/plug-ins/2.2.2/i18n/fr-FR.json',
                }
            });
        });
    </script>
</body>

</html>