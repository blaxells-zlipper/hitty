<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';
?>
<div class="moduleCenterMarket">
    <div class="moduleCenterMarketHighMenuBase">
        <div class="moduleCenterMarketHighMenu">
            <div class="moduleCenterMarketHighMenuSearchBox">
                <div class="moduleCenterMarketHighMenuSearchBoxPlace">
                    <div class="moduleCenterMarketHighMenuSearchBoxIcon"></div>
                </div>
                <input type="text" class="moduleCenterMarketHighMenuSearchBar" placeholder="Rechercher...">
            </div>

            <div class="moduleCenterMarketHighMenuBox">
                <div class="moduleCenterMarketHighMenuSeparatorBar"></div>
                <div class="moduleCenterMarketHighMenuButton moduleCenterMarketHighMenuButtonRares" selected="selected">
                    <div class="moduleCenterMarketHighMenuButtonIconFurni"></div>
                    <div class="moduleCenterMarketHighMenuButtonText">Mobiliers</div>
                </div>
                <div class="moduleCenterMarketHighMenuButton moduleCenterMarketHighMenuButtonBadges">
                    <div class="moduleCenterMarketHighMenuButtonIconBadge"></div>
                    <div class="moduleCenterMarketHighMenuButtonText">Badges</div>
                </div>
                <div class="moduleCenterMarketHighMenuButton moduleCenterMarketHighMenuButtonRooms">
                    <div class="moduleCenterMarketHighMenuButtonIconRoom"></div>
                    <div class="moduleCenterMarketHighMenuButtonText">Apparts</div>
                </div>
            </div>
        </div>
    </div>
    <div class="moduleCenterMarketContent"></div>
</div>
<script>
    import('<?= ContextManager::fileTime('/modules/center/market/module-center-market.js'); ?>').then((obj) => new obj.ModuleCenterMarket());
</script>