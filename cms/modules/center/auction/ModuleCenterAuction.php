<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';
?>
<div class="moduleCenterAuction">
    <div class="moduleCenterAuctionHighMenu">
        <div class="moduleCenterAuctionHighMenuSearchBox">
            <div class="moduleCenterAuctionHighMenuSearchBoxIcon"></div>
            <input type="text" class="moduleCenterAuctionHighMenuSearchBar" placeholder="Rechercher par le nom...">
        </div>

        <div class="moduleCenterAuctionHighMenuBox">
            <div class="moduleCenterAuctionHighMenuSeparatorBar"></div>
            <div class="moduleCenterAuctionHighMenuButton moduleCenterAuctionHighMenuButtonRares" selected="selected">
                <div class="moduleCenterAuctionHighMenuButtonIconFurni"></div>
                <div class="moduleCenterAuctionHighMenuButtonText">Mobiliers</div>
            </div>
            <div class="moduleCenterAuctionHighMenuButton moduleCenterAuctionHighMenuButtonBadges">
                <div class="moduleCenterAuctionHighMenuButtonIconBadge"></div>
                <div class="moduleCenterAuctionHighMenuButtonText">Badges</div>
            </div>
        </div>
    </div>

    <div class="moduleCenterAuctionHighMenuBar">
    </div>

    <div class="moduleCenterAuctionContent"></div>
</div>

<script>
    import('<?= ContextManager::fileTime('/modules/center/auction/module-center-auction.js'); ?>').then((obj) => new obj.ModuleCenterAuction());
</script>