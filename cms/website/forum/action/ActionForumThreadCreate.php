<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['type']) && !empty($_POST['title']) && !empty($_POST['category']) && !empty($_POST['message']) && $_POST['draft'] != "") {
        $type = $_POST['type'];
        $title = $_POST['title'];
        $category = $_POST['category'];
        $message = $_POST['message'];
        $draft = $_POST['draft'];
        $sql = "SELECT * FROM habboworld_forum_categories WHERE id = :id AND min_rank <= :min_rank";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $category, 'min_rank' => $userManager->getUserColumn($userSID, 'rank')]);
        $categories = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($categories) {
            $url = $contextManager->generateSeoUrl($title);
            if ($draft == 1) {
                $sql = "INSERT INTO habboworld_forums (user_id, category_id, title, is_draft, update_at) VALUES (:user_id, :category_id, :title, :is_draft, :update_at)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'user_id' => $userSID,
                    'category_id' => $category,
                    'title' => $title,
                    'is_draft' => "1",
                    'update_at' => time()
                ]);

                $threadId = $database->getLastInsertId();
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
                                'Has sido mencionado por <a href=\'/profil/' . $userManager->getUserColumn($userSID, 'username') . '\'><b>' . $userManager->getUserColumn($userSID, 'username') . '</b></a> en el tema: <i> ' . substr($title, 0, 20) . "..." . ' </i><br><br><b><a style=\'color:rgb(0,148,208);\' href=\'/forum/' . $threadId . '-' . $url . '\'>> Haz clic aquí para ver el tema</a></b>'
                            );
                        }
                    }
                }

                $sql = "INSERT INTO habboworld_forum_comments (forum_id, user_id, body, created_at) VALUES (:forum_id, :user_id, :body, :created_at)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'forum_id' => $threadId,
                    'user_id' => $userSID,
                    'body' => $message,
                    'created_at' => time()
                ]);

                $response = ['success' => true, 'link' => "$threadId-$url", 'response' => null];
            } elseif ($type === "new") {
                $sql = "INSERT INTO habboworld_forums (user_id, category_id, title, update_at) VALUES (:user_id, :category_id, :title, :update_at)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'user_id' => $userSID,
                    'category_id' => $category,
                    'title' => $title,
                    'update_at' => time()
                ]);

                $threadId = $database->getLastInsertId();

                $sql = "INSERT INTO habboworld_forum_comments (forum_id, user_id, body, created_at) VALUES (:forum_id, :user_id, :body, :created_at)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'forum_id' => $threadId,
                    'user_id' => $userSID,
                    'body' => $message,
                    'created_at' => time()
                ]);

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
                                'Has sido mencionado por <a href=\'/profil/' . $userManager->getUserColumn($userSID, 'username') . '\'><b>' . $userManager->getUserColumn($userSID, 'username') . '</b></a> en el tema: <i> ' . substr($title, 0, 20) . "..." . ' </i><br><br><b><a style=\'color:rgb(0,148,208);\' href=\'/forum/' . $threadId . '-' . $url . '\'>> Haz clic aquí para ver el tema</a></b>'
                            );
                        }
                    }
                }

                $response = ['success' => true, 'link' => "$threadId-$url", 'response' => null];
            } elseif ($type === "edit") {
                if (!empty($_POST['id'])) {
                    $threadId = $_POST['id'];
                    $sql = "SELECT * FROM habboworld_forums WHERE id = :id AND user_id = :user_id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        'id' => $threadId,
                        'user_id' => $userSID
                    ]);
                    $forums = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($forums) {
                        $sql = "UPDATE habboworld_forums SET title = :title, category_id = :category_id, update_at = :update_at, is_draft = :is_draft WHERE id = :id";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([
                            'title' => $title,
                            'category_id' => $category,
                            'update_at' => time(),
                            'is_draft' => "0",
                            'id' => $threadId
                        ]);

                        $sql = "UPDATE habboworld_forum_comments SET body = :body, user_id_edit = :user_id_edit, edit_at = :edit_at WHERE forum_id = :forum_id AND user_id = :user_id ORDER BY id LIMIT 1";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([
                            'body' => $message,
                            'user_id_edit' => $userSID,
                            'edit_at' => time(),
                            'forum_id' => $threadId,
                            'user_id' => $userSID,
                        ]);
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
                                        'Has sido mencionado por <a href=\'/profil/' . $userManager->getUserColumn($userSID, 'username') . '\'><b>' . $userManager->getUserColumn($userSID, 'username') . '</b></a> en el tema: <i> ' . substr($title, 0, 20) . "..." . ' </i><br><br><b><a style=\'color:rgb(0,148,208);\' href=\'/forum/' . $threadId . '-' . $url . '\'>> Haz clic aquí para ver el tema</a></b>'
                                    );
                                }
                            }
                        }
                        $response = ['success' => true, 'link' => "$threadId-$url", 'response' => null];
                    } else {
                        $response = ['success' => false, 'link' => null, 'response' => "Ha ocurrido un error."];
                    }
                } else {
                    $response = ['success' => false, 'link' => null, 'response' => "Ha ocurrido un error."];
                }
            } else {
                $response = ['success' => false, 'link' => null, 'response' => "Ha ocurrido un error."];
            }
        } else {
            $response = ['success' => false, 'link' => null, 'response' => "Ha ocurrido un error."];
        }
    } else {
        $response = ['success' => false, 'link' => null, 'response' => "Por favor, completa todos los campos."];
    }
} else {
    $response = ['success' => false, 'link' => null, 'response' => "Debes iniciar sesión para realizar esta acción."];
}

echo json_encode($response);
exit;
