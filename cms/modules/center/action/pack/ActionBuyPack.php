<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['id'])) {
        $id = $_POST['id'];
        $sql = "SELECT * FROM habboworld_starter_packs WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $packs = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($packs) {
            $requiredDiamonds = !empty($packs['diamonds']) ? $packs['diamonds'] : 0;
            $requiredCityCashs = !empty($packs['citycashs']) ? $packs['citycashs'] : 0;

            if ($requiredDiamonds > 0) {
                $userDiamonds = $userManager->getUserCurrency($userSID, '5');
                if ($userDiamonds < $requiredDiamonds) {
                    $response = ['type' => "error", 'message' => "Vous n'avez pas assez de Diamants."];
                    echo json_encode($response);
                    exit;
                }
            }

            if ($requiredCityCashs > 0) {
                $userCityCashs = $userManager->getUserCurrency($userSID, '12');
                if ($userCityCashs < $requiredCityCashs) {
                    $response = ['type' => "error", 'message' => "Vous n'avez pas assez de CityCash's."];
                    echo json_encode($response);
                    exit;
                }
            }

            if ($requiredDiamonds > 0) {
                $userManager->updateCurrency($userSID, "5", $requiredDiamonds, false);
            }
            if ($requiredCityCashs > 0) {
                $userManager->updateCurrency($userSID, "12", $requiredCityCashs, false);
            }

            // Traitement des rooms
            $sqlRooms = "SELECT * FROM rooms WHERE id = :room_id";
            $stmtRooms = $pdo->prepare($sqlRooms);
            $stmtRooms->execute(['room_id' => $packs['room_id']]);
            $room = $stmtRooms->fetch(PDO::FETCH_ASSOC);

            if ($room) {
                $sqlInsertRoom = "INSERT INTO rooms 
                (owner_id, owner_name, name, description, model, password, state, users, users_max, guild_id, category, score, paper_floor, 
                paper_wall, paper_landscape, thickness_wall, wall_height, thickness_floor, moodlight_data, tags, is_public, is_staff_picked, 
                allow_other_pets, allow_other_pets_eat, allow_walkthrough, allow_hidewall, chat_mode, chat_weight, chat_speed, chat_hearing_distance, 
                chat_protection, override_model, who_can_mute, who_can_kick, who_can_ban, poll_id, roller_speed, promoted, trade_mode, move_diagonally, 
                jukebox_active, hidewired) 
                VALUES 
                (:owner_id, :owner_name, :name, :description, :model, :password, :state, :users, :users_max, :guild_id, :category, :score, :paper_floor, 
                :paper_wall, :paper_landscape, :thickness_wall, :wall_height, :thickness_floor, :moodlight_data, :tags, :is_public, :is_staff_picked, 
                :allow_other_pets, :allow_other_pets_eat, :allow_walkthrough, :allow_hidewall, :chat_mode, :chat_weight, :chat_speed, :chat_hearing_distance, 
                :chat_protection, :override_model, :who_can_mute, :who_can_kick, :who_can_ban, :poll_id, :roller_speed, :promoted, :trade_mode, :move_diagonally, 
                :jukebox_active, :hidewired)";

                $stmtInsertRoom = $pdo->prepare($sqlInsertRoom);
                $stmtInsertRoom->execute([
                    'owner_id' => $userSID,
                    'owner_name' => $userManager->getUserColumn($userSID, 'username'),
                    'name' => "Starter Pack de " . $userManager->getUserColumn($userSID, 'username'),
                    'description' => $room['description'],
                    'model' => $room['model'],
                    'password' => "",
                    'state' => "open",
                    'users' => $room['users'],
                    'users_max' => $room['users_max'],
                    'guild_id' => $room['guild_id'],
                    'category' => $room['category'],
                    'score' => $room['score'],
                    'paper_floor' => $room['paper_floor'],
                    'paper_wall' => $room['paper_wall'],
                    'paper_landscape' => $room['paper_landscape'],
                    'thickness_wall' => $room['thickness_wall'],
                    'wall_height' => $room['wall_height'],
                    'thickness_floor' => $room['thickness_floor'],
                    'moodlight_data' => $room['moodlight_data'],
                    'tags' => $room['tags'],
                    'is_public' => $room['is_public'],
                    'is_staff_picked' => $room['is_staff_picked'],
                    'allow_other_pets' => $room['allow_other_pets'],
                    'allow_other_pets_eat' => $room['allow_other_pets_eat'],
                    'allow_walkthrough' => $room['allow_walkthrough'],
                    'allow_hidewall' => $room['allow_hidewall'],
                    'chat_mode' => $room['chat_mode'],
                    'chat_weight' => $room['chat_weight'],
                    'chat_speed' => $room['chat_speed'],
                    'chat_hearing_distance' => $room['chat_hearing_distance'],
                    'chat_protection' => $room['chat_protection'],
                    'override_model' => $room['override_model'],
                    'who_can_mute' => $room['who_can_mute'],
                    'who_can_kick' => $room['who_can_kick'],
                    'who_can_ban' => $room['who_can_ban'],
                    'poll_id' => $room['poll_id'],
                    'roller_speed' => $room['roller_speed'],
                    'promoted' => $room['promoted'],
                    'trade_mode' => $room['trade_mode'],
                    'move_diagonally' => $room['move_diagonally'],
                    'jukebox_active' => $room['jukebox_active'],
                    'hidewired' => $room['hidewired']
                ]);
            }

            $roomId = $pdo->lastInsertId();
			
			// Traitement des apparts personnalisés
			
			if ($room['override_model'] == 1) {
			$sqlModel = "SELECT * FROM room_models_custom WHERE id = :id";
			$stmtModel = $pdo->prepare($sqlModel);
			$stmtModel->execute(['id' => $room['id']]);
			$model = $stmtModel->fetch(PDO::FETCH_ASSOC);

			if ($model) {
			$sqlInsertModel = "INSERT INTO room_models_custom 
            (id, name, door_x, door_y, door_dir, heightmap) 
            VALUES 
            (:id, :name, :door_x, :door_y, :door_dir, :heightmap)";
        
			$stmtInsertModel = $pdo->prepare($sqlInsertModel);
			$stmtInsertModel->execute([
            'id' => $roomId,
            'name' => 'custom_' . $roomId,
            'door_x' => $model['door_x'],
            'door_y' => $model['door_y'],
            'door_dir' => $model['door_dir'],
            'heightmap' => $model['heightmap']
		  ]);
		}
	 }

            // Traitement des items
            $sqlItems = "SELECT * FROM items WHERE room_id = :room_id";
            $stmtItems = $pdo->prepare($sqlItems);
            $stmtItems->execute(['room_id' => $packs['room_id']]);
            $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

            foreach ($items as $item) {
                $sqlInsertItem = "INSERT INTO items (user_id, item_id, room_id, wall_pos, x, y, z, rot, extra_data, wired_data, limited_data, guild_id) 
                      VALUES (:user_id, :item_id, :room_id, :wall_pos, :x, :y, :z, :rot, :extra_data, :wired_data, :limited_data, :guild_id)";
                $stmtInsertItem = $pdo->prepare($sqlInsertItem);
                $stmtInsertItem->execute([
                    'user_id' => $userSID,
                    'item_id' => $item['item_id'],
                    'room_id' => $roomId,
                    'wall_pos' => $item['wall_pos'],
                    'x' => $item['x'],
                    'y' => $item['y'],
                    'z' => $item['z'],
                    'rot' => $item['rot'],
                    'extra_data' => $item['extra_data'],
                    'wired_data' => $item['wired_data'],
                    'limited_data' => $item['limited_data'],
                    'guild_id' => $item['guild_id']
                ]);
            }

            $response = ['type' => "success", 'message' => "Le starter pack est maintenant disponible sur votre compte."];
        } else {
            $response = ['type' => "error", 'message' => "Le pack n'a pas été trouvé."];
        }
    } else {
        $response = ['type' => "error", 'message' => "ID de pack invalide."];
    }
} else {
    $response = ['type' => "error", 'message' => "Vous n'êtes pas connecté."];
}

echo json_encode($response);
exit;
