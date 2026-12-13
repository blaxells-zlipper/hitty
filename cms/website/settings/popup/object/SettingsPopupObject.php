<?php
require_once dirname(__DIR__, 3) . '/global/global.php';
$type = trim($_GET['type'] ?? '');
$currentMail = $userManager->getUserColumn($userSID, 'mail');
?>
<?php if (!empty($type)) : ?>
    <?php if ($type === "password") : ?>
        <div class="settingsPopupObject" data-type="password">
            <div class="JavaScriptData moduleSettingsPopupObjectType">password</div>

            <div class="settingsPopupObjectContainer">
                <div class="settingsPopupObjectTitle">Cambiar mi contraseña</div>

                <div class="settingsPopupObjectContentInput">
                    <input type="password" placeholder="Contraseña actual" class="settingsPopupObjectContentInputPassword">
                    <input type="password" placeholder="Nueva contraseña (mínimo 6 caracteres)" class="settingsPopupObjectContentInputNewPassword">
                    <input type="password" placeholder="Confirma tu nueva contraseña" class="settingsPopupObjectContentInputConfirmPassword">
                </div>

                <div class="settingsPopupObjectButton settingsPopupObjectButtonPassword">Actualizar Contraseña</div>
            </div>
        </div>
    <?php elseif ($type === "email") : ?>
        <div class="settingsPopupObject" data-type="email">
            <div class="JavaScriptData moduleSettingsPopupObjectType">email</div>

            <div class="settingsPopupObjectContainer">
                <div class="settingsPopupObjectTitle">Configurar / Cambiar correo electrónico</div>

                <div class="settingsPopupObjectContentInput">
                    <input type="text" placeholder="Correo actual: <?= !empty($currentMail) ? htmlspecialchars($contextManager->maskEmail($currentMail)) : 'Ninguno asignado'; ?>" disabled>
                    <input type="email" placeholder="Nuevo correo electrónico (ej: usuario@gmail.com)" class="settingsPopupObjectContentInputEmail">
                    <input type="password" placeholder="Tu contraseña de inicio de sesión" class="settingsPopupObjectContentInputPassword">
                </div>
                <div class="settingsPopupObjectButton settingsPopupObjectButtonEmail">Guardar Correo Electrónico</div>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<script>
    import('<?= ContextManager::fileTime('/website/settings/popup/object/settings-popup-object.js'); ?>').then((obj) => new obj.SettingsPopupObject());
</script>