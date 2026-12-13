<?php
require_once dirname(__DIR__, 2) . '/website/global/global.php';

if ($userManager->checkSessionPlayerId()) {
    function genererCodeHabboworld() {
    $dixChiffres = str_pad((string)random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);
    $cinqChiffres = str_pad((string)random_int(0, 99999), 5, '0', STR_PAD_LEFT);

        return "Habboworld-$dixChiffres-BE-$cinqChiffres";
    }

    $userManager->updateUser($userSID, 'auth_ticket', genererCodeHabboworld());
    $nitroUrl = htmlspecialchars(rtrim(NITRO_URL, '/'), ENT_QUOTES, 'UTF-8');
    $cameraOnboardingStartedAt = 1787612877;
    $accountCreated = (int)$userManager->getUserColumn($userSID, 'account_created');
    $cameraOnboardingPending = $accountCreated >= $cameraOnboardingStartedAt
        && (int)$userManager->getUserSettingColumn($userSID, 'nux') === 0;
    $nitroQuery = http_build_query([
        'sso' => (string)$userManager->getUserColumn($userSID, 'auth_ticket'),
        'cameraOnboarding' => $cameraOnboardingPending ? '1' : '0',
        'openFriends' => isset($_GET['openFriends']) && $_GET['openFriends'] === '1' ? '1' : '0',
        'clientAction' => isset($_GET['clientAction']) && in_array($_GET['clientAction'], ['wardrobe', 'achievements'], true)
            ? $_GET['clientAction']
            : '',
        'uid' => (string)$userSID,
    ], '', '&', PHP_QUERY_RFC3986);
    echo '
    <link rel="stylesheet" type="text/css" href="' . ContextManager::fileTime('/assets/comp/players/research/comp-players-research.css') . '">
    <link rel="stylesheet" type="text/css" href="' . ContextManager::fileTime('/assets/comp/buttons/comp-buttons.css') . '">
    <link rel="stylesheet" type="text/css" href="' . ContextManager::fileTime('/assets/comp/uploader/comp-uploader.css') . '">

    <script type="text/javascript" src="' . ContextManager::fileTime('/assets/js/masonry.js') . '"></script>
    <script type="text/javascript" src="' . ContextManager::fileTime('/assets/js/detect-zoom.js') . '"></script>
    <html class="white" lang="fr">

    <head>
        <link rel="stylesheet" type="text/css" href="' . ContextManager::fileTime('/modules/client/module-client.css') . '">
        <link rel="stylesheet" type="text/css" href="' . ContextManager::fileTime('/modules/client/quickpoll/module-client-quickpoll.css') . '">
        <link rel="stylesheet" type="text/css" href="' . ContextManager::fileTime('/modules/client/clothing/module-client-clothing.css') . '">
        <meta name="viewport" content="width=device-width, initial-scale=1">
    </head>

    <body>
        <div class="ModuleClient">
            <div class="JavaScriptData ModuleClientHabbletTicket"></div>
            <div class="JavaScriptData ModuleClientPlayerId">' . $userSID . '</div>
            <div class="JavaScriptData ModuleClientSsoTicket">' . $userManager->getUserColumn($userSID, 'auth_ticket') . '</div>
            <iframe src="' . $nitroUrl . '/index.html?' . htmlspecialchars($nitroQuery, ENT_QUOTES, 'UTF-8') . '"></iframe>
            <div class="Connected">
                <div style="height: 400px;" class="Empty">
                    <div class="FrankIcon"></div>
                    <div class="EmptyText">Tu es déjà en ligne dans l\'hôtel dans un autre onglet.</div>
                    <div class="EmptyButton EmptyButtonHotel">Entrer quand même</div>
                </div>
            </div>
        </div>

        <script>
            import("' . ContextManager::fileTime('/modules/client/module-client.js') . '").then((obj) => {
                obj.ModuleClient.init();
            });
        </script>
    </body>

    </html>
    ';
}
