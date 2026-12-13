<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';
?>
<div class="moduleCenterValue">
    <div class="moduleCenterValueHighMenu">
        <div class="moduleCenterValueHighMenuSearchBox">
            <div class="moduleCenterValueHighMenuSearchBoxIcon"></div>
            <input type="text" class="moduleCenterValueHighMenuSearchBar"
                placeholder="UR ou LR:dragon ou dragon etc...">
        </div>

        <div class="moduleCenterValueHighMenuBox">
            <div class="moduleCenterValueHighMenuSeparatorBar"></div>
            <div class="moduleCenterValueHighMenuButton moduleCenterValueHighMenuButtonRares" selected="selected">
                <div class="moduleCenterValueHighMenuButtonIconFurni"></div>
                <div class="moduleCenterValueHighMenuButtonText">Mobiliers</div>
            </div>
            <div class="moduleCenterValueHighMenuButton moduleCenterValueHighMenuButtonBadges">
                <div class="moduleCenterValueHighMenuButtonIconBadge"></div>
                <div class="moduleCenterValueHighMenuButtonText">Badges</div>
            </div>
        </div>
    </div>

    <div class="moduleCenterValueHighMenuBarBox">
        <div class="moduleCenterValueHighMenuBar">
        </div>
    </div>
    <div class="moduleCenterValueContent"></div>
</div>

<script>
    import('<?= ContextManager::fileTime('/modules/center/values/module-center-value.js'); ?>').then((obj) => new obj.ModuleCenterValue());
</script>