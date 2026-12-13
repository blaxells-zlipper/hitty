<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';

$organizations = [];
?>
<div class="orgaModuleHead">
    <div class="orgaModuleHeadText">
        <?= SITE_NAME; ?> réunit un total de 4 types d’organisations, chacune offrant des expériences uniques : les organisations de jeux, qui te plongent dans des défis palpitants et des compétitions stimulantes ; les organisations diverses, parfaites pour ceux qui aiment explorer des concepts variés et inattendus ; les rôles plays, idéaux pour les amateurs d’immersion et de scénarios captivants ; et enfin, les sites de fans, où tu peux partager et célébrer ta passion pour l’hôtel avec une communauté engagée.
        <br>
        <br>Grâce à ces opportunités, tu peux toucher à tout, apprendre de nouvelles compétences et, surtout, ne jamais t’ennuyer ! Alors, te vois-tu plutôt expert des runs, prêt à relever les défis les plus audacieux, ou éditeur inconditionnel, toujours inspiré pour concevoir du contenu unique ? Le choix t’appartient. Rejoins-les dès maintenant et deviens un acteur incontournable de l’aventure <?= SITE_NAME; ?> !

    </div>
    <div class="orgaModuleHeadIcon orgaModuleHeadIconList"></div>
</div>
<div class="orgaModuleList">
    <?php
    $sql = "SELECT * FROM habboworld_organizations ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $organizations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($organizations as $organization) {
        echo '
        <div class="orgaModuleListContainer">
            <div class="orgaModuleListContainerTop">
                <img class="orgaModuleListContainerTopLogo" src="' . $organization['logo_url'] . '">
            </div>
            <div class="orgaModuleListContainerBody">
                <div class="orgaModuleListContainerBodyTitle">' . $organization['title'] . '</div>
                <div class="orgaModuleListContainerBodyContent">' . $organization['snippet'] . '</div>
                <div class="orgaModuleListContainerBodyButtons">
                ' . (!empty($organization['discord_url']) ? '<a href="' . $organization['discord_url'] . '" target="_blank" class="orgaModuleListContainerBodyButtonsButton orgaModuleListContainerBodyButtonsButtonDiscord">Voir le Discord</a>' : '') . '
                ' . (!empty($organization['website_url']) ? '<a href="' . $organization['website_url'] . '" target="_blank" class="orgaModuleListContainerBodyButtonsButton orgaModuleListContainerBodyButtonsButtonWebsite">Voir le Discord</a>' : '') . '
                </div>
            </div>
        </div>';
    }
    ?>
</div>