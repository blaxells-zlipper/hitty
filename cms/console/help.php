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

$page = "support";
$ticketEdit = false;

if (isset($_POST['submit_action_acc'])) {
    if (!empty($_POST['ticketid'])) {
        $ticketId = $_POST['ticketid'];
        $sql = "SELECT id, title FROM habboworld_supports WHERE id = :id AND is_close = :is_close";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $ticketId, 'is_close' => "0"]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($ticket) {
            $userManager->addHistory($userSID, 'Accès au ticket (ID: ' . $ticket['id'] . ') ' . $ticket['title'] . '.');
            header('Location: ./help/' . $ticket['id']);
            exit;
        } else {
            $error = "Ce ticket est introuvable.";
        }
    } else {
        $error = "Une erreur est survenue.";
    }
}

if (isset($_GET['ticketId']) && !empty($_GET['ticketId'])) {
    $ticketId = $_GET['ticketId'];
    $sql = "SELECT * FROM habboworld_supports WHERE id = :id AND is_close = :is_close";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $ticketId, 'is_close' => "0"]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($ticket) {
        $ticketEdit = true;
        if (isset($_POST['submit_ticket_post'])) {
            if (!empty($_POST['body'])) {
                $body = $_POST['body'];
                $url = $contextManager->generateSeoUrl($ticket['title']);
                $sqlReponse = "INSERT INTO habboworld_support_comments (support_id, user_id, body, created_at) VALUES (:support_id, :user_id, :body, :created_at)";
                $stmtReponse = $pdo->prepare($sqlReponse);
                $stmtReponse->execute(['support_id' => $ticket['id'], 'user_id' => $userSID, 'body' => $body, 'created_at' => time()]);
                $sqlTicket = "UPDATE habboworld_supports SET update_at = :update_at WHERE id = :id";
                $stmtTicket = $pdo->prepare($sqlTicket);
                $stmtTicket->execute(['update_at' => time(), 'id' => $ticket['id']]);
                $userManager->addHistory($userSID, 'Réponse au ticket (ID: ' . $ticket['id'] . ') ' . $ticket['title'] . '.');
                $userManager->sendNotification(
                    $ticket['user_id'],
                    'Support',
                    'Réponse du support',
                    'Un membre de l\'équipe a répondu à ton ticket : <i> ' . substr($ticket['title'], 0, 20) . "..." . '  </i><br><br><b><a style=\'color:rgb(186, 85, 58);\' href=\'/support/' . $ticket['id'] . '-' . $url . '\'>> Clique ici pour voir le ticket</a></b>'
                );
                $success = "Votre réponse a bien été envoyé.";
            } else {
                $error = "Merci de mettre un message.";
            }
        }

        if (isset($_POST['submit_ticket_close'])) {
            $sqlTicket = "UPDATE habboworld_supports SET is_close = :is_close WHERE id = :id";
            $stmtTicket = $pdo->prepare($sqlTicket);
            $stmtTicket->execute(['is_close' => "1", 'id' => $ticket['id']]);
            $userManager->addHistory($userSID, 'Fermeture du ticket (ID: ' . $ticket['id'] . ') ' . $ticket['title'] . '.');
            $success = "Le ticket a bien été fermé.";
        }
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
                                <i class="pe-7s-call icon-gradient bg-mean-fruit"></i>
                            </div>
                            <div>Support
                                <div class="page-title-subheading">Un joueur a besoin d'aide, répondez à sa demande via l'espace de discussion.</div>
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
                        <?php if ($ticketEdit) : ?>
                            <div class="main-card mb-3 card">
                                <div class="card-body">
                                    <h5 class="card-title">Réponses du ticket #<?= $ticket['id']; ?> - <?= $ticket['title']; ?></h5>
                                    <div class="scroll-area">
                                        <div class="scrollbar-container">
                                            <div class="vertical-timeline vertical-timeline--animate vertical-timeline--one-column">
                                                <?php
                                                $sqlReponse = "SELECT * FROM habboworld_support_comments WHERE support_id = :support_id ORDER BY id DESC";
                                                $stmtReponse = $pdo->prepare($sqlReponse);
                                                $stmtReponse->execute(['support_id' => $ticket['id']]);

                                                $comments = $stmtReponse->fetchAll(PDO::FETCH_ASSOC);
                                                foreach ($comments as $comment) {
                                                    $username = $userManager->getUserColumn($comment['user_id'], 'username');
                                                    $commentAdded = date('d/m/y', $comment['created_at']);
                                                    $body = $securityManager->sanitize($comment['body']);
                                                    $textColor = ($comment['user_id'] === $userSID) ? '' : ' text-primary';
                                                    echo '
                                                    <div class="vertical-timeline-item vertical-timeline-element">
                                                        <div>
                                                            <span class="vertical-timeline-element-icon bounce-in">
                                                                <i class="badge badge-dot badge-dot-xl badge-success"></i>
                                                            </span>
                                                            <div class="vertical-timeline-element-content bounce-in">
                                                                <h4 class="timeline-title' . $textColor . '">Réponse de ' . $username . '</h4>
                                                                <p>' . htmlspecialchars_decode($body) . '</p>
                                                                <span class="vertical-timeline-element-date">' . $commentAdded . '</span>
                                                            </div>
                                                        </div>
                                                    </div>';
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="main-card mb-3 card">
                                <div class="card-body">
                                    <h5 class="card-title">Répondre au ticket #<?= $ticket['id']; ?> - <?= $ticket['title']; ?></h5>
                                    <form method="post" class="">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="position-relative form-group">
                                                    <textarea name="body" class="form-control" required>Entrer une réponse ici.</textarea>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="submit" name="submit_ticket_post" class="mt-1 btn btn-primary">Envoyer</button>
                                        <button type="submit" name="submit_ticket_close" class="mt-1 btn btn-warning">Fermer le ticket</button>
                                    </form>
                                </div>
                            </div>
                        <?php else : ?>
                            <div class="main-card mb-3 card">
                                <div class="card-body">
                                    <table style="width: 100%;" id="ticket" class="table table-hover table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Pseudo</th>
                                                <th>Categorie</th>
                                                <th>Titre</th>
                                                <th>Dernière activité</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $sql = "
                                            SELECT hs.*, (
                                                SELECT hsc.user_id
                                                FROM habboworld_support_comments hsc 
                                                WHERE hsc.support_id = hs.id 
                                                ORDER BY hsc.created_at DESC 
                                                LIMIT 1
                                            ) AS last_comment
                                            FROM habboworld_supports hs
                                            WHERE hs.is_close = :is_close
                                            ORDER BY hs.update_at DESC
                                        ";
                                            $stmt = $pdo->prepare($sql);
                                            $stmt->execute([':is_close' => "0"]);

                                            $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                            foreach ($tickets as $ticket) {
                                                $ticketId = $ticket['id'];
                                                $username = $userManager->getUserColumn($ticket['user_id'], 'username');
                                                $categoryLabels = [
                                                    21 => "Signalement joueur",
                                                    22 => "Recrutements",
                                                    23 => "Questions",
                                                    24 => "Problème lié au compte"
                                                ];

                                                $category = isset($categoryLabels[$ticket['category_id']]) ? $categoryLabels[$ticket['category_id']] : "Catégorie inconnue";
                                                $ticketTitle = $ticket['title'];
                                                $ticketUpdate = date('d/m/Y à H:i:s', $ticket['update_at']);
                                                $ticketStatus = ($ticket['last_comment'] == $userSID) ? 'info' : 'warning';
                                                echo '
                                                        <tr>
                                                            <td>' . $ticketId . '</td>
                                                            <td>' . $username . '</td>
                                                            <td>' . $category . '</td>
                                                            <td><small>' . $ticketTitle . '</small></td>
                                                            <td>' . $ticketUpdate . '</td>
                                                            <td><form method="post"><input type="hidden" name="ticketid" value="' . $ticketId . '"><button type="submit" name="submit_action_acc" class="btn-icon btn btn-' . $ticketStatus . '"><i class="pe-7s-help2 btn-icon-wrapper"> </i>Répondre</button></form></td>
                                                        </tr>';
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endif; ?>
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
            $('#ticket').DataTable({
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

    <script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
    <script>
        CKEDITOR.replace('body');
    </script>
</body>

</html>