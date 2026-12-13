<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = [];

if (!$userManager->checkSessionPlayerId()) {
    if (!empty($_POST['step']) && !empty($_POST['email']) && !empty($_POST['code']) && !empty($_POST['password']) && !empty($_POST['repassword'])) {
        $step = $_POST['step'];
        $email = $_POST['email'];
        $code = $_POST['code'];
        $password = $_POST['password'];
        $repassword = $_POST['repassword'];
        if ($step == 2) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $sql = "SELECT * FROM habboworld_code WHERE user_mail = :user_mail AND type = :type AND code = :code AND expire_at >= :expire_at";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(['user_mail' => $email, 'type' => "forgot_password", 'code' => $code, 'expire_at' => time()]);
                $forgot = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($forgot) {
                    if (strlen($password) >= 8) {
                        if ($password === $repassword) {
                            if (preg_match('/[A-Z]/', $password) && preg_match('/[a-z]/', $password)) {
                                $sqlUser = "UPDATE users SET password = :password WHERE mail = :mail";
                                $stmtUser = $pdo->prepare($sqlUser);
                                $stmtUser->execute(['password' => password_hash($password, PASSWORD_BCRYPT), 'mail' => $email]);

                                $sqlCode = "DELETE FROM habboworld_code WHERE user_mail = :user_mail AND type = :type";
                                $stmtCode = $pdo->prepare($sqlCode);
                                $stmtCode->execute(['user_mail' => $email, 'type' => "forgot_password"]);

                                $response = ['success' => true, 'response' => "Tu contraseña ha sido modificada con éxito."];
                            } else {
                                $response = ['success' => false, 'response' => "La contraseña debe tener al menos 6 caracteres."];
                            }
                        } else {
                            $response = ['success' => false, 'response' => "Les mots de passe ne correspondent pas."];
                        }
                    } else {
                        $response = ['success' => false, 'response' => "La contraseña debe tener al menos 8 caracteres."];
                    }
                } else {
                    $response = ['success' => false, 'response' => "Le code n'est pas et/ou plus valide."];
                }
            }
        }
    } else {
        $response = ['success' => false, 'response' => "Tous les champs n'ont pas été remplis."];
    }
} else {
    $response = ['success' => false, 'response' => "Debes iniciar sesión para realizar esta acción."];
}

echo json_encode($response);
exit;
