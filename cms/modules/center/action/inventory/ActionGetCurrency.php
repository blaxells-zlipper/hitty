<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    $response = ['diamonds' => $userManager->getUserCurrency($userSID, '5'), 'citycashs' => $userManager->getUserCurrency($userSID, '12')];
}

echo json_encode($response);
exit;
