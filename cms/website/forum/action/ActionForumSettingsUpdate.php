<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = ['type' => 'error', 'message' => 'Acceso no autorizado.'];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['action'])) {
        $action = $_POST['action'];
        if (preg_match('/^categories_id\.(\d+)$/', $action, $m)) {
            $categoryId = (int)$m[1];
            $catStr = (string)$categoryId;
            
            // Fetch current hidden categories
            $stmt = $pdo->prepare("SELECT forum_hidden_categories FROM habboworld_users WHERE user_id = :user_id");
            $stmt->execute(['user_id' => $userSID]);
            $currentHidden = (string)$stmt->fetchColumn();
            
            $hiddenList = array_values(array_filter(explode(',', $currentHidden), function($v) {
                return trim($v) !== '';
            }));
            
            // Check if explicit target_state was sent (1 = enabled/visible, 0 = disabled/hidden)
            if (isset($_POST['target_state'])) {
                $targetState = (int)$_POST['target_state'];
                if ($targetState === 1) {
                    // Enable: remove from hidden list
                    $hiddenList = array_values(array_diff($hiddenList, [$catStr]));
                    $state = 1;
                } else {
                    // Disable: add to hidden list
                    if (!in_array($catStr, $hiddenList)) {
                        $hiddenList[] = $catStr;
                    }
                    $state = 0;
                }
            } else {
                // Toggle fallback
                if (in_array($catStr, $hiddenList)) {
                    $hiddenList = array_values(array_diff($hiddenList, [$catStr]));
                    $state = 1;
                } else {
                    $hiddenList[] = $catStr;
                    $state = 0;
                }
            }
            
            $newHidden = implode(',', array_values(array_unique($hiddenList)));
            $stmtUpdate = $pdo->prepare("UPDATE habboworld_users SET forum_hidden_categories = :val WHERE user_id = :user_id");
            $stmtUpdate->execute([
                'val' => $newHidden,
                'user_id' => $userSID
            ]);
            
            $response = [
                'type' => 'ok',
                'state' => $state,
                'message' => 'Ajuste actualizado con éxito.'
            ];
        } else {
            $response = ['type' => 'error', 'message' => 'Acción no válida.'];
        }
    } else {
        $response = ['type' => 'error', 'message' => 'Parámetros incompletos.'];
    }
}

echo json_encode($response);
exit;