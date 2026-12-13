<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
require_once '../GoogleAuthenticator.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkUserAccess()) {
    $g = new PHPGangsta_GoogleAuthenticator();

    if ($userManager->getHWUserColumn($userSID, '2fa_enabled') != 1) {
        if (!empty($_POST['secret']) && !empty($_POST['code']) && !empty($_POST['emergency']) && !empty($_POST['password'])) {
            $secret = $_POST['secret'];
            $code = $_POST['code'];
            $emergency = $_POST['emergency'];
            $password = $_POST['password'];
            if ($g->verifyCode($secret, $code, 2)) {
                if (password_verify($password, $userManager->getUserColumn($userSID, 'password'))) {
                    $userManager->updateHWUser($userSID, '2fa_enabled', 1);
                    $userManager->updateHWUser($userSID, 'code_2fa', $secret);
                    $userManager->updateHWUser($userSID, 'code_2fa_backup', $emergency);
                    $response = ['success' => true, 'response' => "La autenticación en dos pasos (2FA) ha sido activada correctamente."];
                } else {
                    $response = ['success' => false, 'response' => "La contraseña ingresada es incorrecta."];
                }
            } else {
                $response = ['success' => false, 'response' => "El código de 6 dígitos es incorrecto o ha caducado."];
            }
        } else {
            $response = ['success' => false, 'response' => "Por favor completa todos los campos requeridos."];
        }
    } else {
        $response = ['success' => false, 'response' => "Ha ocurrido un error inesperado."];
    }
} else {
    $response = ['success' => false, 'response' => "Debes iniciar sesión para realizar esta acción."];
}

echo json_encode($response);
exit;
