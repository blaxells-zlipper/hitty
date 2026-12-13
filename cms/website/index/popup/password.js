import { Config } from "../../../app/configs/config.js";

export class Password {
    constructor(module) {
        this.module = module;
        this.emailInput = module.find('.email');
        this.codeReceivedInput = module.find('.codeReceived');
        this.passwordInput = module.find('.newPassword');
        this.passwordConfirmationInput = module.find('.newPasswordConfirmation');
        this.nextButton = module.find('.nextButton');
        this.endButton = module.find('.endButton');
        module.find('.passwordCodeForm').on('submit', event => { event.preventDefault(); this.sendCode(); });
        module.find('.passwordChangeForm').on('submit', event => { event.preventDefault(); this.changePassword(); });
    }

    status(message, success = false) {
        this.module.find('.passwordRecoveryStatus').prop('hidden', false)
            .attr('data-state', success ? 'success' : 'error').text(message);
    }

    request(url, data, button, fallback, onSuccess) {
        if (button.prop('disabled')) return;
        button.prop('disabled', true);
        this.module.find('.passwordRecoveryStatus').prop('hidden', true);
        $.ajax({type: 'POST', url: `${Config.url}/website/index/action/${url}`, data, dataType: 'json',
            success: json => {
                this.status(json.message || json.response || fallback, !!json.success);
                if (json.success) onSuccess?.();
            },
            error: () => this.status('No se pudo conectar. Inténtalo de nuevo.'),
            complete: () => button.prop('disabled', false)
        });
    }

    sendCode() {
        this.request('ActionPasswordGive.php', {step: 1, email: this.emailInput.val().trim()},
            this.nextButton, 'Revisa tu correo para continuar.', () => this.codeReceivedInput.trigger('focus'));
    }

    changePassword() {
        if (!this.emailInput[0].reportValidity()) return;
        if (this.passwordInput.val() !== this.passwordConfirmationInput.val()) {
            this.status('Las contraseñas no coinciden.'); return;
        }
        this.request('ActionPasswordCheck.php', {step: 2, email: this.emailInput.val().trim(),
            code: this.codeReceivedInput.val().trim(), password: this.passwordInput.val(),
            repassword: this.passwordConfirmationInput.val()}, this.endButton,
            'Tu contraseña se ha actualizado. Ya puedes iniciar sesión.', () => {
                this.module.find('input[type="password"],.codeReceived').val('');
            });
    }
}
