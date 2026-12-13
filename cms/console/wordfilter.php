<?php
require_once dirname(__DIR__, 1) . '/website/global/global.php';
$userManager->checkUserAccess();

if (!$userManager->checkSessionPlayerId()) {
    header('Location: /console/login');
    exit;
}

if ($userManager->getUserColumn($userSID, 'rank') <= 3) {
    header('Location: /console/login');
    exit;
}

$page = "wordfilter";

if (isset($_POST['submit'])) {
    if (!empty($_POST['key']) && !empty($_POST['replacement']) && $_POST['hide'] != "" && $_POST['report'] != "" && $_POST['mute'] != "") {
        $key = $_POST['key'];
        $replacement = $_POST['replacement'];
        $hide = $_POST['hide'];
        $report = $_POST['report'];
        $mute = $_POST['mute'];

        $sqlCheck = "SELECT COUNT(*) FROM wordfilter WHERE `key` = :key";
        $stmtCheck = $pdo->prepare($sqlCheck);
        $stmtCheck->execute(['key' => $key]);
        $result = $stmtCheck->fetchColumn();

        if ($result == 0) {
            $sqlWF = "INSERT INTO wordfilter (`key`, replacement, hide, report, mute) VALUES (:key, :replacement, :hide, :report, :mute)";

            $stmtWF = $pdo->prepare($sqlWF);
            $stmtWF->execute([
                'key' => $key,
                'replacement' => $replacement,
                'hide' => $hide,
                'report' => $report,
                'mute' => $mute
            ]);

            $success = "Votre mot a bien été ajouté à la liste des mots interdit.";
            $userManager->addHistory($userSID, 'Ajoute le mot (' . $key . ') à la liste de mots interdit.');
        } else {
            $error = "Ce mot est déjà filtré.";
        }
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
                                <i class="pe-7s-shield icon-gradient bg-mean-fruit"></i>
                            </div>
                            <div>Filtrer un mot
                                <div class="page-title-subheading">Contrôler la sécurité écrite par vos joueurs en filtrant certains mots.</div>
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
                                        <div class="col-md-3">
                                            <div class="position-relative form-group">
                                                <label class="">Entrer le mot à filtrer</label>
                                                <input type="text" name="key" placeholder="Entrer le mot à filtrer ici." class="form-control" required>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="position-relative form-group">
                                                <label class="">Entrer le mot à remplacer</label>
                                                <input type="text" name="replacement" placeholder="Entrer le mot à remplacer ici." class="form-control" required>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="position-relative form-group">
                                                <label class="">Masquer la phrase entière</label>
                                                <select class="mb-2 form-control" name="hide" required>
                                                    <option value="0" selected>Non</option>
                                                    <option value="1">Oui</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="position-relative form-group">
                                                <label class="">Signalement</label>
                                                <select class="mb-2 form-control" name="report" required>
                                                    <option value="0" selected>Non</option>
                                                    <option value="1">Oui</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="position-relative form-group">
                                                <label class="">Durée de mise sous silence</label>
                                                <select class="mb-2 form-control" name="mute" required>
                                                    <option value="0" selected>Pas de mise sous silence</option>
                                                    <option value="<?= strtotime('+10 minutes') - time(); ?>">10 minutes</option>
                                                    <option value="<?= strtotime('+1 hour') - time(); ?>">1 heure</option>
                                                    <option value="<?= strtotime('+3 hours') - time(); ?>">3 heures</option>
                                                    <option value="<?= strtotime('+1 day') - time(); ?>">24 heures</option>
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