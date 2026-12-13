<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = [];

if (!$userManager->checkSessionPlayerId()) {
    if (!empty($_POST['username']) && !empty($_POST['password'])) {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $sql = "SELECT id, `password`, `disabled` FROM users WHERE username = :username OR mail = :mail LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['username' => $username, 'mail' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            if (password_verify($password, $user['password'])) {
                if ($securityManager->isAccountBanned($user['id']) === false) {
                    $user_cookie = bin2hex(random_bytes(16));
                    $cookieExpiration = time() + (86400 * 30);
                    setcookie('session_player_id', (string)$user['id'], $cookieExpiration, '/', "", isset($_SERVER['HTTPS']), true);
                    setcookie('user_cookie', $user_cookie, $cookieExpiration, '/', "", isset($_SERVER['HTTPS']), true);

                    $sql = "UPDATE habboworld_users
                            SET user_cookie = :user_cookie,
                                user_2fa = IF(2fa_enabled = 1, 0, user_2fa)
                            WHERE user_id = :user_id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(['user_cookie' => $user_cookie, 'user_id' => $user['id']]);

                    $sqlUser = "UPDATE users SET `disabled` = '0' WHERE id = :id";
                    $stmtUser = $pdo->prepare($sqlUser);
                    $stmtUser->execute(['id' => $user['id']]);

                    $requiresTwoFactor = (int)$userManager->getHWUserColumn($user['id'], '2fa_enabled') === 1;
                    $response = [
                        'success' => true,
                        'requires2fa' => $requiresTwoFactor,
                    ];
                } else {
                    $response = ['success' => false, 'response' => "Tu cuenta se encuentra suspendida o baneada."];
                }
            } else {
                $response = ['success' => false, 'response' => "La contraseña ingresada es incorrecta."];
            }
        } else {
            $response = ['success' => false, 'response' => "No se encontró ninguna cuenta con ese usuario."];
        }
    } else {
        $response = ['success' => false, 'response' => "Por favor ingresa tu usuario y contraseña."];
    }
} else {
    $response = ['success' => false, 'response' => "Ya has iniciado sesión."];
}

echo json_encode($response);
exit;
