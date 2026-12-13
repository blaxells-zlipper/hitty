import {CompPopup} from "../../../assets/comp/popup/comp-popup.js";
import {CompMasonry} from "../../../assets/comp/mansory/comp-masonry.js";
import {Config} from "../../../app/configs/config.js";

export class ModuleCenterInventoryObject {
    constructor() {
        $("body").off("click", ".moduleCenterInventoryObject");
        $('body').on('click', '.moduleCenterInventoryObject', (element) => {
            let id = element.currentTarget.getAttribute('data-id');
            let type = element.currentTarget.getAttribute('data-type');
            let bubble = $(element.currentTarget);

            let popup = CompPopup.create(`${Config.url}/modules/center/popup/object/ModuleCenterPopupObject.php?id=` + id + `&type=` + type + `&page=inventory`, "32_icon_center", "Inventaire", 520, 650, id);
        });

        CompMasonry.start("moduleCenterInventoryRareContainer", "moduleCenterInventoryRareBubbles");
    }
}