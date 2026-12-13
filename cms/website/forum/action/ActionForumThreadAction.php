<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['type']) && !empty($_POST['threadId'])) {
        $type = $_POST['type'];
        $threadId = $_POST['threadId'];
        $sql = "
            SELECT is_close, 
                (SELECT id FROM habboworld_forum_comments WHERE forum_id = :id ORDER BY created_at ASC LIMIT 1) AS firstId
            FROM habboworld_forums 
            WHERE id = :id2 AND user_id = :user_id
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'id' => $threadId,
            'id2' => $threadId,
            'user_id' => $userSID
        ]);

        $forums = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($forums) {
            if ($type === "close") {

                $isOpen = ($forums['is_close'] == 0) ? "1" : "0";

                $sql = "UPDATE habboworld_forums SET is_close = :is_close WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'is_close' => $isOpen,
                    'id' => $threadId
                ]);

                $response = ['response' => $securityManager->sanitize($isOpen), 'success' => true];
            } elseif ($type === "epingle") {
            } elseif ($type === "delete") {
                $sql = "DELETE FROM habboworld_forums WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'id' => $threadId
                ]);
                $sql = "DELETE FROM habboworld_forum_comments WHERE forum_id = :forum_id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'forum_id' => $threadId
                ]);
                $sql = "DELETE FROM habboworld_reactions WHERE post_id = :post_id AND type = :type";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'post_id' => $forums['firstId'],
                    'type' => "forum"
                ]);
                $response = ['response' => null, 'success' => true];
            } else {
                $response = ['response' => null, 'success' => false];
            }
        } else {
            $response = ['response' => null, 'success' => false];
        }
    } else {
        $response = ['response' => null, 'success' => false];
    }
} else {
    $response = ['response' => null, 'success' => false];
}

echo json_encode($response);
exit;
