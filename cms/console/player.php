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

$page = "player";
$userEdit = false;

if (isset($_POST['submit'])) {
    if (!empty($_POST['username'])) {
        $username = $_POST['username'];
        $sql = "SELECT id, username FROM users WHERE username = :username";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            $userManager->addHistory($userSID, 'Accès aux informations du joueur (ID: ' . $user['id'] . ') ' . $user['username'] . '.');
            header('Location: ./player/' . $user['id']);
            exit;
        } else {
            $error = "Ce compte est introuvable ou vous appartient.";
        }
    } else {
        $error = "Merci de bien vouloir entrer un pseudo.";
    }
}

if (isset($_GET['userId']) && !empty($_GET['userId'])) {
    $userId = $_GET['userId'];
} elseif (isset($_GET['username']) && !empty($_GET['username'])) {
    $username = $_GET['username'];
    $sqlUsername = "SELECT id FROM users WHERE username = :username";
    $stmtUsername = $pdo->prepare($sqlUsername);
    $stmtUsername->execute(['username' => $username]);
    $userUsername = $stmtUsername->fetch(PDO::FETCH_COLUMN);

    if ($userUsername) {
        $userId = $userUsername;
    }
}

if (isset($userId)) {

    $sql = "
    SELECT 
        *,
        (
            SELECT COUNT(*) > 0 
            FROM users u2 
            WHERE 
                (u2.ip_current = u1.ip_current OR u2.ip_register = u1.ip_register)
                AND u2.id != u1.id
        ) AS has_multicompte,
        (
            SELECT COUNT(*) > 0 
            FROM bans b 
            WHERE 
                b.user_id = u1.id 
                OR b.ip = u1.ip_current 
                OR b.ip = u1.ip_register 
                OR b.machine_id = u1.machine_id
        ) AS is_banned,
        (
            SELECT COUNT(*) 
            FROM sanctions s 
            WHERE s.habbo_id = u1.id
        ) AS sanctions_count,
        (
            SELECT user_badge_code 
            FROM habboworld_team_users htu
            WHERE htu.user_id = u1.id
            LIMIT 1
        ) AS user_badge_code,
        (
            SELECT user_leader 
            FROM habboworld_team_users htu
            WHERE htu.user_id = u1.id
            LIMIT 1
        ) AS user_leader
    FROM users u1 
    WHERE u1.id = :id
";


    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $hasMulticompte = $user['has_multicompte'];
        $isBanned = $user['is_banned'];
        $sanctionsCount = $user['sanctions_count'];
        $userEdit = true;
        if (isset($_POST['userid']) && !empty($_POST['userid'])) {
            $userId = $_POST['userid'];
            if (isset($_POST['submit_account'])) {
                if (!empty($_POST['username']) && !empty($_POST['email']) && !empty($_POST['rank'])) {
                    $username = $_POST['username'];
                    $mail = $_POST['email'];
                    $rank = $_POST['rank'];
                    $motto = $_POST['motto'];
                    $password = $_POST['password'] ?? null;

                    $stmtUserId = $pdo->prepare("SELECT * FROM users WHERE id = :id");
                    $stmtUserId->execute(['id' => $userId]);
                    $userExist = $stmtUserId->fetch(PDO::FETCH_ASSOC);

                    if ($userExist) {
                        if ($userManager->getUserColumn($userSID, 'rank') >= $userExist['rank']) {
                            if ($username !== $userExist['username']) {
                                if (!ctype_alnum($username)) {
                                    $error = "Le pseudo doit être alphanumérique.";
                                } elseif (strlen($username) < 3 || strlen($username) > 15) {
                                    $error = "Le pseudo doit contenir entre 3 et 15 caractères.";
                                } else {
                                    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username AND id != :id");
                                    $stmt->execute(['username' => $username, 'id' => $userId]);
                                    if ($stmt->fetch()) {
                                        $error = "Ce pseudo est déjà utilisé.";
                                    }
                                }
                            }

                            if ($rank !== $userExist['rank']) {
                                if ($rank > $userManager->getUserColumn($userSID, 'rank')) {
                                    $error = "Une erreur est survenue.";
                                } elseif ($_POST['leader'] == "" && empty($_POST['user_badge_code'])) {
                                    $error = "Merci de renseigner le champ (leader) et/ou (badge staff).";
                                }
                            }

                            if (!isset($error) && $mail !== $userExist['mail']) {
                                if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
                                    $error = "L'adresse e-mail est invalide.";
                                } else {
                                    $stmt = $pdo->prepare("SELECT id FROM users WHERE mail = :mail AND id != :id");
                                    $stmt->execute(['mail' => $mail, 'id' => $userId]);
                                    if ($stmt->fetch()) {
                                        $error = "L'adresse e-mail est déjà associée à un autre compte.";
                                    }
                                }
                            }

                            if (!isset($error)) {
                                $stmtRank = $pdo->prepare("SELECT * FROM permissions WHERE id = :id AND id <= :id2");
                                $stmtRank->execute([
                                    'id' => $rank,
                                    'id2' => $userManager->getUserColumn($userSID, 'rank')
                                ]);
                                if (!$stmtRank->fetch()) {
                                    $error = "Le rang est invalide.";
                                }
                            }

                            if (!isset($error)) {
                                $updateFields = [
                                    'username' => $username,
                                    'mail' => $mail,
                                    'rank' => $rank,
                                    'motto' => $motto,
                                    'id' => $userId
                                ];

                                $sql = "UPDATE users SET username = :username, mail = :mail, `rank` = :rank, motto = :motto";

                                if (!empty($password)) {
                                    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                                    $sql .= ", password = :password";
                                    $updateFields['password'] = $hashedPassword;
                                }

                                $sql .= " WHERE id = :id";

                                $stmtUpdate = $pdo->prepare($sql);
                                $stmtUpdate->execute($updateFields);

                                if ($rank >= 4 && $rank !== $userExist['rank']) {
                                    $leader = $_POST['leader'];
                                    $badge = $_POST['badge'];
                                    $sqlRank = "DELETE FROM habboworld_team_users WHERE user_id = :user_id";
                                    $stmtRank = $pdo->prepare($sqlRank);
                                    $stmtRank->execute(['user_id' => $userId]);

                                    $sqlTU = "INSERT INTO habboworld_team_users (team_id, user_id, user_leader, user_badge_code) VALUES (:team_id, :user_id, :user_leader, :user_badge_code)";
                                    $stmtTU = $pdo->prepare($sqlTU);
                                    $stmtTU->execute(['team_id' => $rank, 'user_id' => $userId, 'user_leader' => $leader, 'user_badge_code' => $badge]);
                                }
                                $success = "Les informations ont bien été modifiées.";
                                $userManager->addHistory($userSID, 'Modifie les informations du joueur (ID: ' . $userId . ') ' . $user['username'] . '.');
                            }
                        } else {
                            $error = "Vous ne pouvez pas modifier un utilisateur avec un rang supérieur ou égal au vôtre.";
                        }
                    } else {
                        $error = "Utilisateur introuvable.";
                    }
                } else {
                    $error = "Merci de remplir tous les champs.";
                }
            }

            if (isset($_POST['submit_account_settings'])) {
                if ($_POST['respects'] != "" && $_POST['pets'] != "" && $_POST['winwins'] != "") {
                    $respects = $_POST['respects'];
                    $pets = $_POST['pets'];
                    $winwins = $_POST['winwins'];
                    $sqlSettings = "UPDATE users_settings SET daily_respect_points = :respects, daily_pet_respect_points = :pets, achievement_score = :winwins WHERE user_id = :user_id";
                    $stmtSettings = $pdo->prepare($sqlSettings);
                    $stmtSettings->execute(['respects' => $respects, 'pets' => $pets, 'winwins' => $winwins, 'user_id' => $userId]);
                    $success = "Les informations ont bien été modifiées.";
                    $userManager->addHistory($userSID, 'Modifie les données spéciales du joueur (ID: ' . $userId . ') ' . $user['username'] . '.');
                }
            }

            if (isset($_POST['submit_reset'])) {
                $currencies = [
                    0 => 0,
                    5 => 0,
                    12 => 0,
                    101 => 0,
                    104 => 0,
                ];

                $sqlCurrency = "UPDATE users_currency SET amount = :amount WHERE user_id = :user_id AND type = :type";
                $stmtCurrency = $pdo->prepare($sqlCurrency);

                foreach ($currencies as $type => $amount) {
                    $stmtCurrency->execute([
                        'user_id' => $userId,
                        'type' => $type,
                        'amount' => $amount
                    ]);
                }

                $sqlUsers = "UPDATE users SET credits = :credits, `rank` = :rank WHERE id = :id";
                $stmtUsers = $pdo->prepare($sqlUsers);
                $stmtUsers->execute(['credits' => 0, 'rank' => 1, 'id' => $userId]);

                $sqlRooms = "DELETE FROM rooms WHERE owner_id = :owner_id";
                $stmtRooms = $pdo->prepare($sqlRooms);
                $stmtRooms->execute(['owner_id' => $userId]);

                $sqlAll = [
                    "DELETE FROM items WHERE user_id = :user_id",
                    "DELETE FROM habboworld_marketplace WHERE user_id = :user_id",
                    "DELETE FROM habboworld_forums WHERE user_id = :user_id",
                    "DELETE FROM habboworld_auctions WHERE user_id = :user_id",
                    "DELETE FROM habboworld_prestiges WHERE user_id = :user_id",
                    "DELETE FROM users_badges WHERE user_id = :user_id",
                    "UPDATE users_currency SET amount = 0 WHERE user_id = :user_id",
                    "DELETE FROM users_pets WHERE user_id = :user_id",
                    "DELETE FROM users_settings WHERE user_id = :user_id",
                    "DELETE FROM users_recipes WHERE user_id = :user_id",
                    "DELETE FROM users_achievements WHERE user_id = :user_id",
                    "DELETE FROM users_effects WHERE user_id = :user_id",
                    "DELETE FROM users_clothing WHERE user_id = :user_id",
                    "DELETE FROM users_subscriptions WHERE user_id = :user_id",
                    "DELETE FROM users_wardrobe WHERE user_id = :user_id",
                ];

                foreach ($sqlAll as $sql) {
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(['user_id' => $userId]);
                }

                $success = "Le compte a bien été remis à zéro.";
                $userManager->addHistory($userSID, 'Remet les données à zéro du joueur (ID: ' . $userId . ') ' . $user['username'] . '.');
            }

            if (isset($_POST['submit_account_currency'])) {
                if ($_POST['duckets'] != "" && $_POST['diamonds'] != "" && $_POST['citycashs'] != "" && $_POST['gamepoints'] != "" && $_POST['nftpoints'] != "") {
                    $duckets = $_POST['duckets'];
                    $diamonds = $_POST['diamonds'];
                    $citycashs = $_POST['citycashs'];
                    $gamepoints = $_POST['gamepoints'];
                    $nftpoints = $_POST['nftpoints'];
                    $currencies = [
                        0 => $_POST['duckets'],
                        5 => $_POST['diamonds'],
                        12 => $_POST['citycashs'],
                        101 => $_POST['gamepoints'],
                        104 => $_POST['nftpoints'],
                    ];

                    $sqlCurrency = "UPDATE users_currency SET amount = :amount WHERE user_id = :user_id AND type = :type";
                    $stmtCurrency = $pdo->prepare($sqlCurrency);

                    foreach ($currencies as $type => $amount) {
                        $stmtCurrency->execute([
                            'user_id' => $userId,
                            'type' => $type,
                            'amount' => $amount
                        ]);
                    }

                    $success = "Les informations ont bien été modifiées.";
                    $userManager->addHistory($userSID, 'Modifie les différentes monnaies du joueur (ID: ' . $userId . ') ' . $user['username'] . '.');
                }
            }

            if (isset($_POST['submit_ban_speed'])) {
                $sqlBan = "INSERT INTO bans (user_id, ip, machine_id, user_staff_id, ban_reason, ban_expire, timestamp, type) VALUES (:user_id, :ip, :machine_id, :user_staff_id, :ban_reason, :ban_expire, :timestamp, :type)";
                $stmtBan = $pdo->prepare($sqlBan);
                $stmtBan->execute([
                    'user_id' => $userId,
                    'ip' => $user['ip_current'],
                    'machine_id' => $user['machine_id'],
                    'user_staff_id' => $userSID,
                    'ban_reason' => "Pas de motif précis.",
                    'ban_expire' => strtotime('+1 hour'),
                    'timestamp' => time(),
                    'type' => "super"
                ]);
                $success = "Le joueur a bien été banni pour une durée d'une heure.";
                $userManager->addHistory($userSID, 'Bannissement (rapide) du joueur (ID: ' . $userId . ') ' . $user['username'] . ' pour une durée d\'une heure.');
            }
        }
    } else {
        $error = "Ce compte est introuvable.";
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
                                <i class="pe-7s-users icon-gradient bg-mean-fruit"></i>
                            </div>
                            <div>Accéder aux informations d'un joueur
                                <div class="page-title-subheading">Permet d'accéder aux données d'un joueur spécifique et d'y faire certaines actions.</div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php if (!$userEdit) : ?>
                    <div class="col-md-6">
                        <?php if (isset($error)) : ?>
                            <div class="mb-3 card text-white card-body bg-danger">
                                <h5 class="text-white card-title">Une erreur est survenue</h5>
                                <?= $error; ?>
                            </div>
                        <?php endif; ?>
                        <div class="main-card mb-3 card">
                            <div class="card-body">
                                <h5 class="card-title">Accéder aux informations d'un joueur</h5>
                                <form method="post" class="">
                                    <div class="position-relative form-group">
                                        <label class="">Entrer un pseudo</label>
                                        <input name="username" placeholder="Entrer le pseudo du joueur ici." type="text" class="form-control">
                                    </div>
                                    <button type="submit" name="submit" class="mt-1 btn btn-primary">Envoyer</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php else : ?>
                    <ul class="body-tabs body-tabs-layout tabs-animated body-tabs-animated nav">
                        <li class="nav-item">
                            <a role="tab" class="nav-link active" id="tab-0" data-toggle="tab" href="#tab-content-0">
                                <span>Paramètres du compte</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a role="tab" class="nav-link" id="tab-1" data-toggle="tab" href="#tab-content-1">
                                <span>Monnaies</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a role="tab" class="nav-link" id="tab-2" data-toggle="tab" href="#tab-content-2">
                                <span>Double compte</span>
                            </a>
                        </li>
                    </ul>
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
                    <div class="tab-content">
                        <div class="tab-pane tabs-animation fade show active" id="tab-content-0" role="tabpanel">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="main-card mb-3 card">
                                        <div class="card-body">
                                            <div class="avatar-icon-wrapper">
                                                <div class="badge badge-<?php if ($user['online'] > 0) : ?>success<?php else : ?>danger<?php endif; ?> badge-dot badge-dot-lg"></div>
                                                <div class="avatar-icon">
                                                    <img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=<?= $securityManager->sanitize($user['look']); ?>&direction=2&head_direction=2&headonly=1" style="height: auto; object-fit: contain;" alt="">
                                                </div>
                                            </div>
                                            <h5 class="card-title">Informations du compte (ID: <?= $user['id']; ?>) <?= $securityManager->sanitize($user['username']); ?></h5>
                                            <form method="post" class="">
                                                <div class="position-relative form-group">
                                                    <div class="mb-2 mr-2 badge badge-info">Compte crée le <?= date('d-m-Y à H:i:s', $user['account_created']); ?></div>
                                                    <div class="mb-2 mr-2 badge badge-success">Dernière connexion le <?= date('d-m-Y à H:i:s', $user['last_online']); ?></div>
                                                    <?php if (!$hasMulticompte) : ?>
                                                        <div class="mb-2 mr-2 badge badge-success">Ne possède pas de multi-compte</div>
                                                    <?php else : ?>
                                                        <div class="mb-2 mr-2 badge badge-danger">Possède des multi-comptes</div>
                                                    <?php endif; ?>
                                                    <?php if (!$isBanned) : ?>
                                                        <div class="mb-2 mr-2 badge badge-success">n'est actuellement pas banni</div>
                                                    <?php else : ?>
                                                        <div class="mb-2 mr-2 badge badge-danger">est actuellement banni</div>
                                                    <?php endif; ?>
                                                    <div class="mb-2 mr-2 badge badge-primary"><?= $sanctionsCount; ?> sanction(s)</div>
                                                </div>
                                                <div class="position-relative form-group">
                                                    <label class="">Pseudo</label>
                                                    <input name="username" value="<?= $securityManager->sanitize($user['username']); ?>" placeholder="Entrer un pseudo.." type="text" class="form-control" required>
                                                </div>
                                                <div class="position-relative form-group">
                                                    <label class="">Email</label>
                                                    <input name="email" value="<?= $securityManager->sanitize($user['mail']); ?>" placeholder="Entrer une adresse e-mail.." type="email" class="form-control" required>
                                                </div>
                                                <div class="position-relative form-group">
                                                    <label class="">Password</label>
                                                    <input name="password" placeholder="Entrer un nouveau mot de passe.." type="password" class="form-control">
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-4">
                                                        <div class="position-relative form-group">
                                                            <label class="">Rank</label>
                                                            <select name="rank" class="form-control" required>
                                                                <?php
                                                                $rank = $userManager->getUserColumn($userId, 'rank');

                                                                $sql = "SELECT * FROM permissions WHERE id <= :id ORDER BY id";
                                                                $stmt = $pdo->prepare($sql);
                                                                $stmt->execute(['id' => $rank]);

                                                                $permissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                                                foreach ($permissions as $permission) {
                                                                    $rankId = $permission['id'];
                                                                    $rankName = $securityManager->sanitize($permission['rank_name']);
                                                                    $selected = ($rankId == $rank) ? ' selected' : '';
                                                                    echo '<option value="' . $rankId . '"' . $selected . '>' . $rankName . '</option>';
                                                                }
                                                                ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <div class="position-relative form-group">
                                                            <label class="">Leader</label>
                                                            <select name="leader" class="form-control" required>
                                                                <option value="1" <?php if ($user['user_leader'] === 1) : ?>selected<?php endif; ?>>Oui</option>
                                                                <option value="0" <?php if ($user['user_leader'] === 0) : ?>selected<?php endif; ?>>Non</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <div class="position-relative form-group">
                                                            <label class="">Badge Staff</label>
                                                            <input name="badge" value="<?= $user['user_badge_code']; ?>" placeholder="Entrer un badge staff.." type="text" class="form-control">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="position-relative form-group">
                                                    <label class="">Humeur</label>
                                                    <input name="motto" value="<?= $securityManager->sanitize($user['motto']); ?>" placeholder="Entrer n'importe quoi.." type="text" class="form-control">
                                                </div>
                                                <div class="position-relative form-group">
                                                    <div class="custom-checkbox custom-control">
                                                        <input type="checkbox" name="mail_verified" <?php if ($user['mail_verified'] != 0) : ?>disabled<?php endif; ?> class="custom-control-input">
                                                        <label class="custom-control-label">Adresse e-mail <?php if ($user['mail_verified'] == 0) : ?>non <?php else : ?>déjà <?php endif; ?>vérifiée</label>
                                                    </div>
                                                </div>
                                                <div class="position-relative form-group">
                                                    <label class="">Adresse IP (actuelle)</label>
                                                    <input disabled value="<?= $securityManager->sanitize($user['ip_current']); ?>" class="form-control">
                                                </div>
                                                <div class="position-relative form-group">
                                                    <label class="">Adresse IP (inscription)</label>
                                                    <input disabled value="<?= $securityManager->sanitize($user['ip_register']); ?>" class="form-control">
                                                </div>
                                                <input type="hidden" name="userid" value="<?= $user['id']; ?>">
                                                <button type="submit" name="submit_account" class="mt-1 btn btn-primary">Envoyer</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="main-card mb-3 card">
                                        <div class="card-body">
                                            <h5 class="card-title">Sanction rapide</h5>
                                            <form method="post" class="">
                                                <input type="hidden" name="userid" value="<?= $user['id']; ?>">
                                                <button type="submit" name="submit_ban_speed" class="mt-1 btn btn-danger">Bannir le compte pour 1 heure</button>
                                                <button type="submit" name="submit_reset" class="mt-1 btn btn-danger">Remettre le compte à zéro</button>
                                                <button type="submit" name="submit_disabled" class="mt-1 btn btn-danger">Désactiver le compte</button>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="main-card mb-3 card">
                                        <div class="card-body">
                                            <h5 class="card-title">Données spéciales en jeu</h5>
                                            <form method="post" class="">
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text">👍</span>
                                                    </div>
                                                    <input type="number" name="respects" value="<?= $userManager->getUserSettingColumn($user['id'], 'daily_respect_points'); ?>" placeholder="Entrer la quantité de respects.." class="form-control" required>
                                                </div>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text">🐈</span>
                                                    </div>
                                                    <input type="number" name="pets" value="<?= $userManager->getUserSettingColumn($user['id'], 'daily_pet_respect_points'); ?>" placeholder="Entrer la quantité de respects animaux.." class="form-control" required>
                                                </div>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text">🎫</span>
                                                    </div>
                                                    <input type="number" name="winwins" value="<?= $userManager->getUserSettingColumn($user['id'], 'achievement_score'); ?>" placeholder="Entrer la quantité de winwin.." class="form-control" required>
                                                </div>
                                                <input type="hidden" name="userid" value="<?= $user['id']; ?>">
                                                <button type="submit" name="submit_account_settings" class="mt-3 btn btn-primary">Envoyer</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane tabs-animation fade" id="tab-content-1" role="tabpanel">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="main-card mb-3 card">
                                        <div class="card-body">
                                            <h5 class="card-title">Monnaies</h5>
                                            <form method="post" class="">
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text">💷</span>
                                                    </div>
                                                    <input type="number" name="duckets" value="<?= $userManager->getUserCurrency($user['id'], '0'); ?>" placeholder="Entrer la quantité de duckets.." class="form-control" required>
                                                </div>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text">💎</span>
                                                    </div>
                                                    <input type="number" name="diamonds" value="<?= $userManager->getUserCurrency($user['id'], '5'); ?>" placeholder="Entrer la quantité de diamants.." class="form-control" required>
                                                </div>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text">💰</span>
                                                    </div>
                                                    <input type="number" name="citycashs" value="<?= $userManager->getUserCurrency($user['id'], '12'); ?>" placeholder="Entrer la quantité de citycash's.." class="form-control" required>
                                                </div>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text">🎮</span>
                                                    </div>
                                                    <input type="number" name="gamepoints" value="<?= $userManager->getUserCurrency($user['id'], '101'); ?>" placeholder="Entrer la quantité de points de jeu.." class="form-control" required>
                                                </div>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text">🖼️</span>
                                                    </div>
                                                    <input type="number" name="nftpoints" value="<?= $userManager->getUserCurrency($user['id'], '104'); ?>" placeholder="Entrer la quantité de points NFT.." class="form-control" required>
                                                </div>
                                                <input type="hidden" name="userid" value="<?= $user['id']; ?>">
                                                <button type="submit" name="submit_account_currency" class="mt-3 btn btn-primary">Envoyer</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane tabs-animation fade" id="tab-content-2" role="tabpanel">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="main-card mb-3 card">
                                        <div class="card-body">
                                            <table style="width: 100%;" id="users" class="table table-hover table-striped table-bordered">
                                                <thead>
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Pseudo</th>
                                                        <th>Adresse IP (actuelle)</th>
                                                        <th>Adresse IP (inscription)</th>
                                                        <th>Dernière connexion</th>
                                                        <th>Crée le</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    $ip = $userManager->getUserColumn($userId, 'ip_current');
                                                    $sql = "SELECT * FROM users WHERE ip_current = :ip OR ip_register = :ip2 ORDER BY id DESC";
                                                    $stmt = $pdo->prepare($sql);
                                                    $stmt->execute([':ip' => $ip, ':ip2' => $ip]);

                                                    $players = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                                    foreach ($players as $player) {
                                                        $playerId = ($player['id'] === $user['id']) ? '<div class="badge badge-info">' . $player['id'] . '</div>' : $securityManager->sanitize($player['id']);
                                                        $username = $userManager->getUserColumn($player['id'], 'username');
                                                        $current = $userManager->getUserColumn($player['id'], 'ip_current');
                                                        $register = $userManager->getUserColumn($player['id'], 'ip_register');
                                                        $lastAt = date('d-m-Y à H:i:s', $player['last_online']);
                                                        $createdAt = date('d-m-Y à H:i:s', $player['account_created']);
                                                        echo '
                                                        <tr>
                                                            <td>' . $playerId . '</td>
                                                            <td>' . $username . '</td>
                                                            <td>' . $current . '</td>
                                                            <td>' . $register . '</td>
                                                            <td>' . $lastAt . '</td>
                                                            <td>' . $createdAt . '</td>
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
                <?php endif; ?>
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
            $('#users').DataTable({
                responsive: true,
                order: [
                    [4, 'desc']
                ],
                language: {
                    url: '//cdn.datatables.net/plug-ins/2.2.2/i18n/fr-FR.json',
                }
            });
        });
    </script>
</body>

</html>