<?php
require_once '../../global.php';

if ($_POST['theme'] !== "") {
    $theme = $_POST['theme'];
    if ($theme == 1 or $theme == 0) {
        $sql = "UPDATE habboworld_users SET theme = :theme WHERE user_id = :user_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'theme' => $theme,
            'user_id' => $_COOKIE['session_player_id']
        ]);
    }
}
exit;
