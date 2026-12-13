<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['password']) && !empty($_POST['new_password']) && !empty($_POST['confirm_password'])) {
        $password = $_POST['password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if (password_verify($password, $userManager->getUserColumn($userSID, 'password'))) {
            if (strlen($new_password) >= 6) {
                if ($new_password === $confirm_password) {
                    $hashed = password_hash($new_password, PASSWORD_BCRYPT);
                    $sql = "UPDATE users SET `password` = :pass WHERE id = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(['pass' => $hashed, 'id' => $userSID]);

                    $response = ['error' => false, 'type' => 'ok', 'message' => "Tu contraseña ha sido actualizada con éxito.", 'reload' => true];
                } else {
                    $response = ['error' => true, 'message' => "Las nuevas contraseñas no coinciden.", 'reload' => false];
                }
            } else {
                $response = ['error' => true, 'message' => "La nueva contraseña debe tener al menos 6 caracteres.", 'reload' => false];
            }
        } else {
            $response = ['error' => true, 'message' => "La contraseña actual es incorrecta.", 'reload' => false];
        }
    } else {
        $response = ['error' => true, 'message' => "Por favor completa todos los campos requeridos.", 'reload' => false];
    }
} else {
    $response = ['error' => true, 'message' => "Debes iniciar sesión para realizar esta acción.", 'reload' => false];
}

echo json_encode($response);
exit;
