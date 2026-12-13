<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['type']) && !empty($_POST['title']) && !empty($_POST['category']) && !empty($_POST['message'])) {
        $type = $_POST['type'];
        $title = $_POST['title'];
        $category = $_POST['category'];
        $message = $_POST['message'];
        $url = $contextManager->generateSeoUrl($title);
        if ($type === "new") {
            $sql = "INSERT INTO habboworld_supports (user_id, category_id, title, update_at) VALUES (:user_id, :category_id, :title, :update_at)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'user_id' => $userSID,
                'category_id' => $category,
                'title' => $title,
                'update_at' => time()
            ]);

            $id = $database->getLastInsertId();

            $sql = "INSERT INTO habboworld_support_comments (support_id, user_id, body, created_at) VALUES (:support_id, :user_id, :body, :created_at)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'support_id' => $id,
                'user_id' => $userSID,
                'body' => $message,
                'created_at' => time()
            ]);

            $response = ['success' => true, 'link' => "$id-$url", 'response' => null];
        } elseif ($type === "edit") {
            if (!empty($_POST['id'])) {
                $id = $_POST['id'];
                $sql = "SELECT * FROM habboworld_supports WHERE id = :id AND user_id = :user_id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'id' => $id,
                    'user_id' => $userSID
                ]);
                $forums = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($forums) {
                    $sql = "UPDATE habboworld_supports SET title = :title, category_id = :category_id, update_at = :update_at WHERE id = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        'title' => $title,
                        'category_id' => $category,
                        'update_at' => time(),
                        'id' => $id
                    ]);

                    $sql = "UPDATE habboworld_support_comments SET body = :body, user_id_edit = :user_id_edit, edit_at = :edit_at WHERE support_id = :support_id AND user_id = :user_id ORDER BY id LIMIT 1";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        'body' => $message,
                        'user_id_edit' => $userSID,
                        'edit_at' => time(),
                        'support_id' => $id,
                        'user_id' => $userSID,
                    ]);
                    $response = ['success' => true, 'link' => "$id-$url", 'response' => null];
                } else {
                    $response = ['success' => false, 'link' => null, 'response' => "Ha ocurrido un error inesperado."];
                }
            } else {
                $response = ['success' => false, 'link' => null, 'response' => "Ha ocurrido un error inesperado."];
            }
        } else {
            $response = ['success' => false, 'link' => null, 'response' => "Ha ocurrido un error inesperado."];
        }
    } else {
        $response = ['success' => false, 'link' => null, 'response' => "Por favor completa todos los campos requeridos."];
    }
} else {
    $response = ['success' => false, 'link' => null, 'response' => "Debes iniciar sesión para realizar esta acción."];
}

echo json_encode($response);
exit;
