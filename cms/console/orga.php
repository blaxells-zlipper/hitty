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

$page = "orga";

if (isset($_POST['submit_action_post'])) {
    if (!empty($_POST['orga_id']) && !empty($_POST['title']) && !empty($_POST['image_url']) && !empty($_POST['body'])) {
        $orgaId = $_POST['orga_id'];
        $title = $_POST['title'];
        $imageUrl = $_POST['image_url'];
        $link = $_POST['link'];
        $body = $_POST['body'];

        $sql = "INSERT INTO habboworld_organization_news (organization_id, title, image_url, body, link, created_at) 
                    VALUES (:organization_id, :title, :image_url, :body, :link, :created_at)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'organization_id' => $orgaId,
            'title' => $title,
            'image_url' => $imageUrl,
            'body' => $body,
            'link' => $link,
            'created_at' => time(),
        ]);

        $newId = $database->getLastInsertId();
        $success = "L'article a bien été posté.";
        $userManager->addHistory($userSID, 'Création de l\'article (organisation) (ID: ' . $newId . ') ' . $title . '.');
    } else {
        $error = "Merci de remplir les champs requis.";
    }
}

if (isset($_POST['submit'])) {
    if (!empty($_POST['title']) && !empty($_POST['snippet']) && !empty($_POST['color']) && !empty($_POST['logo'])) {
        $title = $_POST['title'];
        $snippet = $_POST['snippet'];
        $color = $_POST['color'];
        $logo = $_POST['logo'];
        $discord = $_POST['discord'];
        $website = $_POST['website'];

        $sqlOrga = "INSERT INTO habboworld_organizations (
            title, snippet, background_color, logo_url, discord_url, website_url, created_at
        ) VALUES (
            :title, :snippet, :background_color, :logo_url, :discord_url, :website_url, :created_at
        )";

        $stmtOrga = $pdo->prepare($sqlOrga);
        $stmtOrga->execute([
            'title' => $title,
            'snippet' => $snippet,
            'background_color' => $color,
            'logo_url' => $logo,
            'discord_url' => $discord,
            'website_url' => $website,
            'created_at' => time()
        ]);

        $orgaId = $database->getLastInsertId();

        $success = "Votre organisation est maintenant disponible.";
        $userManager->addHistory($userSID, 'Ajoute l\'organisation (ID: ' . $orgaId . ').');
    } else {
        $error = "Merci de remplir les champs requis.";
    }
}

if (isset($_POST['submit_delete_orga'])) {
    if (!empty($_POST['orga_id'])) {
        $orgaId = $_POST['orga_id'];
        $sqlTeams = "DELETE FROM habboworld_organization_teams WHERE organization_id = :id";
        $stmtTeams = $pdo->prepare($sqlTeams);
        $stmtTeams->execute(['id' => $orgaId]);

        $sqlOrga = "DELETE FROM habboworld_organizations WHERE id = :id";
        $stmtOrga = $pdo->prepare($sqlOrga);
        $stmtOrga->execute(['id' => $orgaId]);

        $success = "L'organisation et l'équipe associé a bien été supprimé.";
        $userManager->addHistory($userSID, 'Supprime l\'organisation (ID: ' . $orgaId . ').');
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
                                <i class="pe-7s-network icon-gradient bg-mean-fruit"></i>
                            </div>
                            <div>Gestion des organisations
                                <div class="page-title-subheading">Ajouter et contrôler vos organisations au sein de votre hôtel.</div>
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
                                <h5 class="card-title">Publier un article dans une organisation</h5>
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
                                        <div class="col-md-6">
                                            <div class="position-relative form-group">
                                                <label class="">Entrer le lien de suivi de l'article</label>
                                                <input name="link" placeholder="Entrer le lien de suivi de l'article ici." type="url" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="position-relative form-group">
                                                <label class="">Choisir l'organisation de l'article</label>
                                                <select name="orga_id" class="form-control" required>
                                                    <?php
                                                    $sql = "SELECT * FROM habboworld_organizations ORDER BY id";
                                                    $stmt = $pdo->prepare($sql);
                                                    $stmt->execute();

                                                    $organizations = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                                    foreach ($organizations as $organization) {
                                                        $orgaId = $organization['id'];
                                                        $orgaName = $securityManager->sanitize($organization['title']);
                                                        echo '<option value="' . $orgaId . '">' . $orgaName . '</option>';
                                                    }
                                                    ?>
                                                </select>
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
                            </div>
                        </div>

                        <div class="main-card mb-3 card">
                            <div class="card-body">
                                <h5 class="card-title">Ajouter une nouvelle organisation</h5>
                                <form method="post" class="">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="position-relative form-group">
                                                <label class="">Entrer un titre</label>
                                                <input name="title" placeholder="Entrer le titre de l'organisation ici." type="text" class="form-control" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="position-relative form-group">
                                                <label class="">Entrer une description</label>
                                                <input name="snippet" placeholder="Entrer le titre de l'organisation ici." type="text" class="form-control" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="position-relative form-group">
                                                <label class="">Choisir une couleur</label>
                                                <input name="color" placeholder="Entrer le code couleur de l'organisation ici." type="color" class="form-control" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="position-relative form-group">
                                                <label class="">Entrer une URL (logo)</label>
                                                <input name="logo" placeholder="Entrer l'URL (logo) de l'organisation ici." type="url" class="form-control" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="position-relative form-group">
                                                <label class="">Entrer une URL (vers le serveur Discord)</label>
                                                <input name="discord" placeholder="Entrer une URL (vers le serveur Discord) de l'organisation ici." type="url" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="position-relative form-group">
                                                <label class="">Entrer une URL (vers le site web)</label>
                                                <input name="website" placeholder="Entrer une URL (vers le site web) de l'organisation ici." type="url" class="form-control">
                                            </div>
                                        </div>
                                    </div>
                                    <button type="submit" name="submit" class="mt-1 btn btn-primary">Envoyer</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="main-card mb-3 card">
                            <div class="card-body">
                                <table style="width: 100%;" id="orga" class="table table-hover table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Logo</th>
                                            <th>Titre</th>
                                            <th>Discord</th>
                                            <th>Site Web</th>
                                            <th>Crée le</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $sql = "SELECT * FROM habboworld_organizations ORDER BY created_at DESC";
                                        $stmt = $pdo->prepare($sql);
                                        $stmt->execute();

                                        $orgas = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($orgas as $orga) {
                                            $orgaId = $securityManager->sanitize($orga['id']);
                                            $title = $securityManager->sanitize($orga['title']);
                                            $color = $securityManager->sanitize($orga['background_color']);
                                            $logo = $securityManager->sanitize($orga['logo_url']);
                                            $discord = $securityManager->sanitize($orga['discord_url']);
                                            $website = $securityManager->sanitize($orga['website_url']);
                                            $createdAt = date('d-m-Y à H:i:s', $orga['created_at']);
                                            echo '
                                            <tr>
                                                <td>
                                                    <div class="avatar-icon-wrapper">
                                                        <div class="avatar-icon">
                                                            <img src="' . $logo . '" alt="">
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>' . $title . '</td>
                                                <td>' . $discord . '</td>
                                                <td>' . $website . '</td>
                                                <td>' . $createdAt . '</td>
                                                <td><form method="post"><input type="hidden" name="orga_id" value="' . $orgaId . '"><button type="submit" name="submit_delete_orga" class="btn-icon btn btn-warning" style="background-color:' . $color . '"><i class="pe-7s-trash btn-icon-wrapper"> </i>Supprimer</button></form></td>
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
            $('#orga').DataTable({
                responsive: true,
                order: [
                    [5, 'desc']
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