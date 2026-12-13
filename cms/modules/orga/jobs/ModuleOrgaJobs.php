<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';

$news = [];
$players = [];
?>
<div class="orgaModuleHead">
    <div class="orgaModuleHeadText">
        <?= SITE_NAME; ?> accueille une multitude d’organisations officielles, chacune animée par une communauté engagée et créative. Ces organisations publient régulièrement des annonces pour partager leurs projets, recruter de nouveaux membres ou promouvoir des événements.
        <br>
        <br>
        En rejoignant une organisation, tu pourras participer à des initiatives variées, développer tes compétences et contribuer à l’enrichissement de l’expérience communautaire. Que tu sois passionné par l’animation, la gestion ou la création de contenu, une organisation t’attend pour t’aider à exprimer ton talent !
        <br>
        <br>
        <strong>Les annonces publiées par les organisations relèvent de leur entière responsabilité.</strong>
    </div>
    <div class="orgaModuleHeadIcon orgaModuleHeadIconJobs" style="margin-right:30px; flex: 0 0 180px"></div>
</div>
<div class="orgaModuleJobs">
    <?php
    $sql = "
        SELECT n.*, 
            (SELECT o.title FROM habboworld_organizations o WHERE o.id = n.organization_id) AS orgaTitle
        FROM habboworld_organization_news n
        ORDER BY n.created_at DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $news = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($news as $new) {
        if ($new['link'] != "") {
            $orgaLink = '<a href="' . $securityManager->sanitize($new['link']) . '" target="_blank" class="orgaModuleJobsContainerLink">En savoir plus</a>';
        } else {
            $orgaLink = "";
        }
        $orgaImage = $securityManager->sanitize($new['image_url']);
        $orgaTitleP = $securityManager->sanitize($new['orgaTitle']);
        $orgaTitle = $securityManager->sanitize($new['title']);
        $orgaBody = $new['body'];
        $orgaCreatedAt = $contextManager->time_ago($new['created_at'], true);
        echo '
        <div class="orgaModuleJobsContainer">
            <img class="orgaModuleJobsContainerTopstory" src="' . $orgaImage . '" />
            <div class="orgaModuleJobsContainerTitle">' . $orgaTitleP . ' : ' . $orgaTitle . ' </div>
            <div class="orgaModuleJobsContainerDescription">
                ' . $orgaBody . '
            </div>
            ' . $orgaLink . '
            <div class="orgaModuleJobsContainerDate">' . $orgaCreatedAt . '</div>
        </div>';
    }
    ?>
</div>