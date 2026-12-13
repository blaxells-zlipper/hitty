<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json');

$response = [];

$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();

setcookie("session_player_id", "", time() - 3600, "/");
setcookie("user_cookie", "", time() - 3600, "/");

unset($_COOKIE['session_player_id']);
unset($_COOKIE['user_cookie']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = ['success' => true];
    echo json_encode($response);
    exit;
} else {
    header('Location: /index');
    exit;
}
