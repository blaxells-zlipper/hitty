<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
header('Content-Type: application/json');

$winRares = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['id'])) {
        $id = $_POST['id'];
        $sql = "SELECT * FROM habboworld_coffers WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $coffers = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($coffers && $coffers['quantity'] > 0) {
            if ($userManager->getUserCurrency($userSID, '12') >= $coffers['citycashs']) {
                $userManager->updateCurrency($userSID, "12", $coffers['citycashs'], false);
                $gains = json_decode($coffers['gains'], true);
                if (!empty($gains) && isset($gains[0]['items'])) {
                    $winRares = [];
                    foreach ($gains[0]['items'] as $item) {
                        if (isset($item['item_id'])) {
                            $rareName = str_replace(['.', '-', '*'], ['_', '_', '_'], $centerManager->getItemName($item['item_id'], 'item_name')) ?? '...';

                            if ($rareName) {
                                $winRares[] = "https://cdm.habboworld.be/dcr/hof_furni/icon/" . $rareName . "_icon.png";
                            }

                            $stmtInsertItem = $pdo->prepare("INSERT INTO items (user_id, item_id) VALUES (:user_id, :item_id)");
                            $stmtInsertItem->execute([
                                'user_id' => $userSID,
                                'item_id' => $item['item_id']
                            ]);
                        }
                    }
                    $response['rares'] = json_encode($winRares);
                }
                $centerManager->addHistory($userSID, 'coffer', $coffers['title']);
                $centerManager->addHistory($userSID, 'coffer', 'Gains reçus dans un coffre acheté en boutique');
                $winDiamants = isset($gains['diamonds']) ? $gains['diamonds'] : 0;
                $winDuckets = isset($gains['duckets']) ? $gains['duckets'] : 0;
                $response = [
                    'carresse' => $userManager->getUserSettingColumn($userSID, 'daily_pet_respect_points'),
                    'diamants' => $userManager->getUserCurrency($userSID, '5'),
                    'duckets' => $userManager->getUserCurrency($userSID, '0'),
                    'error' => false,
                    'jetons' => $userManager->getUserCurrency($userSID, '12'),
                    'message' => "Le contenu du coffre est maintenant disponible sur votre compte.",
                    'rares' => $response['rares'],
                    'respects' => $userManager->getUserSettingColumn($userSID, 'daily_respect_points'),
                    'windiamants' => $winDiamants,
                    'winduckets' => $winDuckets,
                    'winwins' => $userManager->getUserSettingColumn($userSID, 'achievement_score')
                ];

                $sqlUpdateQuantity = "UPDATE habboworld_coffers SET quantity = quantity - 1 WHERE id = :id";
                $stmtUpdate = $pdo->prepare($sqlUpdateQuantity);
                $stmtUpdate->execute(['id' => $id]);
            } else {
                $response = [
                    'carresse' => $userManager->getUserSettingColumn($userSID, 'daily_pet_respect_points'),
                    'diamants' => $userManager->getUserCurrency($userSID, '5'),
                    'duckets' => $userManager->getUserCurrency($userSID, '0'),
                    'error' => true,
                    'jetons' => $userManager->getUserCurrency($userSID, '12'),
                    'message' => "Vous n'avez pas assez de CityCash's.",
                    'rares' => $winRares,
                    'respects' => $userManager->getUserSettingColumn($userSID, 'daily_respect_points'),
                    'windiamants' => 0,
                    'winduckets' => 0,
                    'winwins' => $userManager->getUserSettingColumn($userSID, 'achievement_score')
                ];
            }
        } else {
            $response = [
                'carresse' => $userManager->getUserSettingColumn($userSID, 'daily_pet_respect_points'),
                'diamants' => $userManager->getUserCurrency($userSID, '5'),
                'duckets' => $userManager->getUserCurrency($userSID, '0'),
                'error' => true,
                'jetons' => $userManager->getUserCurrency($userSID, '12'),
                'message' => "Le coffre n'est plus disponible.",
                'rares' => $winRares,
                'respects' => $userManager->getUserSettingColumn($userSID, 'daily_respect_points'),
                'windiamants' => 0,
                'winduckets' => 0,
                'winwins' => $userManager->getUserSettingColumn($userSID, 'achievement_score')
            ];
        }
    } else {
        $response = [
            'carresse' => $userManager->getUserSettingColumn($userSID, 'daily_pet_respect_points'),
            'diamants' => $userManager->getUserCurrency($userSID, '5'),
            'duckets' => $userManager->getUserCurrency($userSID, '0'),
            'error' => true,
            'jetons' => $userManager->getUserCurrency($userSID, '12'),
            'message' => "Une erreur est survenue.",
            'rares' => $winRares,
            'respects' => $userManager->getUserSettingColumn($userSID, 'daily_respect_points'),
            'windiamants' => 0,
            'winduckets' => 0,
            'winwins' => $userManager->getUserSettingColumn($userSID, 'achievement_score')
        ];
    }
} else {
    $response = [
        'carresse' => 0,
        'diamants' => 0,
        'duckets' => 0,
        'error' => true,
        'jetons' => 0,
        'message' => "Tu dois être connecté sur ton compte pour effectuer cela.",
        'rares' => $winRares,
        'respects' => 0,
        'windiamants' => 0,
        'winduckets' => 0,
        'winwins' => 0
    ];
}

echo json_encode($response);
exit;
