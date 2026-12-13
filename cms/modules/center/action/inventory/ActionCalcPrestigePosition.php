<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';

if ($userManager->checkSessionPlayerId()) {
    $today = date("Y-m-d");

    $sql = "
        SELECT 
            COUNT(*) + 1 AS `rank`
        FROM 
            habboworld_richess
        WHERE 
            heritage > (
                SELECT 
                    heritage 
                FROM 
                    habboworld_richess 
                WHERE 
                    user_id = :user_id 
                    AND DATE(created_at) = :today
            )
        AND DATE(created_at) = :today2
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'user_id' => $userSID,
        'today' => $today,
        'today2' => $today
    ]);

    $position = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($position && isset($position['rank'])) {
        echo (int)$position['rank'];
    } else {
        echo "...";
    }
}
