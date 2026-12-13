import {CompPopup} from "../../assets/comp/popup/comp-popup.js";
import {Config} from "../../app/configs/config.js";

export class ModuleHelp {
    module;

    constructor() {
        this.module = document.querySelector('.forumSupportNews');

        this.initButtons();
    }

    initButtons() {
        this.module.querySelectorAll('.forumSupportNewsBox').forEach((btn) => {
            btn.addEventListener('click', () => {
                const popupUrl = `${Config.url}/modules/help/popup/${btn.getAttribute('data-name')}.php`;
                let popup = CompPopup.create(popupUrl, "32_icon_center", btn.innerText, 520, 650,
                    btn.getAttribute('data-name'));
            });
        });
    }
}