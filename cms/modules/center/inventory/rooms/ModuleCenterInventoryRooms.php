<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';

$limit = 20;
$page = isset($_GET['page']) ? max((int)$_GET['page'], 0) : 0;
$offset = $page * $limit;

$sql = "SELECT * FROM rooms
        WHERE owner_id = :owner_id
        ORDER BY id DESC
        LIMIT :offset, :limit";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':owner_id', $userSID, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->execute();

$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="moduleCenterInventoryRoom ScrollBox">
    <div class="moduleCenterInventoryRoomContainer">
        <?php if (!empty($rooms)): ?>
            <?php foreach ($rooms as $room): ?>
                <?php
                $roomId = $room['id'];
                $roomName = htmlspecialchars($room['name']);
                $roomImage = "https://cdm.habboworld.be/assets/camera/thumbnail/{$roomId}.png";
                ?>
                <div data-type="room" data-id="<?= $roomId ?>"
                     class="moduleCenterInventoryRoomBubbles moduleCenterInventoryObject">
                    <div class="moduleCenterInventoryRoomTitleBox">
                        <div class="moduleCenterInventoryRoomTitle"><?= $roomName ?></div>
                    </div>
                    <div class="moduleCenterInventoryRoomBodyBox">
                        <div class="moduleCenterInventoryRoomImage">
                            <img alt="Construction"
                                 src="<?= $roomImage ?>"
                                 onerror="this.onerror=null;this.src='/assets/img/rooms.png';">
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="Empty">
                <div class="FrankIcon"></div>
                <div class="EmptyText">Cette section est vide pour le moment.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    import('<?= ContextManager::fileTime('/modules/center/inventory/module-center-inventory-object.js'); ?>')
        .then((obj) => new obj.ModuleCenterInventoryObject());
</script>