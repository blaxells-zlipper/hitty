<?php
require_once dirname(__DIR__, 1) . '/website/global/global.php';
$userManager->checkUserAccess();

if (!$userManager->checkSessionPlayerId()) {
    header('Location: /console/login');
    exit;
}

if ($userManager->getUserColumn($userSID, 'rank') <= 4) {
    header('Location: /console/login');
    exit;
}

$page = "news";
$newEdit = false;

if (isset($_POST['submit_action_post'])) {
    if (!empty($_POST['title']) && !empty($_POST['image_url']) && !empty($_POST['body'])) {
        $title = $_POST['title'];
        $imageUrl = $_POST['image_url'];
        $body = $_POST['body'];

        $sql = "INSERT INTO habboworld_news (user_id, title, image_url, body, created_at) 
                    VALUES (:user_id, :title, :image_url, :body, :created_at)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'user_id' => $userSID,
            'title' => $title,
            'image_url' => $imageUrl,
            'body' => $body,
            'created_at' => time(),
        ]);

        $newId = $database->getLastInsertId();
        $success = "L'article a bien été posté.";
        $userManager->addHistory($userSID, 'Création de l\'article (ID: ' . $newId . ') ' . $title . '.');
    } else {
        $error = "Merci de remplir les champs requis.";
    }
}

if (isset($_POST['submit_action_delete'])) {
    if (!empty($_POST['newsid'])) {
        $newId = $_POST['newsid'];
        $sql = "SELECT * FROM habboworld_news WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $newId]);
        $new = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($new) {
            $success = "L'article a bien été supprimé.";
            $userManager->addHistory($userSID, 'Suppression de l\'article (ID: ' . $new['id'] . ') ' . $new['title'] . '.');
            $sqlNews = "DELETE FROM habboworld_news WHERE id = :id";
            $stmtNews = $pdo->prepare($sqlNews);
            $stmtNews->execute(['id' => $newId]);
        } else {
            $error = "Cet article est introuvable.";
        }
    } else {
        $error = "Une erreur est survenue.";
    }
}

if (isset($_POST['submit_action_edit'])) {
    if (!empty($_POST['newsid'])) {
        $newId = $_POST['newsid'];
        $sql = "SELECT * FROM habboworld_news WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $newId]);
        $new = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($new) {
            $userManager->addHistory($userSID, 'Accès aux détails de l\'article (ID: ' . $new['id'] . ') ' . $new['title'] . '.');
            header('Location: ./news/' . $new['id']);
            exit;
        } else {
            $error = "Cet article est introuvable.";
        }
    } else {
        $error = "Une erreur est survenue.";
    }
}

if (isset($_GET['newsId']) && !empty($_GET['newsId'])) {
    $newId = $_GET['newsId'];
    $sql = "SELECT * FROM habboworld_news WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $newId]);
    $new = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($new) {
        $newEdit = true;
        if (isset($_POST['submit_action_post_edit'])) {
            if (!empty($_POST['title']) && !empty($_POST['image_url']) && !empty($_POST['body'])) {
                $title = $_POST['title'];
                $imageUrl = $_POST['image_url'];
                $body = $_POST['body'];

                $sql = "UPDATE habboworld_news SET title = :title, image_url = :image_url, body = :body WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'title' => $title,
                    'image_url' => $imageUrl,
                    'body' => $body,
                    'id' => $new['id'],
                ]);

                $success = "L'article a bien été modifié.";
                $userManager->addHistory($userSID, 'Modification de l\'article (ID: ' . $new['id'] . ') ' . $title . '.');
            } else {
                $error = "Merci de remplir les champs requis.";
            }
        }
    } else {
        $error = "Cet article est introuvable.";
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
                                <i class="pe-7s-news-paper icon-gradient bg-mean-fruit"></i>
                            </div>
                            <div>Publier un article
                                <div class="page-title-subheading">Une annonce, un évènement ou bien des concours, animez votre hôtel en publiant des articles.</div>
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
                                <?php if (!$newEdit) : ?>
                                    <h5 class="card-title">Publier un article</h5>
                                    <form method="post" class="">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="position-relative form-group">
                                                    <label class="">Entrer le titre de l'article</label>
                                                    <input name="title" placeholder="Entrer le titre de l'article ici." type="text" class="form-control" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="position-relative form-group">
                                                    <label class="">Entrer l'image d'arrière plan de l'article</label>
                                                    <input name="image_url" placeholder="Entrer l'image d'arrière plan de l'article ici." type="url" class="form-control" required>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="position-relative form-group">
                                                    <label class="">Entrer le contenu de l'article</label>
                                                    <textarea name="body" id="editor" class="form-control" required>Entrer le contenu de l'article ici.</textarea>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="submit" name="submit_action_post" class="mt-1 btn btn-primary">Envoyer</button>
                                    </form>
                                <?php else : ?>
                                    <h5 class="card-title">Modifier un article</h5>
                                    <form method="post" class="">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="position-relative form-group">
                                                    <label class="">Entrer le titre de l'article</label>
                                                    <input name="title" placeholder="Entrer le titre de l'article ici." value="<?= $new['title']; ?>" type="text" class="form-control" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="position-relative form-group">
                                                    <label class="">Entrer l'image d'arrière plan de l'article</label>
                                                    <input name="image_url" placeholder="Entrer l'image d'arrière plan de l'article ici." value="<?= $new['image_url']; ?>" type="url" class="form-control" required>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="position-relative form-group">
                                                    <label class="">Entrer le contenu de l'article</label>
                                                    <textarea name="body" id="editor" class="form-control" required><?= $new['body']; ?></textarea>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="submit" name="submit_action_post_edit" class="mt-1 btn btn-primary">Envoyer</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="main-card mb-3 card">
                            <div class="card-body">
                                <table style="width: 100%;" id="news" class="table table-hover table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Titre</th>
                                            <th>Publié par</th>
                                            <th>Publié le</th>
                                            <th>Action</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $sql = "SELECT * FROM habboworld_news ORDER BY id DESC";
                                        $stmt = $pdo->prepare($sql);
                                        $stmt->execute();

                                        $news = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($news as $new) {
                                            $newId = $securityManager->sanitize($new['id']);
                                            $newTitle = $securityManager->sanitize($new['title']);
                                            $userId = $userManager->getUserColumn($new['user_id'], 'username');
                                            $newAdded = date('d-m-Y à H:i:s', $new['created_at']);
                                            echo '
                                            <tr>
                                                <td>' . $newId . '</td>
                                                <td>' . $newTitle . '</td>
                                                <td>' . $userId . '</td>
                                                <td>' . $newAdded . '</td>
                                                <td><form method="post"><input type="hidden" name="newsid" value="' . $newId . '"><button type="submit" name="submit_action_edit" class="btn-icon btn btn-primary"><i class="pe-7s-pen btn-icon-wrapper"> </i>Modifier</button></form></td>
                                                <td><form method="post"><input type="hidden" name="newsid" value="' . $newId . '"><button type="submit" name="submit_action_delete" class="btn-icon btn btn-warning"><i class="pe-7s-trash btn-icon-wrapper"> </i>Supprimer</button></form></td>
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
            $('#news').DataTable({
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
    
    <link rel="stylesheet" href="/assets/comp/editor/hitty-editor.css">
    <script src="/assets/comp/editor/hitty-editor.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            HittyEditor.init({ selector: "textarea" });
        });
    </script>

</body>

</html>