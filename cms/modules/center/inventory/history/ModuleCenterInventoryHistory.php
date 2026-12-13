<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
?>
<div class="moduleCenterInventoryHistory ScrollBox">
    <div class="moduleCenterInventoryHistoryContainer">
        <?php
        $sql = "SELECT * FROM habboworld_center_logs WHERE user_id = :user_id ORDER BY created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['user_id' => $userSID]);
        $historyFound = false;
        $purchases = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($purchases as $purchase) {
            $historyFound = true;
            $purchaseType = $purchase['type'];
            $purchaseBody = $purchase['body'];
            echo '
            <div class="moduleCenterInventoryHistoryBubblesBox">
                <div class="moduleCenterInventoryHistoryBubbles">
                    <div class="moduleCenterInventoryHistoryBubbleAlign">
                        <div class="moduleCenterInventoryHistoryBubbleLeft">
                            <img src="/assets/img/center/history/history_' . $purchaseType . '.png">
                        </div>
                        <div class="moduleCenterInventoryHistoryBubbleCenter">
                            <div class="moduleCenterInventoryHistoryBubbleCenterText">
                                ' . $purchaseBody . ' </div>
                        </div>
                    </div>
                </div>
            </div>
            ';
        }

        if (!$historyFound) {
            echo '<div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">Cette section est vide pour le moment.</div></div>';
        }
        ?>
    </div>
</div>