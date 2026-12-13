<?php
require_once dirname(__DIR__, 2) . '/website/global/global.php';
?>
<div class="moduleCenter">
    <div class="moduleCenterMenu">
        <div class="moduleCenterMenuLeft">
            <?php if ($userManager->checkSessionPlayerId()) : ?>
                <div class="moduleCenterMenuBox">
                    <div class="moduleCenterMenuBoxMonneyBox">
                        <div class="moduleCenterMenuBoxMonneyCityCash">
                            <div class="moduleCenterMenuBoxMonneyCityCashIcon"></div>
                            <div class="moduleCenterMenuBoxMonneyCityCashText"><?= $userManager->getUserCurrency($userSID, '12'); ?></div>
                            <div class="moduleCenterMenuBoxMonneyCityCashPlusIcon"></div>
                        </div>

                        <div class="moduleCenterMenuBoxMonneyDiamonds">
                            <div class="moduleCenterMenuBoxMonneyDiamondsIcon"></div>
                            <div class="moduleCenterMenuBoxMonneyDiamondsText"><?= $userManager->getUserCurrency($userSID, '5'); ?></div>
                            <div class="moduleCenterMenuBoxMonneyDiamondsPlusIcon"></div>
                        </div>
                    </div>
                    <div class="moduleCenterBtnInventory moduleCenterMenuBoxMonneyMyRares">
                        <div class="moduleCenterMenuBoxMonneyMyRaresIcon"></div>
                        <div class="moduleCenterMenuBoxMonneyMyRaresTitle">Mon inventaire</div>
                    </div>
                </div>
            <?php endif; ?>
            <div class="moduleCenterMenuBoxCategory">
                <div class="ModuleCenterBtnInfo moduleCenterMenuBubble">
                    <div class="moduleCenterMenuBubbleIcon moduleCenterMenuBubbleIcon_1"></div>
                    <div class="moduleCenterMenuBubbleTitle">Accueil</div>
                </div>
                <?php if ($userManager->checkSessionPlayerId()) : ?>
                    <a href="/center/citycash">
                        <div class="ModuleCenterBtnCash moduleCenterMenuBubble">
                            <div class="moduleCenterMenuBubbleIcon moduleCenterMenuBubbleIcon_2"></div>
                            <div class="moduleCenterMenuBubbleTitle">CityCash's</div>
                        </div>
                    </a>
                <?php endif; ?>
                <div class="ModuleCenterBtnClub moduleCenterMenuBubble">
                    <div class="moduleCenterMenuBubbleIcon moduleCenterMenuBubbleIcon_3"></div>
                    <div class="moduleCenterMenuBubbleTitle">Vip club</div>
                </div>
                <div class="ModuleCenterBtnValue moduleCenterMenuBubble">
                    <div class="moduleCenterMenuBubbleIcon moduleCenterMenuBubbleIcon_4"></div>
                    <div class="moduleCenterMenuBubbleTitle">Valeurs</div>
                </div>
                <div class="ModuleCenterBtnMarket moduleCenterMenuBubble">
                    <div class="moduleCenterMenuBubbleIcon moduleCenterMenuBubbleIcon_5"></div>
                    <div class="moduleCenterMenuBubbleTitle">Marché troc</div>
                </div>
                <div class="ModuleCenterBtnAuction moduleCenterMenuBubble">
                    <div class="moduleCenterMenuBubbleIcon moduleCenterMenuBubbleIcon_6"></div>
                    <div class="moduleCenterMenuBubbleTitle">Enchères</div>
                </div>
                <div class="ModuleCenterBtnCrafting moduleCenterMenuBubble">
                    <div class="moduleCenterMenuBubbleIcon moduleCenterMenuBubbleIcon_7"></div>
                    <div class="moduleCenterMenuBubbleTitle">Crafting</div>
                </div>
                <div class="ModuleCenterBtnBonamigo moduleCenterMenuBubble">
                    <div class="moduleCenterMenuBubbleIcon moduleCenterMenuBubbleIcon_8"></div>
                    <div class="moduleCenterMenuBubbleTitle">Bonamigo</div>
                </div>
                <div class="ModuleCenterBtnCoffers moduleCenterMenuBubble">
                    <div class="moduleCenterMenuBubbleIcon moduleCenterMenuBubbleIcon_9"></div>
                    <div class="moduleCenterMenuBubbleTitle">Coffres</div>
                </div>
                <div class="ModuleCenterBtnBadges moduleCenterMenuBubble">
                    <div class="moduleCenterMenuBubbleIcon moduleCenterMenuBubbleIcon_10"></div>
                    <div class="moduleCenterMenuBubbleTitle">Badges</div>
                </div>
                <div class="ModuleCenterBtnBox moduleCenterMenuBubble">
                    <div class="moduleCenterMenuBubbleIcon moduleCenterMenuBubbleIcon_11"></div>
                    <div class="moduleCenterMenuBubbleTitle">CityBox</div>
                </div>
            </div>
        </div>

        <div class="moduleCenterMenuRight">
        </div>

    </div>
</div>

<script>
    import('<?= ContextManager::fileTime('/modules/center/module-center.js'); ?>').then((obj) => new obj.ModuleCenter());
</script>