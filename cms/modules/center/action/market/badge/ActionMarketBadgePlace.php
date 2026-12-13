<?php
require_once dirname(__DIR__, 5) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['item']) && !empty($_POST['diamants'])) {
        $badgeCode = $_POST['item'];
        $diamonds = $_POST['diamants'];
        $time = time();

        $sql = "
            SELECT ub.id
            FROM users_badges ub
            WHERE ub.badge_code = :badge_code 
            AND ub.user_id = :user_id
            AND EXISTS (
                SELECT 1
                FROM habboworld_economy_badges eb
                WHERE eb.badge_code = ub.badge_code
            )
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':badge_code' => $badgeCode,
            ':user_id' => $userSID
        ]);

        $badge = $stmt->fetchColumn();

        if ($badge) {
            if (strlen($_POST['diamants']) >= 1 && strlen($_POST['diamants']) <= 99999999999) {

                $sqlBadgeDelete = "DELETE FROM users_badges WHERE id = :id";
                $stmtBadgeDelete = $pdo->prepare($sqlBadgeDelete);
                $stmtBadgeDelete->execute([
                    ':id' => $badge
                ]);

                $sqlMarketInsert = "
                    INSERT INTO habboworld_marketplace (user_id, type, type_id, quantity, cost_points, created_at) 
                    VALUES (:user_id, :type, :type_id, :quantity, :cost_points, :created_at)
                ";
                $stmtMarketInsert = $pdo->prepare($sqlMarketInsert);
                $stmtMarketInsert->execute([
                    ':user_id' => $userSID,
                    'type' => "badge",
                    'type_id' => $badgeCode,
                    ':quantity' => 1,
                    ':cost_points' => $diamonds,
                    ':created_at' => $time
                ]);

                $centerManager->addHistory($userSID, 'badges', 'Placement au marché du badge ' . $badgeCode);

                $response = [
                    'type' => "success",
                    'message' => "Félicitations ! Le badge a bien été placé au marché. Tu peux visualiser tes ventes en cliquant sur 'mes ventes'."
                ];
            } else {
                $response = [
                    'type' => "error",
                    'message' => "Le prix doit être compris entre minimum 1 et 999999 diamants maximum."
                ];
            }
        } else {
            $response = [
                'type' => "error",
                'message' => "Oops ! Il y a eu un petit problème... Pas de panique, actualise le Center et recommence."
            ];
        }
    } else {
        $response = [
            'type' => "error",
            'message' => "Oops ! Il y a eu un petit problème... Pas de panique, actualise le Center et recommence."
        ];
    }
} else {
    $response = [
        'type' => "error",
        'message' => "Tu dois être connecté sur ton compte pour effectuer cela."
    ];
}

echo json_encode($response);
exit;
