<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['id'])) {
        $id = $_POST['id'];
        $sql = "SELECT * FROM habboworld_badges WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $badges = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($badges) {
            if ($userManager->getUserCurrency($userSID, '5') >= $badges['diamonds']) {
                if ($badges['quantity'] >= 1) {
                    $badgeArray = json_decode($badges['badges'], true);

                    if (isset($badgeArray[0]['badges']) && is_array($badgeArray[0]['badges'])) {
                        $existingBadges = [];
                        $sql = "SELECT badge_code FROM users_badges WHERE user_id = :user_id";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute(['user_id' => $userSID]);
                        $userBadges = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($userBadges as $userBadge) {
                            $existingBadges[] = $userBadge['badge_code'];
                        }

                        $newBadges = [];
                        foreach ($badgeArray[0]['badges'] as $badgeItem) {
                            if (isset($badgeItem['badge_code']) && $badgeItem['badge_code'] !== null && !in_array($badgeItem['badge_code'], $existingBadges)) {
                                $newBadges[] = $badgeItem['badge_code'];
                            }
                        }

                        if (count($newBadges) > 0) {
                            $centerManager->addHistory($userSID, 'badges', 'Achat de ' . count($newBadges) . ' badge(s)');
                            $userManager->updateCurrency($userSID, '5', $badges['diamonds'], false);

                            foreach ($newBadges as $badgeCode) {
                                $insertSql = "INSERT INTO users_badges (user_id, badge_code) VALUES (:user_id, :badge_code)";
                                $insertStmt = $pdo->prepare($insertSql);
                                $insertStmt->execute([
                                    'user_id' => $userSID,
                                    'badge_code' => $badgeCode
                                ]);
                            }

                            $badges['quantity'] -= 1;
                            $updateSql = "UPDATE habboworld_badges SET quantity = :quantity WHERE id = :id";
                            $updateStmt = $pdo->prepare($updateSql);
                            $updateStmt->execute(['quantity' => $badges['quantity'], 'id' => $id]);

                            $response = [
                                'error' => false,
                                'diamants' => $userManager->getUserCurrency($userSID, '5'),
                                'jetons' => $userManager->getUserCurrency($userSID, '12'),
                                'message' => "Badges achetés avec succès."
                            ];
                        } else {
                            $response = [
                                'error' => true,
                                'diamants' => $userManager->getUserCurrency($userSID, '5'),
                                'jetons' => $userManager->getUserCurrency($userSID, '12'),
                                'message' => "Vous possédez déjà tous les badges."
                            ];
                        }
                    } else {
                        $response = [
                            'error' => true,
                            'diamants' => $userManager->getUserCurrency($userSID, '5'),
                            'jetons' => $userManager->getUserCurrency($userSID, '12'),
                            'message' => "Les badges sont mal formatés ou inexistants."
                        ];
                    }
                } else {
                    $response = [
                        'error' => true,
                        'diamants' => $userManager->getUserCurrency($userSID, '5'),
                        'jetons' => $userManager->getUserCurrency($userSID, '12'),
                        'message' => "L'offre est malheureusement en rupture de stock."
                    ];
                }
            } else {
                $response = [
                    'error' => true,
                    'diamants' => $userManager->getUserCurrency($userSID, '5'),
                    'jetons' => $userManager->getUserCurrency($userSID, '12'),
                    'message' => "Vous n'avez pas assez de Diamants."
                ];
            }
        } else {
            $response = [
                'error' => true,
                'diamants' => $userManager->getUserCurrency($userSID, '5'),
                'jetons' => $userManager->getUserCurrency($userSID, '12'),
                'message' => "Une erreur est survenue."
            ];
        }
    } else {
        $response = [
            'error' => true,
            'diamants' => $userManager->getUserCurrency($userSID, '5'),
            'jetons' => $userManager->getUserCurrency($userSID, '12'),
            'message' => "Une erreur est survenue."
        ];
    }
} else {
    $response = [
        'error' => true,
        'diamants' => null,
        'jetons' => null,
        'message' => "Tu dois être connecté sur ton compte pour effectuer cela."
    ];
}

echo json_encode($response);
exit;
