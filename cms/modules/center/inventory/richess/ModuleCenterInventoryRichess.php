<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';
$userId = $userSID;

if (!empty($_GET['playerId'])) {
    $playerId = $_GET['playerId'];
    $sql = "SELECT id FROM users WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $playerId]);

    $user = $stmt->fetch(PDO::FETCH_COLUMN);

    $userId = $user;
}
?>
<div class="moduleCenterInventoryRichess ScrollBox">
    <div class="centerRichessPlayerId JavaScriptData"><?= $userId; ?></div>
    <div class="moduleCenterInventoryRichessContainer">
        <div class="moduleCenterInventoryRichessInformationBox">
            <div class="moduleCenterInventoryRichessInformationBoxEconomy">
                <span class="moduleCenterInventoryRichessInformationEconomyText">
                    Representa el <?= $centerManager->calculateUserEconomyPercentage($userId); ?> del peso de la economía </span>
            </div>
            <div class="moduleCenterInventoryRichessInformationBoxRichess">
                <div class="moduleCenterInventoryRichessInformationBoxLeft">
                    <div class="moduleCenterInventoryRichessInformationBubble">
                        <span class="moduleCenterInventoryRichessInformationText prestigePosition">...</span>
                    </div>
                </div>
                <div class="moduleCenterInventoryRichessInformationBoxRight">
                    <span class="moduleCenterInventoryRichessInformationText prestigePositionText">Calculando...</span>
                </div>
            </div>
        </div>
        <?php if($userManager->checkSessionPlayerId() && !isset($_GET['playerId'])) : ?>
        <div class="moduleCenterInventoryRichessCityCash">
            <div style="display: flex">
                <div class="moduleCenterInventoryRichessCityCashIcon"></div>
                <p class="moduleCenterInventoryRichessCityCashTitle">Transferir mis Créditos</p>
            </div>
            <form id="transfertCityCash" style="display: flex;">
                <input id="citycash" name="citycash" class="moduleCenterPopupObjectInput objectTransferUsername"
                    type="number"
                    placeholder="Cantidad">
                <input id="username" name="username" class="moduleCenterPopupObjectInput objectTransferCityCash"
                    type="text"
                    placeholder="Usuario">
                <button type="submit" class="moduleCenterInventoryRichessCityCashButton">Enviar</button>
            </form>
        </div>
        <?php endif; ?>

        <div>
            <canvas style="width: calc(100% - 22px);height: 250px;border: 2px solid var(--city-grey);padding: 10px;border-radius: 10px;"
                id="chart">
            </canvas>
        </div>

        <div class="moduleCenterInventoryRichessBubbleContainer">
            <div class="moduleCenterInventoryRichessBubble">
                <div class="moduleCenterInventoryRichessIcon moduleCenterInventoryRichessDiamondsBrutIcon"></div>
                <span class="moduleCenterInventoryRichessValueText"><?= $contextManager->formatNumber($userManager->getUserCurrency($userId, '5')); ?> diamantes brutos</span>
            </div>
            <div class="moduleCenterInventoryRichessBubble">
                <div class="moduleCenterInventoryRichessIcon moduleCenterInventoryRichessRareDiamondsIcon"></div>
                <span class="moduleCenterInventoryRichessValueText"><?= $contextManager->formatNumber($centerManager->getUserRareWealth($userId)); ?> de riqueza en furnis</span>
            </div>
            <div class="moduleCenterInventoryRichessBubble">
                <div class="moduleCenterInventoryRichessIcon moduleCenterInventoryRichessBadgeDiamondsIcon"></div>
                <span class="moduleCenterInventoryRichessValueText"><?= $contextManager->formatNumber($centerManager->getUserBadgeWealth($userId)); ?> de riqueza en placas</span>
            </div>
            <div class="moduleCenterInventoryRichessBubble">
                <div class="moduleCenterInventoryRichessIcon moduleCenterInventoryRichessRareIcon"></div>
                <span class="moduleCenterInventoryRichessValueText"><?= $centerManager->getUserUniqueRareCount($userId); ?> rares diferentes</span>
            </div>
            <div class="moduleCenterInventoryRichessBubble">
                <div class="moduleCenterInventoryRichessIcon moduleCenterInventoryRichessDiamondsIcon"></div>
                <span class="moduleCenterInventoryRichessValueText"><?= $centerManager->getUserUniqueBadgeCount($userId); ?> placas diferentes</span>
            </div>
        </div>

    </div>
</div>

<script type="text/javascript" src="<?= ContextManager::fileTime('/assets/js/chart.js'); ?>"></script>

<script type="module">
    import('<?= ContextManager::fileTime('/modules/center/inventory/richess/module-center-inventory-richess.js'); ?>').then((obj) => new obj.ModuleCenterInventoryRichess());
</script>