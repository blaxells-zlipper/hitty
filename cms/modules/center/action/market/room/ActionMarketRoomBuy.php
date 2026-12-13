<?php
require_once dirname(__DIR__, 5) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['item'])) {
        $marketId = $_POST['item'];
        $sql = "SELECT * FROM habboworld_marketplace WHERE id = :id AND type = 'room'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $marketId]);
        $roomId = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($roomId) {
            $totalCost = $roomId['cost_points'];

            if ($userManager->getUserCurrency($userSID, '5') >= $totalCost) {
                if ($userSID !== $roomId['user_id']) {
                    $userManager->updateCurrency($userSID, '5', $totalCost, false);

                    $sqlRooms = "SELECT * FROM rooms WHERE id = :room_id";
                    $stmtRooms = $pdo->prepare($sqlRooms);
                    $stmtRooms->execute(['room_id' => $roomId['type_id']]);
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
                            'name' => $room['name'],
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

                    $roomIdd = $database->getLastInsertId();

                    $sqlItems = "SELECT * FROM items WHERE room_id = :room_id";
                    $stmtItems = $pdo->prepare($sqlItems);
                    $stmtItems->execute(['room_id' => $roomId['type_id']]);
                    $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($items as $item) {
                        $sqlInsertItem = "INSERT INTO items (user_id, item_id, room_id, wall_pos, x, y, z, rot, extra_data, wired_data, limited_data, guild_id) 
                      VALUES (:user_id, :item_id, :room_id, :wall_pos, :x, :y, :z, :rot, :extra_data, :wired_data, :limited_data, :guild_id)";
                        $stmtInsertItem = $pdo->prepare($sqlInsertItem);
                        $stmtInsertItem->execute([
                            'user_id' => $userSID,
                            'item_id' => $item['item_id'],
                            'room_id' => $roomIdd,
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

                    $centerManager->addHistory($userSID, 'room', 'Achat de l\'appartement ID : ' . $roomIdd . ' au marché');

                    $sqlMarket = "DELETE FROM habboworld_marketplace WHERE id = :id";
                    $stmtMarket = $pdo->prepare($sqlMarket);
                    $stmtMarket->execute(['id' => $marketId]);

                    $response = ['type' => "success", 'message' => "Achat effectué avec succès."];
                } else {
                    $response = ['type' => "error", 'message' => "Vous ne pouvez pas acheter ce rare."];
                }
            } else {
                $response = ['type' => "error", 'message' => "Vous n'avez pas assez de Diamants."];
            }
        } else {
            $response = ['type' => "error", 'message' => "Une erreur est survenue."];
        }
    } else {
        $response = ['type' => "error", 'message' => "Une erreur est survenue."];
    }
} else {
    $response = ['type' => "error", 'message' => "Tu dois être connecté sur ton compte pour effectuer cela."];
}

echo json_encode($response);
exit;
