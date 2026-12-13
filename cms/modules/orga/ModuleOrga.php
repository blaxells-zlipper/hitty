<?php
require_once dirname(__DIR__, 2) . '/website/global/global.php';
?>
<div class="orgaModule ScrollBox">
    <div class="orgaModuleMenu">
        <div class="orgaModuleMenuNavigation">
            <div class="orgaModuleMenuNavigationBubble ModuleNavJobs">
                <div class="orgaModuleMenuNavigationBubbleIcon3"></div>
                Annonces des organisations
            </div>
            <div class="orgaModuleMenuNavigationBubble ModuleNavList">
                <div class="orgaModuleMenuNavigationBubbleIcon"></div>
                Organisations
            </div>
            <!--
            <div class="bubble ModuleNavRoles">
                <div class="icon"></div>
                Type d’organisations
            </div>
            -->
            <div class="orgaModuleMenuNavigationBubble ModuleNavStaff">
                <div class="orgaModuleMenuNavigationBubbleIcon2"></div>
                Équipes des organisations
            </div>
            <!--
            <div class="bubble ModuleNavRewards">
                <div class="icon"></div>
                Récompenses
            </div>
            -->
        </div>
    </div>
    <div class="orgaModuleContainer ScrollBox"></div>
</div>
<script>
    import('<?= ContextManager::fileTime('/modules/orga/module-orga.js'); ?>').then((obj) => new obj.ModuleOrga());
</script>