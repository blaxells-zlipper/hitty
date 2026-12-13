<?php
require_once '../../website/global/global.php';
$userManager->checkUserAccess();

$notifications = [];

$sql = "UPDATE habboworld_notifications SET view = :view WHERE user_id = :user_id";
$stmt = $pdo->prepare($sql);
$stmt->execute(['view' => "1", 'user_id' => $userSID]);
?>
<link rel="stylesheet" type="text/css" href="<?= ContextManager::fileTime('/assets/comp/players/research/comp-players-research.css'); ?>">
<link rel="stylesheet" type="text/css" href="<?= ContextManager::fileTime('/assets/comp/buttons/comp-buttons.css'); ?>">
<link rel="stylesheet" type="text/css" href="<?= ContextManager::fileTime('/assets/comp/uploader/comp-uploader.css'); ?>">

<script type="text/javascript" src="<?= ContextManager::fileTime('/assets/js/masonry.js'); ?>"></script>
<script type="text/javascript" src="<?= ContextManager::fileTime('/assets/js/detect-zoom.js'); ?>"></script>
<div class="moduleNotificationBorder">
    <?php
    $sql = "SELECT * FROM habboworld_notifications WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 30";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['user_id' => $userSID]);

    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($notifications) {
        echo '<span class="moduleNotificationBubbleTitle">Mis notificaciones</span>';
        echo '<div class="moduleNotificationContainer ScrollBox">';
    } else {
        echo '<span class="moduleNotificationEmptyTitle">¡Todo al día!</span>';
        echo '<span class="moduleNotificationEmptyBody">No tienes ninguna notificación por el momento.</span>';
    }
    foreach ($notifications as $notification) {
        $notifTitle = $notification['title'];
        $notifType = $notification['type'];
        $notifBody = $notification['body'];
        $notifTime = $contextManager->time_ago($notification['created_at']);
        echo '
            <div class="moduleNotificationBubble moduleNotificationBubble' . $notifType . '">
                <div class="moduleNotificationBubbleHigh">
                    <div class="moduleNotificationBubbleHighLeft">
                        <div class="moduleNotificationBubbleIcon' . $notifType . '"></div>
                    </div>
                    <div class="moduleNotificationBubbleHighRight">
                    <span class="moduleNotificationBubbleHighRightTextBox">' . $notifTitle . '</span>
                        <span class="moduleNotificationBubbleHighRightTextBoxLittle">
                        ' . $notifBody . '
                        </span>
                        <div class="moduleNotificationBubbleBubbleTime">
                            <div class="moduleNotificationBubbleBubbleTimeIcon"></div>
                            <span>' . $notifTime . '</span>
                        </div>
                    </div>
                </div>
            </div>
        ';
    }
    ?>
</div>