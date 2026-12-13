<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['type']) && !empty($_POST['threadId']) && !empty($_POST['message'])) {
        $type = $_POST['type'];
        $threadId = $_POST['threadId'];
        $message = $_POST['message'];

        $sql = "SELECT created_at FROM habboworld_support_comments WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['user_id' => $userSID]);
        $lastMessage = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($lastMessage) {
            $timeDiff = time() - $lastMessage['created_at'];
            if ($timeDiff < 75) {
                $response = ['createdId' => null, 'success' => false, 'response' => "Debes esperar " . (75 - $timeDiff) . " segundos antes de publicar otro mensaje."];
                echo json_encode($response);
                exit;
            }
        }

        $sql = "SELECT * FROM habboworld_supports WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $threadId]);
        $supports = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($supports) {
            if ($supports['is_close'] == 0) {
                $url = $contextManager->generateSeoUrl($supports['title']);
                if ($type === "create") {
                    $sql = "UPDATE habboworld_supports SET update_at = :update_at WHERE id = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        'update_at' => time(),
                        'id' => $threadId
                    ]);
                    $sql = "INSERT INTO habboworld_support_comments (support_id, user_id, body, created_at) VALUES (:support_id, :user_id, :body, :created_at)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        'support_id' => $threadId,
                        'user_id' => $userSID,
                        'body' => $message,
                        'created_at' => time()
                    ]);
                    $id = $database->getLastInsertId();

                    $response = ['createdId' => $id, 'success' => true, 'response' => null];
                } elseif ($type === "edit") {
                    if (!empty($_POST['postId'])) {
                        $postId = $_POST['postId'];
                        $sql = "SELECT * FROM habboworld_support_comments WHERE id = :id AND user_id = :user_id";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([
                            'id' => $postId,
                            'user_id' => $userSID
                        ]);
                        $comments = $stmt->fetch(PDO::FETCH_ASSOC);
                        if ($comments) {
                            $sql = "UPDATE habboworld_supports SET update_at = :update_at WHERE id = :id";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([
                                'update_at' => time(),
                                'id' => $threadId
                            ]);

                            $sql = "UPDATE habboworld_support_comments SET body = :body, user_id_edit = :user_id_edit, edit_at = :edit_at WHERE id = :id";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([
                                'body' => $message,
                                'user_id_edit' => $userSID,
                                'edit_at' => time(),
                                'id' => $postId
                            ]);
                            $id = $postId;
                            $response = ['createdId' => $id, 'success' => true, 'response' => null];
                        } else {
                            $response = ['createdId' => null, 'success' => false, 'response' => "Ha ocurrido un error inesperado."];
                        }
                    } else {
                        $response = ['createdId' => null, 'success' => false, 'response' => "Ha ocurrido un error inesperado."];
                    }
                } else {
                    $response = ['createdId' => null, 'success' => false, 'response' => "Ha ocurrido un error inesperado."];
                }
            } else {
                $response = ['createdId' => null, 'success' => false, 'response' => "No es posible publicar el mensaje porque el ticket está cerrado."];
            }
        } else {
            $response = ['createdId' => null, 'success' => false, 'response' => "Ha ocurrido un error inesperado."];
        }
    } else {
        $response = ['createdId' => null, 'success' => false, 'response' => "Por favor completa todos los campos requeridos."];
    }
} else {
    $response = ['createdId' => null, 'success' => false, 'response' => "Debes iniciar sesión para realizar esta acción."];
}

echo json_encode($response);
exit;
