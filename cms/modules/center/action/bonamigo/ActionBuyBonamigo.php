<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['monnaie'])) {
        $monnaie = $_POST['monnaie'];

        if ($monnaie === "citycashs") {
            if ($userManager->getUserCurrency($userSID, '12') <= 29) {
                $response = ['error' => true, 'id' => null, 'message' => "Vous n'avez pas assez de CityCash's.", 'type' => $securityManager->sanitize($monnaie)];
            } else {
                $userManager->updateCurrency($userSID, "12", "29", false);
            }
        } else {
            if ($userManager->getUserCurrency($userSID, '5') <= 3500) {
                $response = ['error' => true, 'id' => null, 'message' => "Vous n'avez pas assez de Diamants.", 'type' => $securityManager->sanitize($monnaie)];
            } else {
                $userManager->updateCurrency($userSID, "5", "3500", false);
            }
        }

        if (empty($response)) {
            $centerManager->addHistory($userSID, 'bonamigo', 'Ticket Bonamigo');

            $stmtRandom = $pdo->prepare("SELECT `values` FROM habboworld_bonamigo");
            $stmtRandom->execute();
            $bonamigoValues = $stmtRandom->fetchAll(PDO::FETCH_COLUMN);

            $gainsAvailable = [];
            $loseOption = null;

            foreach ($bonamigoValues as $jsonString) {
                $decoded = json_decode($jsonString, true);
                if (!empty($decoded['gains'])) {
                    foreach ($decoded['gains'] as $gain) {
                        if (isset($gain['id'])) {
                            if (isset($gain['lose']) && $gain['lose'] === true) {
                                $loseOption = $gain;
                                continue;
                            }

                            $itemId = $gain['item_id'] ?? null;
                            if ($itemId) {
                                $sqlItem = "SELECT COUNT(*) FROM items WHERE item_id = :itemId";
                                $stmtItemCount = $pdo->prepare($sqlItem);
                                $stmtItemCount->execute(['itemId' => $itemId]);
                                $itemCount = $stmtItemCount->fetchColumn();

                                $sqlLimited = "SELECT limited_stack FROM catalog_items WHERE item_ids = :itemIds";
                                $stmtLimitedStack = $pdo->prepare($sqlLimited);
                                $stmtLimitedStack->execute(['itemIds' => $itemId]);
                                $limitedStack = $stmtLimitedStack->fetchColumn();

                                if ($limitedStack > 0 && $itemCount >= $limitedStack) {
                                    continue;
                                }
                            }

                            $gainsAvailable[] = $gain;
                        }
                    }
                }
            }

            $stmtHistory = $pdo->prepare("SELECT gain_id FROM habboworld_bonamigo_logs WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 3");
            $stmtHistory->execute(['user_id' => $userSID]);
            $recentGains = $stmtHistory->fetchAll(PDO::FETCH_COLUMN);

            $filteredGains = array_filter($gainsAvailable, function ($gain) use ($recentGains) {
                return !in_array($gain['id'], $recentGains);
            });

            $finalGainsPool = !empty($filteredGains) ? $filteredGains : $gainsAvailable;

            $randomChance = rand(1, 3);
            if ($randomChance === 1 && $loseOption) {
                $selectedGain = $loseOption;
            } else {
                $weightedGains = [];
                foreach ($finalGainsPool as $gain) {
                    $luck = $gain['luck'] ?? 1;
                    $weight = 5 / $luck;
                    for ($i = 0; $i < $weight * 10; $i++) {
                        $weightedGains[] = $gain;
                    }
                }
                $selectedGain = $weightedGains[array_rand($weightedGains)];
            }

            $stmtInsert = $pdo->prepare("INSERT INTO habboworld_bonamigo_logs (user_id, gain_id, created_at) VALUES (:user_id, :gain_id, :created_at)");
            $stmtInsert->execute([
                'user_id' => $userSID,
                'gain_id' => $selectedGain['id'],
                'created_at' => time()
            ]);

            if (isset($selectedGain['item_id'])) {
                $stmtItemInsert = $pdo->prepare("INSERT INTO items (user_id, item_id) VALUES (:user_id, :item_id)");
                $stmtItemInsert->execute([
                    'user_id' => $securityManager->sanitize($userSID),
                    'item_id' => $securityManager->sanitize($selectedGain['item_id'])
                ]);
            } elseif (isset($selectedGain['diamonds'])) {
                $userManager->updateCurrency($userSID, '5', $securityManager->sanitize($selectedGain['diamonds']), true);
            } elseif (isset($selectedGain['citycashs'])) {
                $userManager->updateCurrency($userSID, '12', $securityManager->sanitize($selectedGain['citycashs']), true);
            }

            $response = ['id' => $selectedGain['id']];
        }
    } else {
        $response = ['error' => true, 'id' => null, 'message' => "Une erreur est survenue.", 'type' => null];
    }
} else {
    $response = ['error' => true, 'id' => null, 'message' => "Tu dois être connecté sur ton compte pour effectuer cela.", 'type' => null];
}

echo json_encode($response);
exit;
