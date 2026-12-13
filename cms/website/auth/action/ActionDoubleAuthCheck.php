<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
require_once dirname(__DIR__, 1) . '/GoogleAuthenticator.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkUserAccess()) {
    $g = new PHPGangsta_GoogleAuthenticator();

    if ($userManager->getHWUserColumn($userSID, '2fa_enabled') == 1) {
        $code = $_POST['code'];
        if (!empty($_POST['code'])) {
            $secret = $userManager->getHWUserColumn($userSID, 'code_2fa');
            $code = $_POST['code'];
            if ($g->verifyCode($secret, $code, 2)) {
                $userManager->updateHWUser($userSID, 'user_2fa', "1");
                $response = ['success' => true];
            } else {
                $response = ['success' => false, 'response' => "El código de 6 dígitos es incorrecto."];
            }
        } else {
            $response = ['success' => false, 'response' => "Por favor ingresa el código de 6 dígitos."];
        }
    } else {
        $response = ['success' => false, 'response' => "Ha ocurrido un error inesperado."];
    }
} else {
    $response = ['success' => false, 'response' => "Debes iniciar sesión para realizar esta acción."];
}

echo json_encode($response);
exit;
