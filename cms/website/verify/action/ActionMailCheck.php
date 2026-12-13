<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkUserAccess()) {
    if (!empty($_POST['email']) && !empty($_POST['code'])) {
        $email = $_POST['email'];
        $code = $_POST['code'];
        $sql = "SELECT * FROM habboworld_code WHERE user_mail = :user_mail AND expire_at >= :expire_at ORDER BY id DESC LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'user_mail' => $email,
            'expire_at' => time()
        ]);
        $check = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($check) {
            if ($code === $check['code']) {
                $sql2 = "UPDATE users SET mail = :mail, mail_verified = :mail_verified WHERE id = :id";
                $stmt2 = $pdo->prepare($sql2);
                $stmt2->execute([
                    'mail' => $securityManager->sanitize($email),
                    'mail_verified' => 1,
                    'id' => $userSID
                ]);
                $sql3 = "DELETE FROM habboworld_code WHERE user_mail = :user_mail";
                $stmt3 = $pdo->prepare($sql3);
                $stmt3->execute([
                    'user_mail' => $email
                ]);
                $response = ['success' => true, 'response' => "Tu dirección de correo electrónico ha sido confirmada con éxito."];
            } else {
                $response = ['success' => false, 'response' => "Este código no es válido."];
            }
        } else {
            $response = ['success' => false, 'response' => "Por favor regresa al paso 1."];
        }
    } else {
        $response = ['success' => false, 'response' => "Por favor ingresa un código de verificación."];
    }
} else {
    $response = ['success' => false, 'response' => "Debes iniciar sesión para realizar esta acción."];
}

echo json_encode($response);
exit;