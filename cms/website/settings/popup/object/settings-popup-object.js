import {CompNotification} from "../../../../assets/comp/notification/comp-notification.js";
import {CompPopup} from "../../../../assets/comp/popup/comp-popup.js";

export class SettingsPopupObject {
    module;
    moduleSettingsPopupObjectType;

    constructor() {
        this.module = $(".settingsPopupObject").last();
        const typeAttr = this.module.attr("data-type");
        const typeText = this.module.find(".moduleSettingsPopupObjectType").text();
        this.moduleSettingsPopupObjectType = (typeAttr || typeText || "").trim();
        this.initActions();
    }

    initActions() {
        if (this.moduleSettingsPopupObjectType === 'password') {
            const submitPassword = () => {
                const password = this.module.find(".settingsPopupObjectContentInputPassword").val();
                const new_password = this.module.find(".settingsPopupObjectContentInputNewPassword").val();
                const confirm_password = this.module.find(".settingsPopupObjectContentInputConfirmPassword").val();

                if (!password || !new_password || !confirm_password) {
                    return CompNotification.create("Aviso", "Por favor completa todos los campos.", undefined, undefined, true);
                }

                this.doAction('ActionSettingsChangePassword', { password, new_password, confirm_password });
            };

            this.module.find(".settingsPopupObjectButtonPassword").on("click", submitPassword);
            this.module.find("input").on("keypress", (e) => {
                if (e.which === 13) submitPassword();
            });
        } else if (this.moduleSettingsPopupObjectType === 'email') {
            const submitEmail = () => {
                const mail = this.module.find(".settingsPopupObjectContentInputEmail").val();
                const password = this.module.find(".settingsPopupObjectContentInputPassword").val();

                if (!mail || !password) {
                    return CompNotification.create("Aviso", "Por favor ingresa tu correo y tu contraseña actual.", undefined, undefined, true);
                }

                this.doAction('ActionSettingsEditEmail', { mail, password });
            };

            this.module.find(".settingsPopupObjectButtonEmail").on("click", submitEmail);
            this.module.find("input").on("keypress", (e) => {
                if (e.which === 13) submitEmail();
            });
        }
    }

    doAction(url, postData) {
        $.ajax({
            url: `/website/settings/action/${url}.php`,
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: (data) => {
                if (data && (data.error === false || data.type === 'ok')) {
                    try {
                        CompPopup.remove('advanced-settings');
                    } catch (e) {}
                    $('.popup').remove();
                    CompNotification.create("Éxito", data.message, undefined, undefined, false);
                    setTimeout(() => {
                        window.location.reload();
                    }, 1200);
                } else if (data && data.message) {
                    CompNotification.create("Aviso", data.message, undefined, undefined, true);
                } else {
                    CompNotification.create("Error", "Respuesta no esperada del servidor.", undefined, undefined, true);
                }
            },
            error: (xhr) => {
                let msg = "No se pudo conectar con el servidor.";
                try {
                    const parsed = JSON.parse(xhr.responseText);
                    if (parsed && parsed.message) msg = parsed.message;
                } catch(e) {}
                CompNotification.create("Error", msg, undefined, undefined, true);
            }
        });
    }
}