import {CompNotification} from "../../../assets/comp/notification/comp-notification.js";
import {CompPopup} from "../../../assets/comp/popup/comp-popup.js";
import {ModuleCenter} from "../module-center.js";
import {Config} from "../../../app/configs/config.js";

export class ModuleCenterClub {
    constructor() {
        this.module = $(".moduleCenterInformation").last();
        this.initButtons();
    }

    initButtons() {
        this.module[0].querySelectorAll('.moduleCenterInformationPackButton').forEach((el) => {
            el.addEventListener('click', (e) => {
                CompPopup.createConfirmation("Confirme ton achat pour recevoir le pack de démarrage !", () => {
                    this.buy(el);
                }, () => {

                });
            });
        });
    }

    buy(el) {
        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/pack/ActionBuyPack.php`,
            data: {
                "id": el.getAttribute('data-id')
            },
            dataType: "json",

            success: (json) => {
                CompNotification.create("Billy", json.message, undefined, undefined, json.error);
                ModuleCenter.updateCurrencies();
            }
        });
    }
}