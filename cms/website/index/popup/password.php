<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
?>
<div class="password">
    <p class="passwordRecoveryIntro">Recupera el acceso a Hitty con el correo de tu cuenta. Te enviaremos un código para elegir una nueva contraseña.</p>
    <form class="passwordRecoveryStep passwordCodeForm">
        <h3>1. Recibe tu código</h3>
        <div class="passwordRecoveryField">
            <label for="recoveryEmail">Correo electrónico</label>
            <input id="recoveryEmail" type="email" class="passwordInputs email" placeholder="Tu correo electrónico" autocomplete="email" required>
        </div>
        <button type="submit" class="passwordButton nextButton"><img src="/assets/img/auth/mail.svg" alt="">Enviar código</button>
    </form>
    <form class="passwordRecoveryStep passwordChangeForm">
        <h3>2. Elige una nueva contraseña</h3>
        <div class="passwordRecoveryGrid">
            <div class="passwordRecoveryField">
                <label for="recoveryPassword">Nueva contraseña</label>
                <input id="recoveryPassword" type="password" class="passwordInputs newPassword" placeholder="Nueva contraseña" autocomplete="new-password" minlength="8" required>
            </div>
            <div class="passwordRecoveryField">
                <label for="recoveryConfirmation">Confirma la contraseña</label>
                <input id="recoveryConfirmation" type="password" class="passwordInputs newPasswordConfirmation" placeholder="Repite la contraseña" autocomplete="new-password" minlength="8" required>
            </div>
        </div>
        <p class="passwordRecoveryHint">Usa al menos 8 caracteres, con mayúsculas y minúsculas.</p>
        <div class="passwordRecoveryField">
            <label for="recoveryCode">Código recibido por correo</label>
            <input id="recoveryCode" class="passwordInputs codeReceived" placeholder="Introduce tu código" autocomplete="one-time-code" required>
        </div>
        <button type="submit" class="passwordButton endButton"><img src="/assets/img/auth/confirm.svg" alt="">Guardar contraseña</button>
    </form>
    <p class="passwordRecoveryStatus" role="status" aria-live="polite" hidden></p>
</div>
