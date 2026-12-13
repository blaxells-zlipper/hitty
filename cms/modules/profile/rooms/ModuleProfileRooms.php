<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';

if (!empty($_GET['playerId'])) {
    $playerId = $_GET['playerId'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute(['id' => $playerId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        exit;
    }
} else {
    exit;
}
?>

<div class="moduleProfileRooms ScrollBox">
    <div class="moduleProfileRoomsBody">
        <?php
        $stmtRooms = $pdo->prepare("SELECT id, name, description, score FROM rooms WHERE owner_id = :owner_id LIMIT 20");
        $stmtRooms->execute(['owner_id' => $user['id']]);
        $rooms = $stmtRooms->fetchAll(PDO::FETCH_ASSOC);

        if (!$rooms) {
            echo '
            <div class="Empty">
                <div class="FrankIcon"></div>
                <div class="EmptyText">Este usuario no tiene salas.</div>
            </div>';
        }

        foreach ($rooms as $room) {
            $roomId = (int)$room['id'];
            $roomName = htmlspecialchars($room['name'] ?? 'Sala sin nombre');
            $roomDesc = htmlspecialchars($room['description'] ?? 'Sin descripción para esta sala.');
            $roomLike = (int)$room['score'];
            $roomImage = SITE_URL . "/assets/img/rooms.png";

            echo "
            <div data-room=\"{$roomId}\" class=\"moduleProfileRoomsBox\">
                <div class=\"moduleProfileRoomsPicture\">
                    <img alt=\"Room image\" src=\"{$roomImage}\">
                </div>
                <div class=\"moduleProfileRoomsContent\">
                    <div class=\"moduleProfileRoomsTitle\">{$roomName}</div>
                    <div class=\"moduleProfileRoomsInfoBox\">
                        <div class=\"moduleProfileRoomsDescription\">{$roomDesc}</div>
                        <div class=\"moduleProfileRoomsLikesBox\">
                            <div class=\"moduleProfileRoomsLikesIcon\"></div>
                            <div class=\"moduleProfileRoomsLikesText\">{$roomLike} me gusta</div>
                        </div>
                    </div>
                </div>
            </div>";
        }
        ?>
    </div>
</div>

<script>
    import('<?= ContextManager::fileTime('/modules/profile/rooms/module-profile-rooms.js'); ?>')
        .then((obj) => new obj.ModuleProfileRooms());
</script>