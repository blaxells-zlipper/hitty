<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';
?>
<div class="moduleCenterInventory">
    <div class="moduleCenterInventoryHighMenuBase">
        <div class="moduleCenterInventoryHighMenu">
            <div class="moduleCenterInventoryHighMenuLeft">
                <div class="moduleCenterInventoryHighMenuLeftIconRichess"></div>
                <div class="moduleCenterInventoryHighMenuLeftTextRichess">
                    <?= $contextManager->formatNumber($centerManager->calculateTotalWealth($userSID)); ?> de richesse
                </div>
            </div>
            <div class="moduleCenterInventoryHighMenuRight">
                <div class="moduleCenterInventoryMenuButton moduleCenterInventoryHighMenuButtonSells">
                    <div class="moduleCenterInventoryMenuButtonIconFurni"></div>
                    <p>Ventes</p>
                </div>
                <div class="moduleCenterInventoryMenuButton moduleCenterInventoryHighMenuButtonRichess">
                    <div class="moduleCenterInventoryMenuButtonIconRichess"></div>
                    <p>Richesse</p>
                </div>
                <div class="moduleCenterInventoryMenuButton moduleCenterInventoryHighMenuButtonHistory">
                    <div class="moduleCenterInventoryMenuButtonIconBadge"></div>
                    <p>Achats</p>
                </div>
            </div>
        </div>
    </div>
    <div class="moduleCenterInventoryMenuBase">
        <div class="moduleCenterInventoryMenu">
            <div class="moduleCenterInventoryMenuSearchBox">
                <div class="moduleCenterInventoryMenuSearchBoxPlace">
                    <div class="moduleCenterInventoryMenuSearchBoxIcon"></div>
                </div>
                <div>
                    <input type="text" class="moduleCenterInventoryMenuSearchBar" placeholder="Rechercher...">
                </div>
            </div>
            <div class="moduleCenterInventoryMenuBox">
                <div class="moduleCenterInventoryMenuButton moduleCenterInventoryHighMenuButtonRares">
                    <div class="moduleCenterInventoryMenuButtonIconFurni"></div>
                    <p>Rares</p>
                </div>
                <div class="moduleCenterInventoryMenuButton moduleCenterInventoryHighMenuButtonBadges">
                    <div class="moduleCenterInventoryMenuButtonIconBadge"></div>
                    <p>Badges</p>
                </div>
                <div class="moduleCenterInventoryMenuButton moduleCenterInventoryHighMenuButtonRooms">
                    <div class="moduleCenterInventoryMenuButtonIconRoom"></div>
                    <p>Apparts</p>
                </div>
                <div class="moduleCenterInventoryMenuButton moduleCenterInventoryHighMenuButtonBanners">
                    <div class="moduleCenterInventoryMenuButtonIconBanner"></div>
                    <p>&nbsp;Bannières</p>
                </div>
            </div>
        </div>
    </div>
    <div class="moduleCenterInventoryContent"></div>
</div>
<script>
    import('<?= ContextManager::fileTime('/modules/center/inventory/module-center-inventory.js'); ?>').then((obj) => new obj.ModuleCenterInventory());
</script>