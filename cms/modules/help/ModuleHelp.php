<?php
require_once dirname(__DIR__, 2) . '/website/global/global.php';
?>
<link rel="stylesheet" type="text/css" href="/assets/comp/players/research/comp-players-research.css">
<link rel="stylesheet" type="text/css" href="/assets/comp/buttons/comp-buttons.css">
<link rel="stylesheet" type="text/css" href="/assets/comp/uploader/comp-uploader.css">

<script type="text/javascript" src="/assets/js/masonry.js"></script>
<script type="text/javascript" src="/assets/js/detect-zoom.js"></script>

<div class="moduleHelpContainer">
    <span class="moduleHelpTitle">Centre d'aide</span>

    <a href="/cgu">
        <div class="moduleHelpRulesButton">Conditions d'utilisations</div>
    </a>
    <div class="moduleHelpSection">
        <div class="moduleHelpSectionContainer">
            <br>
            <span class="moduleHelpSectionTitle">SECTION CONSEIL</span>
            <span class="moduleHelpSectionCategory" data-name="HelpPresentation">Qu'est-ce que <?= SITE_NAME; ?> ?</span>
            <span class="moduleHelpSectionCategory" data-name="HelpHowToPlay">Comment jouer ?</span>
            <span class="moduleHelpSectionCategory" data-name="HelpCityAttitude">City Attitude</span>
            <span class="moduleHelpSectionCategory" data-name="HelpSecurity">Conseils sécurité</span>
            <span class="moduleHelpSectionCategory" data-name="HelpProblem">J'ai un problème avec quelqu'un ?</span>
            <span class="moduleHelpSectionCategory" data-name="HelpCasino">Comment jouer au casino ?</span>
            <br>
        </div>
    </div>


    <div class="moduleHelpUtilsButton" data-name="HelpCmds">Liste des commandes</div>
    <div class="moduleHelpUtilsButton" data-name="HelpEnables">Liste des effets</div>
    <div class="moduleHelpUtilsButton" data-name="HelpHanditems">Liste des handitems</div>

    <span class="moduleHelpVersionText">City version 2.3.0</span>
</div>

<script>
    import('<?= SITE_URL; ?>/modules/help/module-help.js').then((obj) => new obj.ModuleHelp());
</script>