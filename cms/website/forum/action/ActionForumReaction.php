<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['postId']) && !empty($_POST['reactionType'])) {
        $postId = $_POST['postId'];
        $reactionType = $_POST['reactionType'];
        $sql = "SELECT * FROM habboworld_forum_comments WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $postId]);
        $comments = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($comments) {
            if ($reactionType >= 1 && $reactionType <= 4) {
                $sql = "SELECT * FROM habboworld_reactions WHERE user_id = :user_id AND post_id = :post_id AND type = :type";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'user_id' => $userSID,
                    'post_id' => $postId,
                    'type' => "forum"
                ]);

                $exists = $stmt->fetch();

                if (!$exists) {
                    $sql = "INSERT INTO habboworld_reactions (user_id, post_id, type_id, type) VALUES (:user_id, :post_id, :type_id, :type)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        'user_id' => $userSID,
                        'post_id' => $postId,
                        'type_id' => $reactionType,
                        'type' => "forum"
                    ]);
                } else {
                    if ($exists['type_id'] == $reactionType) {
                        $sql = "DELETE FROM habboworld_reactions WHERE user_id = :user_id AND post_id = :post_id AND type_id = :type_id AND type = :type";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([
                            'user_id' => $userSID,
                            'post_id' => $postId,
                            'type_id' => $reactionType,
                            'type' => "forum"
                        ]);
                    } else {
                        $sql = "UPDATE habboworld_reactions SET type_id = :type_id WHERE user_id = :user_id AND post_id = :post_id AND type = :type";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([
                            'type_id' => $reactionType,
                            'user_id' => $userSID,
                            'post_id' => $postId,
                            'type' => "forum"
                        ]);
                    }
                }
                $response = ['typeReact' => $reactionType, 'reponse' => ""];
            } else {
                $response = ['typeReact' => $reactionType, 'reponse' => "Ha ocurrido un error."];
            }
        } else {
            $response = ['typeReact' => $reactionType, 'reponse' => "Ha ocurrido un error."];
        }
    } else {
        $response = ['typeReact' => null, 'reponse' => "Ha ocurrido un error."];
    }
} else {
    $response = ['typeReact' => null, 'reponse' => "Debes iniciar sesión para realizar esta acción."];
}

echo json_encode($response);
exit;
