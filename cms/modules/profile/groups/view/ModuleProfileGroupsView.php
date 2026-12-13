<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';

if (isset($_GET['groupId']) && !empty($_GET['groupId'])) {
    $groupId = $_GET['groupId'];
    $sqlGuilds = "
        SELECT 
            g.*,
            (
                SELECT COUNT(*) 
                FROM guilds_members gm 
                WHERE gm.guild_id = g.id
            ) AS member_count
        FROM guilds g
        WHERE g.id = :id
    ";
    $stmtGuilds = $pdo->prepare($sqlGuilds);
    $stmtGuilds->execute(['id' => $groupId]);
    $guilds = $stmtGuilds->fetchAll(PDO::FETCH_ASSOC);

    foreach ($guilds as $guild) {
        $guildId = $guild['id'];
        $guildURL = $guild['badge'];
        echo '
        <div class="moduleProfileGroupsBoxDetail" data-player-id="1">
    <div class="moduleProfileGroupsPartLeft">
        <div class="moduleProfileGroupsBadge">
            <img alt="Badge de groupe" style="transform: scale(2); image-rendering: pixelated;"
                src="https://cdm.habboworld.be/c_images/Badgeparts/generated/' . $guildURL . '.png">
        </div>

        <div class="moduleProfileGroupsOwner" data-id="' . $guild['user_id'] . '">
            <div class="moduleProfileGroupsOwnerAvatar">
                <img alt="' . $userManager->getUserColumn($guild['user_id'], 'username') . '"
                    src="https://www.habbo.com/habbo-imaging/avatarimage?figure=' . $userManager->getUserColumn($guild['user_id'], 'look') . '&direction=2&head_direction=3">
            </div>
            <div class="moduleProfileGroupsOwnerPseudo">' . $userManager->getUserColumn($guild['user_id'], 'username') . '</div>
        </div>

    </div>
    <div class="moduleProfileGroupsContainer">
        <div class="moduleProfileGroupsBoxTitle">' . $securityManager->sanitize($guild['name']) . '</div>
        <div class="moduleProfileGroupsBoxAlign">
            <div class="moduleProfileGroupsBoxDate">
                <div class="moduleProfileGroupsBoxDateIcon"></div>
                <div class="moduleProfileGroupsBoxDateText">Creado el ' . date('d-m-Y', $guild['date_created']) . ' </div>
            </div>

            <div data-id="' . $guildId . '" class="moduleProfileGroupsBoxMembers">
                <div class="moduleProfileGroupsBoxMembersIcon"></div>
                <div class="moduleProfileGroupsBoxMembersText">
                    ' . $guild['member_count'] . ' miembros
                </div>
            </div>
        </div>

        <div class="moduleProfileGroupsBoxDescription">
            <div class="moduleProfileGroupsBoxDescriptionText">
                ' . $securityManager->sanitize($guild['description']) . ' </div>
        </div>

        <div style="display: flex;width: 98%;">
            <div data-id="' . $guild['room_id'] . '" class="moduleProfileGroupsBoxQg">
                <div class="moduleProfileGroupsBoxQgIcon"></div>
                <span class="moduleProfileGroupsBoxQgText">Ir a la Sala</span>
            </div>

            <div data-id="' . $guildId . '" class="moduleProfileGroupsBoxJoin">
                <div class="moduleProfileGroupsBoxJoinIcon"></div>
                <div class="moduleProfileGroupsBoxJoinText">Unirse al grupo</div>
            </div>
        </div>
    </div>
</div>
    ';
    }
}
?>

<script>
    import('/modules/profile/groups/view/module-profile-groups-view.js?v=2025051600000000').then((obj) => new obj.ModuleProfileGroupsView());
</script>