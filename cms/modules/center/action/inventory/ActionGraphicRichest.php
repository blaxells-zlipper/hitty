<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    $sql = "
    SELECT 
        created_at,
        diamonds,
        heritage,
        rares,
        badges
    FROM 
        habboworld_richess
    WHERE 
        user_id = :user_id
    ORDER BY 
        created_at DESC
";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['user_id' => $userSID]);

    $response = ["data" => true, "result" => []];

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $formattedDate = date("d-m-Y", strtotime($row['created_at']));
        $response['result'][] = json_encode([
            'date' => $formattedDate,
            'diamants' => $row['diamonds'],
            'patrimoine' => $row['heritage'],
            'classiques' => $row['rares'],
            'badges' => $row['badges']
        ]);
    }
}

echo json_encode($response);
exit;
