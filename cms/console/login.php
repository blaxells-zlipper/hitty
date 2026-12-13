<?php
require_once dirname(__DIR__, 1) . '/website/global/global.php';
$userManager->checkUserAccess();

if ($userManager->checkSessionPlayerId() && $userManager->getUserColumn($userSID, 'rank') >= 4) {
    header('Location: /console/index');
    exit;
}

$response = [];

if (isset($_GET['connection'])) {
    if (!empty($_POST['pseudo']) && !empty($_POST['password'])) {
        $pseudo = $_POST['pseudo'];
        $password = $_POST['password'];
        $sql = "SELECT id, `password`, `rank` FROM users WHERE username = :username";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['username' => $pseudo]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            if (password_verify($password, $user['password'])) {
                if ($securityManager->isAccountBanned($user['id']) === false) {
                    if($user['rank'] >= 4) {
                        $user_cookie = bin2hex(random_bytes(16));
                        $cookieExpiration = time() + 8600;
                        setcookie('session_player_id', $user['id'], $cookieExpiration, '/', "", isset($_SERVER['HTTPS']), true);
                        setcookie('user_cookie', $user_cookie, $cookieExpiration, '/', "", isset($_SERVER['HTTPS']), true);

                        $sql = "UPDATE habboworld_users SET user_cookie = :user_cookie WHERE user_id = :user_id";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute(['user_cookie' => $user_cookie, 'user_id' => $user['id']]);

                        $userManager->addHistory($userSID, 'Connexion à la console.');
                        header('Location: /console/index');
                        exit;
                    } else {
                        $error = "Vous n'avez pas la permission de vous connecter à la console.";
                    }
                } else {
                    $error = "Votre compte a été banni du jeu.";
                }
            } else {
                $error = "Le mot de passe est incorrect.";
            }
        } else {
            $error = "Ce compte est introuvable.";
        }
    } else {
        $error = "Merci de remplir tous les champs.";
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
    <title><?= SITE_NAME; ?>: Console</title>
    <meta name="viewport"
        content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, shrink-to-fit=no" />
    <meta name="description" content="Administration de <?= SITE_NAME; ?>">

    <!-- Disable tap highlight on IE -->
    <meta name="msapplication-tap-highlight" content="no">

    <link href="main.css" rel="stylesheet">
    <link rel="icon" href="assets/images/icon/favicon.png" type="image/x-icon" />
    <link rel="shortcut icon" href="assets/images/icon/favicon.png" type="image/x-icon" />
</head>

<body>
    <div class="app-container app-theme-white body-tabs-shadow">
        <div class="app-container">
            <div class="h-100">
                <div class="h-100 no-gutters row">
                    <div class="d-none d-lg-block col-lg-4">
                        <div class="slider-light">
                            <div class="slick-slider">
                                <div>
                                    <div class="position-relative h-100 d-flex justify-content-center align-items-center bg-plum-plate"
                                        tabindex="-1">
                                        <div class="slide-img-bg"
                                            style="background-image: url('assets/images/originals/citylogin.jpg');"></div>
                                        <div class="slider-content">
                                            <h3>L'administration de <?= SITE_NAME; ?></h3>
                                            <p>Cette zone n'est réservée qu'aux membres de l'équipe afin de gérer au mieux
                                                les besoins de notre belle communauté.</p>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <div class="position-relative h-100 d-flex justify-content-center align-items-center bg-premium-dark"
                                        tabindex="-1">
                                        <div class="slide-img-bg"
                                            style="background-image: url('assets/images/originals/citynights.jpg');"></div>
                                        <div class="slider-content">
                                            <h3>La sécurité sur <?= SITE_NAME; ?></h3>
                                            <p>La protection de notre communauté est primordiale. C'est pourquoi notre
                                                surveillance va au-delà de notre hôtel. Nous prenons en compte tous les
                                                actes mauvais et malsains des joueurs réalisés sur d'autres plateformes afin
                                                de vous venir en aide en vous protégeant au maximum.</p>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <div class="position-relative h-100 d-flex justify-content-center align-items-center bg-sunny-morning"
                                        tabindex="-1">
                                        <div class="slide-img-bg"
                                            style="background-image: url('assets/images/originals/citydark.jpg');"></div>
                                        <div class="slider-content">
                                            <h3>Les évènements sur <?= SITE_NAME; ?></h3>
                                            <p>Notre hôtel est pour tous un refuge. Nous voulons que vous vous y sentiez
                                                bien et que vous y passiez d'excellents moments et souvenirs. C'est pourquoi
                                                nous transformons régulièrement l'hôtel dans un thème précis et nous vous
                                                proposons des animations et des soirées de façon quotidienne.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="h-100 d-flex bg-white justify-content-center align-items-center col-md-12 col-lg-8">
                        <div class="mx-auto app-login-box col-sm-12 col-md-10 col-lg-9">
                            <div class="app-logo"></div>
                            <?php if (isset($error)) : echo "<div class=\"alert alert-danger fade show\" role=\"alert\">{$error}</div>";
                            endif; ?>
                            <h4 class="mb-0">
                                <span class="d-block">Bienvenue,</span>
                                <span>Veuillez vous connecter à votre compte administrateur.</span>
                            </h4>
                            <div class="divider row"></div>
                            <div>

                                <form id="FormConnexion" action="?connection" method="post">
                                    <div class="form-row">
                                        <div class="col-md-6">
                                            <div class="position-relative form-group"><label
                                                    for="exampleEmail">Pseudo</label><input
                                                    name="pseudo" id="exampleEmail" placeholder="Votre pseudonyme..."
                                                    type="text" class="form-control"></div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="position-relative form-group"><label for="examplePassword">Mot
                                                    de passe</label><input name="password" id="examplePassword"
                                                    placeholder="Votre mot de passe..."
                                                    type="password"
                                                    class="form-control"></div>
                                        </div>
                                    </div>
                                    <div class="divider row"></div>
                                    <div class="d-flex align-items-center">
                                        <button class="btn btn-primary btn-lg">Connexion</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="./assets/scripts/main.js"></script>
</body>

</html>