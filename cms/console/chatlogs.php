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

$page = "chatlogs";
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
                                <i class="pe-7s-chat icon-gradient bg-mean-fruit"></i>
                            </div>
                            <div>Consulter les messages
                                <div class="page-title-subheading">Accéder aux différentes conversations de votre hôtel depuis cette interface.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-12">
                    <div class="main-card mb-3 card">
                        <div class="card-body">
                            <h5 class="card-title">Les messages échangés en message privé</h5>
                            <table style="width: 100%;" id="chatlog_pv" class="table table-hover table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Pseudo émetteur</th>
                                        <th>Pseudo récepteur</th>
                                        <th>Message</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody id="chatlog-pv-body">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-12">
                    <div class="main-card mb-3 card">
                        <div class="card-body">
                            <h5 class="card-title">Les messages échangés en salle publique</h5>
                            <table style="width: 100%;" id="chatlog" class="table table-hover table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>RoomId</th>
                                        <th>Pseudo émetteur</th>
                                        <th>Pseudo récepteur</th>
                                        <th>Message</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody id="chatlog-body">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-12">
                    <div class="main-card mb-3 card">
                        <div class="card-body">
                            <h5 class="card-title">Les commandes entrées dans l'espace chat</h5>
                            <table style="width: 100%;" id="commandlog" class="table table-hover table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Pseudo</th>
                                        <th>Commande</th>
                                        <th>Paramètres</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody id="chatlog-cm-body">
                                </tbody>
                            </table>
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
            $('#chatlog_pv').DataTable({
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
    <script>
        $(document).ready(function() {
            $('#chatlog').DataTable({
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
    <script>
        $(document).ready(function() {
            $('#commandlog').DataTable({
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
    <script>
        function loadChatlogsPV() {
            fetch('<?= SITE_URL; ?>/console/get/ChatlogsPrivate.php')
                .then(response => response.json())
                .then(data => {
                    const tbody = document.getElementById('chatlog-pv-body');
                    tbody.innerHTML = '';
                    data.forEach(log => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                    <td>${log.from}</td>
                    <td>${log.to}</td>
                    <td>${log.message}</td>
                    <td>${log.date}</td>
                `;
                        tbody.appendChild(row);
                    });
                });
        }

        loadChatlogsPV();

        setInterval(loadChatlogsPV, 7000);

        function loadChatlogs() {
            fetch('<?= SITE_URL; ?>/console/get/ChatlogsPublic.php')
                .then(response => response.json())
                .then(data => {
                    const tbody = document.getElementById('chatlog-body');
                    tbody.innerHTML = '';
                    data.forEach(log => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                        <td>${log.roomId}</td>
                    <td>${log.from}</td>
                    <td>${log.to}</td>
                    <td>${log.message}</td>
                    <td>${log.date}</td>
                `;
                        tbody.appendChild(row);
                    });
                });
        }

        loadChatlogs();

        setInterval(loadChatlogs, 7000);

        function loadChatlogsCM() {
            fetch('<?= SITE_URL; ?>/console/get/ChatlogsCommands.php')
                .then(response => response.json())
                .then(data => {
                    const tbody = document.getElementById('chatlog-cm-body');
                    tbody.innerHTML = '';
                    data.forEach(log => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                    <td>${log.username}</td>
                    <td>${log.command}</td>
                    <td>${log.parameters}</td>
                    <td>${log.succes}</td>
                    <td>${log.date}</td>
                `;
                        tbody.appendChild(row);
                    });
                });
        }

        loadChatlogsCM();

        setInterval(loadChatlogsCM, 7000);
    </script>
</body>

</html>