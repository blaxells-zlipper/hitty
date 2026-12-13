<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
$roomsFound = false;
?>
<div class="moduleCenterMarketRoom ScrollBox">
    <div class="moduleCenterMarketRoomContainer">
        <?php
        if (!empty($_GET['search'])) {
            $search = '%' . $_GET['search'] . '%';
            $sql = "SELECT m.*, 
                           r.name AS roomTitle,
                           (SELECT GROUP_CONCAT(i.item_id) 
                            FROM items i 
                            WHERE i.room_id = m.type_id) AS item_ids
                    FROM habboworld_marketplace m
                    LEFT JOIN rooms r ON r.id = m.type_id
                    WHERE m.type = 'room' AND r.name LIKE :search
                    ORDER BY m.id DESC
                    LIMIT 65";

            $stmt = $pdo->prepare($sql);
            $stmt->execute(['search' => "%" . $search . "%"]);
            $marketRooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $sql = "SELECT m.*, 
                           r.name AS roomTitle,
                           (SELECT GROUP_CONCAT(i.item_id) 
                            FROM items i 
                            WHERE i.room_id = m.type_id) AS item_ids
                    FROM habboworld_marketplace m
                    LEFT JOIN rooms r ON r.id = m.type_id
                    WHERE m.type = 'room'
                    ORDER BY m.id DESC
                    LIMIT 65";

            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $marketRooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        foreach ($marketRooms as $rooms) {
            $roomsFound = true;
            $marketId = $rooms['id'];
            $typeId = $rooms['type_id'];
            $roomName = $rooms['roomTitle'];
            $roomImage = "https://cdm.habboworld.be/assets/camera/thumbnail/{$typeId}.png";
            $headers = get_headers($roomImage, 1);
            if (strpos($headers['Content-Type'], 'image') === false || $headers[0] != 'HTTP/1.1 200 OK') {
                $roomImage = "/assets/img/rooms.png";
            }
            $roomUser = $userManager->getUserColumn($rooms['user_id'], 'username');
            $roomPrice = number_format($rooms['cost_points'], 0, ',', ' ') ?? '...';

            echo '
            <div data-id="' . $typeId . '" data-type="room" data-venteId="' . $marketId . '"
                 class="moduleCenterMarketRoomBubbles moduleCenterMarketObject">
                <div class="moduleCenterMarketRoomTitleBox">
                    <div class="moduleCenterMarketRoomTitle">' . $roomName . '</div>
                </div>
                <div class="moduleCenterMarketRoomImageBox">
                    <div class="moduleCenterMarketRoomImageBoxContainer">
                        <div class="moduleCenterMarketRoomImage">
                            <img alt="Construction" src="' . $roomImage . '">
                        </div>
                    </div>
                    <div class="moduleCenterMarketRoomInfoBox">
                        <div class="moduleCenterMarketRoomInfoBoxUsername">
                            <div class="moduleCenterMarketRoomProfileIcon"></div>
                            <div class="moduleCenterMarketRoomProfileText">' . $roomUser . '</div>
                        </div>
                        <div class="moduleCenterMarketRoomButtonCarry">
                            <div class="moduleCenterMarketRoomButtonCarryIcon"></div>
                            <div class="moduleCenterMarketRoomButtonCarryText">' . $roomPrice . '</div>
                        </div>
                    </div>
                </div>
            </div>';
        }

        if (!$roomsFound) {
            echo '<div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">Cette section est vide pour le moment.</div></div>';
        }
        ?>
    </div>
</div>
<script>
    import('<?= ContextManager::fileTime('/modules/center/market/module-center-market-object.js'); ?>').then((obj) => new obj.ModuleCenterMarketObject());
</script>