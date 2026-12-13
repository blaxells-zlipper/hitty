<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['description']) && !empty($_POST['titre']) && !empty($_POST['fond']) && !empty($_POST['look']) && !empty($_POST['direction'])) {
        $description = $_POST['description'];
        $titre = $_POST['titre'];
        $fond = $_POST['fond'];
        $direction = $_POST['direction'];

        if ($userManager->getUserCurrency($userSID, '12') >= 100) {
            $lookUrl = $_POST['look'];
            $newFond = $_POST['fond'];

            $lookUrl = preg_replace('/(&|\?)fond=\d+/', '$1fond=' . $newFond, $lookUrl);
            $imageUrl = $lookUrl;

            $imageData = file_get_contents($imageUrl);

            if ($imageData === false) {
                echo json_encode(['error' => true, 'message' => 'Erreur lors de la récupération de l\'image.']);
                exit;
            }

            $image = imagecreatefromstring($imageData);

            if ($image === false) {
                echo json_encode(['error' => true, 'message' => 'Impossible de créer l\'image à partir des données récupérées.']);
                exit;
            }

            $badgeName = "badge_" . uniqid();
            $outputPath = dirname(__DIR__, 4) . '/uploads/badges/' . $badgeName . '.gif';

            if (imagegif($image, $outputPath)) {
                $insertSql = "INSERT INTO habboworld_bp_attempts (user_id, badge_code, title, snippet, created_at) VALUES (:user_id, :badge_code, :title, :snippet, :created_at)";
                $insertStmt = $pdo->prepare($insertSql);
                $insertStmt->execute([
                    'user_id' => $userSID,
                    'badge_code' => $badgeName,
                    'title' => $titre,
                    'snippet' => $description,
                    'created_at' => time()
                ]);
                imagedestroy($image);
                $centerManager->addHistory($userSID, 'badges', "Achat d'un badge perso au center");
                $response = [
                    'error' => false,
                    'message' => "Votre demande de badge est en cours de vérification."
                ];
            } else {
                $response = [
                    'error' => true,
                    'message' => "Erreur."
                ];
            }
        } else {
            $response = [
                'error' => true,
                'message' => "Vous n'avez pas assez de CityCash's."
            ];
        }
    } else {
        $response = [
            'error' => true,
            'message' => "Merci de remplir tous les champs."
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
