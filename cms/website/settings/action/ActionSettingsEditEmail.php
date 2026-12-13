<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['mail']) && !empty($_POST['password'])) {
        $mail = trim($_POST['mail']);
        $password = $_POST['password'];

        if (filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            $sql = "SELECT id FROM users WHERE mail = :mail AND id != :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['mail' => $mail, 'id' => $userSID]);
            $mail_exist = $stmt->fetch(PDO::FETCH_COLUMN);

            if (!$mail_exist) {
                if (password_verify($password, $userManager->getUserColumn($userSID, 'password'))) {
                    $sqlUser = "UPDATE users SET mail = :mail, mail_verified = 1 WHERE id = :id";
                    $stmtUser = $pdo->prepare($sqlUser);
                    $stmtUser->execute(['mail' => $mail, 'id' => $userSID]);

                    $response = ['error' => false, 'type' => 'ok', 'message' => "Tu correo electrónico ha sido guardado y verificado correctamente.", 'reload' => true];
                } else {
                    $response = ['error' => true, 'message' => "La contraseña actual es incorrecta.", 'reload' => false];
                }
            } else {
                $response = ['error' => true, 'message' => "Este correo electrónico ya está en uso por otra cuenta.", 'reload' => false];
            }
        } else {
            $response = ['error' => true, 'message' => "El formato del correo electrónico no es válido.", 'reload' => false];
        }
    } else {
        $response = ['error' => true, 'message' => "Por favor ingresa tu correo y tu contraseña actual.", 'reload' => false];
    }
} else {
    $response = ['error' => true, 'message' => "Debes iniciar sesión para realizar esta acción.", 'reload' => false];
}

echo json_encode($response);
exit;
