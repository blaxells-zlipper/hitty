<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if ($userManager->getUserCurrency($userSID, '12') >= 145) {

        $userManager->updateSettings($userSID, 'max_rooms', "250");

        if ($userManager->getUserColumn($userSID, 'rank') <= 2) {
            $userManager->updateUser($userSID, 'rank', "2");
        }

        $userManager->updateCurrency($userSID, '12', '145', false);

        $sql = "SELECT * FROM habboworld_cityclub WHERE user_id = :user_id ORDER BY id DESC LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['user_id' => $userSID]);
        $cityclub = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($cityclub) {
            $sql = "UPDATE habboworld_cityclub SET expire_at = :expire_at WHERE user_id = :user_id LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'expire_at' => strtotime('+1 month', $cityclub['expire_at']),
                'user_id' => $userSID
            ]);
            $type = "renouvellé";
            $centerManager->addHistory($userSID, 'vip', 'Renouvellement de 1 mois au CityClub');
        } else {
            $sql = "INSERT INTO habboworld_cityclub (user_id, created_at, expire_at) VALUES (:user_id, :created_at, :expire_at)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['user_id' => $userSID, 'created_at' => time(), 'expire_at' => strtotime('+1 month')]);
            $type = "souscrit";
            $centerManager->addHistory($userSID, 'vip', 'Abonnement de 1 mois au CityClub');
        }
        $response = [
            'error' => false,
            'message' => "Votre abonnement a bien été {$type}."
        ];
    } else {
        $response = [
            'error' => true,
            'message' => "Vous n'avez pas assez de CityCash's."
        ];
    }
} else {
    $response = [
        'error' => true,
        'message' => "Tu dois être connecté sur ton compte pour effectuer cela."
    ];
}

echo json_encode($response);
exit;
