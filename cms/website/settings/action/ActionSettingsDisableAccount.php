<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkUserAccess()) {
    if (!empty($_POST['mail']) && !empty($_POST['code']) && !empty($_POST['password'])) {
        $mail = $_POST['mail'];
        $password = $_POST['password'];
        if (filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            $sql = "SELECT id FROM users WHERE mail = :mail";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['mail' => $mail]);
            $mail_exist = $stmt->fetch(PDO::FETCH_COLUMN);

            if (!$mail_exist) {
                if (password_verify($password, $userManager->getUserColumn($userSID, 'password'))) {
                    $sqlUser = "UPDATE users SET `disabled` = :dis WHERE id = :id";
                    $stmtUser = $pdo->prepare($sqlUser);
                    $stmtUser->execute(['dis' => "1", 'id' => $mail_exist['id']]);
                    $userManager->updateUser($userSID, 'mail', $mail);
                    $response = ['error' => false, 'message' => "La cuenta ha sido desactivada correctamente.", 'reload' => true];
                } else {
                    $response = ['error' => true, 'message' => "La contraseña es incorrecta.", 'reload' => false];
                }
            } else {
                $response = ['error' => true, 'message' => "Este correo electrónico ya está en uso.", 'reload' => false];
            }
        } else {
            $response = ['error' => true, 'message' => "El correo electrónico no es válido.", 'reload' => false];
        }
    } else {
        $response = ['error' => true, 'message' => "Por favor completa todos los campos requeridos.", 'reload' => false];
    }
} else {
    $response = ['error' => true, 'message' => "Debes iniciar sesión para realizar esta acción.", 'reload' => false];
}

echo json_encode($response);
exit;
