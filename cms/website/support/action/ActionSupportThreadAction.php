<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['type']) && !empty($_POST['threadId'])) {
        $type = $_POST['type'];
        $threadId = $_POST['threadId'];

        if ($type === "close") {
            $sql = "SELECT * FROM habboworld_supports WHERE id = :id AND user_id = :user_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'id' => $threadId,
                'user_id' => $userSID
            ]);
            $supports = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($supports) {

                $isOpen = ($supports['is_close'] == 0) ? "1" : "0";

                $sql = "UPDATE habboworld_supports SET is_close = :is_close WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'is_close' => $isOpen,
                    'id' => $threadId
                ]);

                $response = ['response' => $securityManager->sanitize($isOpen), 'success' => true];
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
