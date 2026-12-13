import {CompNotification} from "../../../assets/comp/notification/comp-notification.js";
import {CompPopup} from "../../../assets/comp/popup/comp-popup.js";
import {ModuleCenter} from "../module-center.js";
import {Config} from "../../../app/configs/config.js";

export class ModuleCenterCrafting {
    module;

    constructor() {
        this.module = $(".moduleCenterCrafting").last();
        let buttons = this.module.find(".moduleCenterCraftingBtn");
        buttons.each((x) => {
            let button = $(buttons[x]);
            button.click(() => {
                if (!button.attr("crafting")) {
                    button.attr("crafting", "ok");
                    CompPopup.createConfirmation("Tu es certain de vouloir réaliser le craft ?", () => {
                        let reflection = button.find(".moduleCenterCraftingBtnReflection");
                        reflection.css({width: "100%", transition: "2s"});

                        setTimeout(() => {
                            reflection.css({width: "0%", transition: "0s"});
                            button.removeAttr("crafting");

                            $.ajax({
                                type: "POST",
                                url: `${Config.url}/modules/center/action/crafting/ActionMadeCrafting.php`,
                                data: {
                                    id: button.attr("data-id")
                                },
                                dataType: "json",
                                success: (json) => {
                                    CompNotification.create("Billy", json.message, undefined, undefined, json.error);
                                    ModuleCenter.updateCurrencies();
                                }
                            });
                        }, 2000);
                    }, () => {
                        button.removeAttr("crafting");
                    });
                }
            })
        });
    }
}