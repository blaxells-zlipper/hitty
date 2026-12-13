<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['type']) && !empty($_POST['threadId']) && !empty($_POST['message'])) {
        $type = $_POST['type'];
        $threadId = $_POST['threadId'];
        $message = $_POST['message'];

        // Vérification du dernier message
        $sql = "SELECT created_at FROM habboworld_forum_comments WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 1";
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

        $sql = "SELECT * FROM habboworld_forums WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $threadId]);
        $forums = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($forums) {
            if ($forums['is_close'] == 0 && $forums['is_draft'] == 0) {
                $url = $contextManager->generateSeoUrl($forums['title']);
                if ($type === "create") {
                    $sql = "UPDATE habboworld_forums SET update_at = :update_at WHERE id = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        'update_at' => time(),
                        'id' => $threadId
                    ]);
                    $sql = "INSERT INTO habboworld_forum_comments (forum_id, user_id, body, created_at) VALUES (:forum_id, :user_id, :body, :created_at)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        'forum_id' => $threadId,
                        'user_id' => $userSID,
                        'body' => $message,
                        'created_at' => time()
                    ]);
                    $id = $database->getLastInsertId();
                    preg_match_all('/@([a-zA-Z0-9_]+)/', $message, $mentions);
                    $mentionedUsers = [];

                    if (!empty($mentions[1])) {
                        foreach ($mentions[1] as $mentionedUser) {
                            if (in_array($mentionedUser, $mentionedUsers)) {
                                continue;
                            }

                            $mentionedUsers[] = $mentionedUser;

                            $sql = "SELECT id FROM users WHERE username = :username LIMIT 1";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute(['username' => $mentionedUser]);
                            $user = $stmt->fetch(PDO::FETCH_COLUMN);

                            if ($user) {
                                $userManager->sendNotification(
                                    $user,
                                    'Foro',
                                    'Te han mencionado en el foro:',
                                    'Has sido mencionado por <a href=\'/profil/' . $userManager->getUserColumn($userSID, 'username') . '\'><b>' . $userManager->getUserColumn($userSID, 'username') . '</b></a> en el tema: <i> ' . substr($forums['title'], 0, 20) . "..." . ' </i><br><br><b><a style=\'color:rgb(0,148,208);\' href=\'/forum/' . $threadId . '-' . $url . '\'>> Haz clic aquí para ver el tema</a></b>'
                                );
                            }
                        }
                    }
                    $response = ['createdId' => $id, 'success' => true, 'response' => null];
                } elseif ($type === "edit") {
                    if (!empty($_POST['postId'])) {
                        $postId = $_POST['postId'];
                        $sql = "SELECT * FROM habboworld_forum_comments WHERE id = :id AND user_id = :user_id";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([
                            'id' => $postId,
                            'user_id' => $userSID
                        ]);
                        $comments = $stmt->fetch(PDO::FETCH_ASSOC);
                        if ($comments) {
                            $sql = "UPDATE habboworld_forum_comments SET body = :body, user_id_edit = :user_id_edit, edit_at = :edit_at WHERE id = :id";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([
                                'body' => $message,
                                'user_id_edit' => $userSID,
                                'edit_at' => time(),
                                'id' => $postId
                            ]);
                            $id = $postId;
                            preg_match_all('/@([a-zA-Z0-9_]+)/', $message, $mentions);
                            $mentionedUsers = [];

                            if (!empty($mentions[1])) {
                                foreach ($mentions[1] as $mentionedUser) {
                                    if (in_array($mentionedUser, $mentionedUsers)) {
                                        continue;
                                    }

                                    $mentionedUsers[] = $mentionedUser;

                                    $sql = "SELECT id FROM users WHERE username = :username LIMIT 1";
                                    $stmt = $pdo->prepare($sql);
                                    $stmt->execute(['username' => $mentionedUser]);
                                    $user = $stmt->fetch(PDO::FETCH_COLUMN);

                                    if ($user) {
                                        $userManager->sendNotification(
                                            $user,
                                            'Foro',
                                            'Te han mencionado en el foro:',
                                            'Has sido mencionado por <a href=\'/profil/' . $userManager->getUserColumn($userSID, 'username') . '\'><b>' . $userManager->getUserColumn($userSID, 'username') . '</b></a> en el tema: <i> ' . substr($forums['title'], 0, 20) . "..." . ' </i><br><br><b><a style=\'color:rgb(0,148,208);\' href=\'/forum/' . $threadId . '-' . $url . '\'>> Haz clic aquí para ver el tema</a></b>'
                                        );
                                    }
                                }
                            }
                            $response = ['createdId' => $id, 'success' => true, 'response' => null];
                        } else {
                            $response = ['createdId' => null, 'success' => false, 'response' => "Ha ocurrido un error."];
                        }
                    } else {
                        $response = ['createdId' => null, 'success' => false, 'response' => "Ha ocurrido un error."];
                    }
                } else {
                    $response = ['createdId' => null, 'success' => false, 'response' => "Ha ocurrido un error."];
                }
            } else {
                $response = ['createdId' => null, 'success' => false, 'response' => "No es posible publicar tu mensaje en este tema."];
            }
        } else {
            $response = ['createdId' => null, 'success' => false, 'response' => "Ha ocurrido un error."];
        }
    } else {
        $response = ['createdId' => null, 'success' => false, 'response' => "Por favor, completa todos los campos."];
    }
} else {
    $response = ['createdId' => null, 'success' => false, 'response' => "Debes iniciar sesión para realizar esta acción."];
}

echo json_encode($response);
exit;
