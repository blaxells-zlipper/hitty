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

$page = "ban";

if (isset($_POST['submit_action_ban'])) {
    if (!empty($_POST['ban_expire']) && !empty($_POST['ban_reason'])) {
        $banExpire = $_POST['ban_expire'];
        $banReason = $_POST['ban_reason'];

        $userId = !empty($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
        $userIp = !empty($_POST['ip']) ? $_POST['ip'] : "";
        $userMachine = !empty($_POST['machine_id']) ? $_POST['machine_id'] : "";

        if ($userId > 0 || !empty($userIp) || !empty($userMachine)) {

            $sql = "INSERT INTO bans (user_id, ip, machine_id, user_staff_id, `timestamp`, ban_expire, ban_reason) 
                    VALUES (:user_id, :ip, :machine_id, :user_staff_id, :timestamp, :ban_expire, :ban_reason)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'user_id' => $userId,
                'ip' => $userIp,
                'machine_id' => $userMachine,
                'user_staff_id' => $userSID,
                'timestamp' => time(),
                'ban_expire' => $banExpire,
                'ban_reason' => $banReason
            ]);

            $banId = $database->getLastInsertId();
            $success = "Le joueur a bien été banni.";
            $userManager->addHistory($userSID, 'Bannissement (ID: ' . $banId . ').');
        } else {
            $error = "Merci de remplir au moins un identifiant (user_id, IP ou machine_id).";
        }
    } else {
        $error = "Merci de remplir les champs requis (raison et expiration).";
    }
}

if (isset($_POST['submit_action_unban'])) {
    if (!empty($_POST['banid'])) {
        $banId = $_POST['banid'];
        $sql = "SELECT * FROM bans WHERE id = :id AND ban_expire >= :ban_expire";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $banId, 'ban_expire' => time()]);
        $ban = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($ban) {
            $sqlBan = "UPDATE bans SET ban_expire = :ban_expire WHERE id = :id";
            $stmtBan = $pdo->prepare($sqlBan);
            $stmtBan->execute(['ban_expire' => time(), 'id' => $banId]);
            $success = "Le joueur a bien été débanni.";
            $userManager->addHistory($userSID, 'Débannissement (ID: ' . $ban['id'] . ').');
        } else {
            $error = "Ce bannissement est introuvable.";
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
                                <i class="pe-7s-delete-user icon-gradient bg-mean-fruit"></i>
                            </div>
                            <div>Bannissement
                                <div class="page-title-subheading">Un joueur ne respecte les CGU malgré les avertissements, passons à la phrase suivante.</div>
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
                                        <div class="col-md-4">
                                            <div class="position-relative form-group">
                                                <label class="">Entrer l'ID d'un joueur <small>(optionnel)</small></label>
                                                <input name="user_id" placeholder="Entrer l'ID d'un joueur ici." type="number" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="position-relative form-group">
                                                <label class="">Entrer l'ID machine d'un joueur <small>(optionnel)</small></label>
                                                <input name="machine_id" placeholder="Entrer l'ID machine d'un joueur ici." type="text" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="position-relative form-group">
                                                <label class="">Entrer une adresse IP <small>(optionnel)</small></label>
                                                <input name="ip" placeholder="Entrer une adresse IP ici." type="text" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="position-relative form-group">
                                                <label class="">Choisir un type</label>
                                                <select class="mb-2 form-control" name="ban_expire" required>
                                                    <option value="<?= strtotime('+1 hour'); ?>" selected>1 heure</option>
                                                    <option value="<?= strtotime('+3 hour'); ?>">3 heures</option>
                                                    <option value="<?= strtotime('+ 1 day'); ?>">24 heures</option>
                                                    <option value="<?= strtotime('+1 week'); ?>">1 semaine</option>
                                                    <option value="<?= strtotime('+1 month'); ?>">1 mois</option>
                                                    <option value="<?= strtotime('+1 year'); ?>">1 an</option>
                                                    <option value="<?= strtotime('+999 years'); ?>">Indéterminé</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-8">
                                            <div class="position-relative form-group">
                                                <label class="">Entrer une raison</label>
                                                <input name="ban_reason" placeholder="Entrer une raison ici." type="text" class="form-control" required>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="submit" name="submit_action_ban" class="mt-1 btn btn-primary">Envoyer</button>
                                </form>
                            </div>
                        </div>

                        <div class="main-card mb-3 card">
                            <div class="card-body">
                                <table style="width: 100%;" id="ban" class="table table-hover table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th>BanId</th>
                                            <th>UserId</th>
                                            <th>IP</th>
                                            <th>Machine</th>
                                            <th>Raison</th>
                                            <th>Banni par</th>
                                            <th>Banni le</th>
                                            <th>Durée</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $sql = "SELECT * FROM bans WHERE ban_expire >= :ban_expire ORDER BY id DESC";
                                        $stmt = $pdo->prepare($sql);
                                        $stmt->execute(['ban_expire' => time()]);

                                        $bans = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($bans as $ban) {
                                            $banId = $securityManager->sanitize($ban['id']);
                                            $userId = $securityManager->sanitize($ban['user_id']);
                                            $userIp = $securityManager->sanitize($ban['ip']);
                                            $userMachine = $securityManager->sanitize($ban['machine_id']);
                                            $banReason = $securityManager->sanitize($ban['ban_reason']);
                                            $banBy = $userManager->getUserColumn($ban['user_id'], 'username');
                                            $banAdded = date('d-m-Y', $ban['timestamp']);
                                            $banExpire = date('d-m-Y à H:i:s', $ban['ban_expire']);
                                            echo '
                                            <tr>
                                                <td>' . $banId . '</td>
                                                <td>' . $userId . '</td>
                                                <td>' . $userIp . '</td>
                                                <td>' . $userMachine . '</td>
                                                <td>' . $banReason . '</td>
                                                <td>' . $banBy . '</td>
                                                <td>' . $banAdded . '</td>
                                                <td>' . $banExpire . '</td>
                                                <td><form method="post"><input type="hidden" name="banid" value="' . $banId . '"><button type="submit" name="submit_action_unban" class="btn-icon btn btn-warning"><i class="pe-7s-trash btn-icon-wrapper"> </i>Supprimer</button></form></td>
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
            $('#ban').DataTable({
                responsive: true,
                order: [
                    [7, 'desc']
                ],
                language: {
                    url: '//cdn.datatables.net/plug-ins/2.2.2/i18n/fr-FR.json',
                }
            });
        });
    </script>
</body>

</html>