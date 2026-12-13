import {CompNotification} from "../../assets/comp/notification/comp-notification.js";
import {CompPopup} from "../../assets/comp/popup/comp-popup.js";
import {Config} from "../../app/configs/config.js";
import {Website} from "../website.js";

export class Settings {
    module;
    popup;

    constructor() {
        this.module = document.querySelector('.settings');
        this.popup = document.querySelector('.settingsPopup');
        document.addEventListener('click', (event) => {
            const target = event.target;

            if (target.matches('.settingsButtonDisabled')) {
                this.createDisablePopup();
                return
            }

            if (target.matches('.settingsButtonDownload')) {
                window.open(
                    'https://github.com/Cold-FR/city-hotel-app-remake/releases/download/v2.1.1/HabboCity-V2-2.1.1.exe',
                    '_blank'
                );
                return
            }

            const bubble = target.closest('.settingsAdvanceBubble');
            if (bubble) {
                const type = bubble.getAttribute('data-type');
                const title = bubble.getAttribute('data-title');
                CompPopup.create(
                    `${Config.url}/website/settings/popup/object/SettingsPopupObject.php?type=${type}`,
                    "32_warn_blue",
                    title,
                    315,
                    500,
                    'advanced-settings'
                );
                return
            }

            if (target.matches('.settingsIconEmail') || target.matches('.settingsIconPassword')) {
                const type = bubble.getAttribute('data-type');
                const title = bubble.getAttribute('data-title');
                CompPopup.create(
                    `${Config.url}/website/settings/popup/object/SettingsPopupObject.php?type=${type}`,
                    "32_warn_blue",
                    title,
                    315,
                    500,
                    'advanced-settings'
                );
                return;
            }

            if (target.matches('.settingsChoiceBubble')) {
                const action = target.getAttribute('data-action');
                this.doAction(action, target);

                if (action === 'website_theme') {
                    Website.themeToggle();
                }
                return
            }
        });
    }

    doAction(action, button) {
        const bodyData = new FormData();
        bodyData.append('action', action);
        fetch(`${Config.url}/website/settings/action/ActionSettingsUpdate.php`, {
            method: 'POST',
            body: bodyData
        }).then((r) => {
            if (!r.ok) return {type: 'error', message: 'Nous avons rencontré un problème.'};
            return r.json();
        }).then((data) => {
            if (data.type === 'ok') {
                if (data.state === 0) {
                    button.innerHTML = '<div class="settingsChoiceBubbleOff"></div>';
                } else if (data.state === 1) {
                    button.innerHTML = '<div class="settingsChoiceBubbleOn"></div>';
                }
            } else if (data.type === 'error') {
                CompNotification.create("Billy", data.message, undefined, undefined, true);
            }
        });
    }

    disableAction() {
        fetch(`${Config.url}/website/settings/action/ActionSettingsDisableAccount.php`, {
            method: 'GET'
        }).then((r) => {
            return r.json();
        }).then((data) => {
            if (data.type === 'ok') {
                window.location = "index";
            } else if (data.type === 'error') {
                CompNotification.create("Billy", data.message, undefined, undefined, true);
            }
        });
    }

    createDisablePopup() {
        fetch(`${Config.url}/website/settings/popup/disabled/settingsDisabled.php`, {
            method: 'GET'
        }).then((r) => {
            return r.text();
        }).then((html) => {
            this.popup.style.display = 'block';
            this.popup.innerHTML = html;

            this.popup.querySelector('.settingsDisabledClose').addEventListener('click', () => {
                this.popup.innerHTML = '';
                this.popup.style.display = 'none';
            });
            this.popup.querySelector('.settingsDisabledButtonCancel').addEventListener('click', () => {
                this.popup.innerHTML = '';
                this.popup.style.display = 'none';
            });
            this.popup.querySelector('.settingsDisabledButtonDisabled').addEventListener('click', () => {
                this.disableAction();
            });
        });
    }
}