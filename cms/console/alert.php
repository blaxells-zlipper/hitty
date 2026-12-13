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

$page = "alert";

if (isset($_POST['submit'])) {
    if (!empty($_POST['type']) && !empty($_POST['message'])) {
        $type = $_POST['type'];
        $body = $_POST['message'];

        $sqlAlert = "INSERT INTO habboworld_informations (user_id, type, body, created_at, expire_at) VALUES (:user_id, :type, :body, :created_at, :expire_at)";

        $stmtAlert = $pdo->prepare($sqlAlert);
        $stmtAlert->execute([
            'user_id' => $userSID,
            'type' => $type,
            'body' => $body,
            'created_at' => time(),
            'expire_at' => strtotime('+1 week')
        ]);

        $alertId = $database->getLastInsertId();

        $success = "Votre alerte est maintenant disponible à tous les joueurs.";
        $userManager->addHistory($userSID, 'Ajoute une nouvelle alerte (ID: ' . $alertId . ').');
    } else {
        $error = "Merci de remplir les champs requis.";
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
                            <div>Gestion des alertes
                                <div class="page-title-subheading">Une information importante à transmettre à vos joueurs ? Faites-le ici directement.</div>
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
                                <h5 class="card-title">Ajouter une nouvelle alerte</h5>
                                <form method="post" class="">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="position-relative form-group">
                                                <label class="">Entrer un message</label>
                                                <textarea name="message" class="form-control" required>Entrer le message de l'alerte ici.</textarea>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="position-relative form-group">
                                                <label class="">Choisir un type</label>
                                                <select class="mb-2 form-control" name="type" required>
                                                    <option value="Normal" selected>Normal</option>
                                                    <option value="Important">Important</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="submit" name="submit" class="mt-1 btn btn-primary">Envoyer</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>
    <div class="app-drawer-overlay d-none animated fadeIn"></div>
    <script type="text/javascript" src="<?= SITE_URL; ?>/console/assets/scripts/main.js"></script>
</body>

</html>