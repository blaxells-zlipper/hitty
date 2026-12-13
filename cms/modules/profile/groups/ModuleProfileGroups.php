<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';

if (!empty($_GET['playerId'])) {
    $playerId = $_GET['playerId'];
    $sql = "SELECT * FROM users WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $playerId]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        exit;
    }
} else {
    exit;
}
?>
<div class="moduleProfileGroups">
    <div class="moduleProfileGroupsBody">
        <?php
        $sqlGuilds = "SELECT * FROM guilds WHERE user_id = :user_id";
        $stmtGuilds = $pdo->prepare($sqlGuilds);
        $stmtGuilds->execute(['user_id' => $user['id']]);
        $guilds = $stmtGuilds->fetchAll(PDO::FETCH_ASSOC);

        if (!$guilds) {
            echo '
            <div class="Empty">
                <div class="FrankIcon"></div>
                <div class="EmptyText">Este usuario no pertenece a ningún grupo.</div>
            </div>';
        }

        echo '<div class="moduleProfileGroupsBoxLeft ScrollBox">';

        foreach ($guilds as $guild) {
            $guildId = $guild['id'];
            $guildURL = $guild['badge'];
            echo '
            <div data-group-id="' . $guildId . '"
                class="moduleProfileGroupsBubble ModuleGroup-' . $guildId . '">
                <img src="https://cdm.habboworld.be/c_images/Badgeparts/generated/' . $guildURL . '.png">
            </div>
        ';
        }
        echo '</div>';
        echo '<div class="moduleProfileGroupsBoxRight"></div>';
        ?>
    </div>
</div>
<script>
    import('<?= ContextManager::fileTime('/modules/profile/groups/module-profile-groups.js'); ?>').then((obj) => new obj.ModuleProfileGroups());
</script>