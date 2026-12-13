<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';

$organizations = [];
$players = [];
?>
<div class="orgaModuleHead">
    <div class="orgaModuleHeadText">
        <?= SITE_NAME; ?> réunit un ensemble d’organisations officielles, chacune gérée par une équipe passionnée et dévouée. Les équipes sont responsables de superviser des événements, créer du contenu captivant et assurer une expérience fluide et agréable pour tous.
        <br>
        Grâce à ces équipes, tu auras l’opportunité de découvrir de nouveaux défis, développer des compétences variées et, surtout, de ne jamais t'ennuyer ! Alors, te vois-tu plutôt comme un membre organisateur d’événements, prêt à relever des défis, ou comme un créateur, toujours inspiré pour proposer du contenu unique et innovant ? Le choix t’appartient.
        <br>
        <br>
        <strong>Attention, les membres de l’équipe des organisations officielles ne font pas partie de l’équipe de <?= SITE_NAME; ?>.</strong>
    </div>
    <div class="orgaModuleHeadIcon orgaModuleHeadIconStaffs"></div>
</div>
<div class="orgaModuleStaff">
    <div>
        <?php
        $queryOrganizations = $pdo->query("SELECT * FROM habboworld_organizations");
        $organizations = $queryOrganizations->fetchAll(PDO::FETCH_ASSOC);

        foreach ($organizations as $organization) {
            echo '<div class="orgaModuleStaffContainer">';
            echo '<div class="orgaModuleStaffContainerTitle" style="color: ' . $organization['background_color'] . ';">' . $securityManager->sanitize($organization['title']) . '</div>';
            echo '<div class="orgaModuleStaffContainerStaffs">';

            $queryPlayers = $pdo->prepare("SELECT * FROM habboworld_organization_teams WHERE organization_id = :organization_id");
            $queryPlayers->execute(['organization_id' => $organization['id']]);
            $players = $queryPlayers->fetchAll(PDO::FETCH_ASSOC);

            foreach ($players as $player) {
                $status = ($userManager->getUserColumn($player['user_id'], 'online') > 0) ? 'On' : 'Off';
                $fonction = $securityManager->sanitize($player['fonction_title']);
                $background = ($player['user_leader'] == 1) ? 'style="background: ' . $organization['background_color'] . ';"' : '';
                echo '<div class="orgaModuleStaffContainerStaffsBox">';
                echo '<a class="orgaModuleStaffContainerStaffsBoxBubble" href="/profil/' . $userManager->getUserColumn($player['user_id'], 'username') . '">';
                echo '<div class="orgaModuleStaffContainerStaffsBoxBubbleStatut">';
                echo '<div class="orgaModuleStaffContainerStaffsBoxBubbleStatut' . $status . 'line"></div>';
                echo '<div class="orgaModuleStaffContainerStaffsBoxBubbleStatutRole" style="background: ' . $organization['background_color'] . ';">' . $fonction . '</div>';
                echo '</div>';
                echo '<div class="orgaModuleStaffContainerStaffsBoxBubbleDown">';
                echo '<div class="orgaModuleStaffContainerStaffsBoxBubbleDownRounder" ' . $background . '>';
                echo '<div class="orgaModuleStaffContainerStaffsBoxBubbleDownRounderUsername" style="color: #fff">' . $userManager->getUserColumn($player['user_id'], 'username') . '</div>';
                echo '</div>';
                echo '</div>';
                echo '<div class="orgaModuleStaffContainerStaffsBoxBubbleImage">';
                echo '<img alt="' . $userManager->getUserColumn($player['user_id'], 'username') . '" src="https://www.habbo.com/habbo-imaging/avatarimage?figure=' . $userManager->getUserColumn($player['user_id'], 'look') . '" />';
                echo '</div>';
                echo '</a>';
                echo '</div>';
            }

            echo '</div>';
            echo '</div>';
        }
        ?>
    </div>
</div>