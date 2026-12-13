import { Password } from "./popup/password.js?v=2";
import {Config} from "../../app/configs/config.js";
import {CompNotification} from "../../assets/comp/notification/comp-notification.js";
import {CompPopup} from "../../assets/comp/popup/comp-popup.js";

export class Index {

    usernameInput;
    passwordInput;

    loginButton;
    playChecked;
    playIsChecked = false;
    indexPassword;

    constructor() {
        this.usernameInput = $(".usernameInput");
        this.passwordInput = $(".passwordInput");

        this.loginButton = $(".indexLoginButton");

        this.indexPassword = $(".indexPassword");

        this.playChecked = $(".indexPlayChecked");
        if (this.playChecked.length) {
            this.playChecked.click(() => {
                this.playIsChecked = !this.playIsChecked;
            });
        }

        this.usernameInput.keyup((e) => {
            if(e.target.value.trim() === '') return;

            const username = encodeURIComponent(e.target.value.trim());
            $(".indexPseudoIcon").css("background-image", `url(${Config.url}/website/avatar_image.php?user=${username})`);

            if (e.which === 13) {
                this.login();
            }
        });

        this.passwordInput.keypress((e) => {
            if (e.which === 13) {
                this.login();
            }
        });

        this.loginButton.click(() => this.login());

        this.indexPassword.click(() => {
            const popup = CompPopup.create(`${Config.url}/website/index/popup/password.php`, "32_warn_blue", "¿Olvidaste tu contraseña?", 'auto', 580, 'passwordLost');
            if (popup) popup.onload = () => new Password(popup.find('.password'));
        });
    }

    login() {
        $.ajax({
            type: "POST",
            url: `${Config.url}/website/index/action/ActionLogin.php`,
            data: {
                password: this.passwordInput.val(),
                username: this.usernameInput.val()
            },
            dataType: "json",
            success: (json) => {
                if (json.success) {
                    window.location.href = json.requires2fa ? '/auth' : '/world';
                } else {
                    CompNotification.create("Aviso", json.response, undefined, undefined, true);
                }
            },
            error: () => {
                CompNotification.create("Error", "Error al conectar con el servidor.", undefined, undefined, true);
            }
        });
    }
}
