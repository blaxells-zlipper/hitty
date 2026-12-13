<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['id'])) {
        $id = $_POST['id'];

        $sql = "
    SELECT c.*, 
           (SELECT MIN(id) 
            FROM habboworld_support_comments 
            WHERE support_id = c.support_id) AS first_comment_id
    FROM habboworld_support_comments c
    WHERE c.id = :id AND c.user_id = :user_id
    ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'id' => $id,
            'user_id' => $userSID
        ]);

        $comments = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($comments) {
            if ($comments['first_comment_id'] == $comments['id']) {
                $sql = "DELETE FROM habboworld_supports WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'id' => $comments['support_id']
                ]);
                $sql = "DELETE FROM habboworld_support_comments WHERE support_id = :support_id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'support_id' => $comments['support_id']
                ]);
            } else {
                $sql = "DELETE FROM habboworld_support_comments WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'id' => $id
                ]);
            }
            $response = ['success' => true];
        } else {
            $response = ['success' => false];
        }
    } else {
        $response = ['success' => false];
    }
} else {
    $response = ['success' => false];
}

echo json_encode($response);
exit;
