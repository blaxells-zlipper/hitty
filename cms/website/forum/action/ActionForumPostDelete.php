<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['id'])) {
        $commentId = $_POST['id'];

        $sql = "SELECT * FROM habboworld_forum_comments WHERE id = :id AND user_id = :user_id";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'id' => $commentId,
            'user_id' => $userSID
        ]);

        $comments = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($comments) {
            $sql = "DELETE FROM habboworld_forum_comments WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'id' => $commentId
            ]);
            $sql = "DELETE FROM habboworld_reactions WHERE post_id = :post_id AND type = :type";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'post_id' => $commentId,
                'type' => "forum"
            ]);
        }
        $response = ['success' => true];
    } else {
        $response = ['success' => false];
    }
} else {
    $response = ['success' => false];
}

echo json_encode($response);
exit;
