<?php
require_once dirname(__DIR__, 2) . '/website/global/global.php';
?>

<div class="moduleGamer">

    <div class="moduleGamerMenu">
        <div class="moduleGamerMenuButton moduleGamerMenuButtonGamers">
            <div class="moduleGamerMenuButtonText">Gamers</div>
            <div class="moduleGamerMenuIcon moduleGamerMenuIconGamer"></div>
        </div>
        <div class="moduleGamerMenuButton moduleGamerMenuButtonWealth">
            <div class="moduleGamerMenuButtonText">Riches</div>
            <div class="moduleGamerMenuIcon moduleGamerMenuIconRiches"></div>
        </div>
        <div class="moduleGamerMenuButton moduleGamerMenuButtonForum">
            <span class="moduleGamerMenuButtonText">Forum</span>
            <div class="moduleGamerMenuIcon moduleGamerMenuIconForum"></div>
        </div>
        <div class="moduleGamerMenuButton moduleGamerMenuButtonActive">
            <span class="moduleGamerMenuButtonText">Actifs</span>
            <div class="moduleGamerMenuIcon moduleGamerMenuIconActive"></div>
        </div>
    </div>

    <div class="moduleGamerMenuTitle">Meilleurs joueurs aux animations</div>

    <div class="moduleGamerInformation">
        <div class="moduleGamerInformationLeft">
            <span class="moduleGamerInformationText">
                Ce classement est destiné aux Pros Gameurs de l'hôtel, les "PGM" sont des personnes qui détiennent une
                popularité et une acquisition extrême des jeux animés par les Animateurs de l'hôtel, tu les retrouveras
                généralement dans les premières positions. Toi aussi grâce à cette page, deviens un Gameur et bats des
                records aux animations !
            </span>
        </div>
        <div class="moduleGamerInformationRight">
            <div class="moduleGamerInformationImage"></div>
        </div>
    </div>

    <div class="moduleGamerContainer ScrollBox">
    </div>
</div>

<script>
    import('<?= ContextManager::fileTime('/modules/gamers/module-gamers.js'); ?>').then((obj) => new obj.ModuleGamers());
</script>