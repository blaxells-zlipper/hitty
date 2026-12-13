<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$results = [];
$reactions = [];
$response = ['reponse' => []];

if (!empty($_POST['postId']) && !empty($_POST['reactionType'])) {
    $postId = $_POST['postId'];
    $reactionType = $_POST['reactionType'];
    $sql = "SELECT type_id, user_id FROM habboworld_reactions WHERE post_id = :post_id AND type = :type";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'post_id' => $postId,
        'type' => "forum"
    ]);

    $results = $stmt->fetchAll();

    $response = [];

    if ($results) {
        $reactions = [];

        foreach ($results as $row) {
            $reactionType = $securityManager->sanitize($row['type_id']);
            $userId = $row['user_id'];

            $username = $userManager->getUserColumn($userId, 'username');
            $figure = $userManager->getUserColumn($userId, 'look');

            if (!isset($reactions[$reactionType])) {
                $reactions[$reactionType] = [
                    'type' => $reactionType,
                    'reaction_count' => 0,
                    'users' => []
                ];
            }

            $existingUsers = array_column($reactions[$reactionType]['users'], 'username');
            if (!in_array($username, $existingUsers)) {
                $reactions[$reactionType]['users'][] = [
                    'username' => $username,
                    'figure' => $figure
                ];
                $reactions[$reactionType]['reaction_count']++;
            }
        }

        foreach ($reactions as $reactionType => $reactionData) {
            $usersJson = array_map(function ($user) {
                return json_encode($user);
            }, $reactionData['users']);

            $response['reponse'][] = [
                'type' => $reactionData['type'],
                'reaction_count' => $reactionData['reaction_count'],
                'users' => "[" . implode(",", $usersJson) . "]"
            ];
        }
    } else {
        $response = ['reponse' => []];
    }
} else {
    $response = ['reponse' => []];
}

echo json_encode($response);
exit;
