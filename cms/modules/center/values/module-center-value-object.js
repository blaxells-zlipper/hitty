import {CompPopup} from "../../../assets/comp/popup/comp-popup.js";
import {CompMasonry} from "../../../assets/comp/mansory/comp-masonry.js";
import {Config} from "../../../app/configs/config.js";

export class ModuleCenterValueObject {
    constructor() {
        $("body").off("click", ".moduleCenterValueObject");
        $('body').on('click', '.moduleCenterValueObject', (element) => {
            let id = element.currentTarget.getAttribute('data-id');
            let type = element.currentTarget.getAttribute('data-type');
            let popup = CompPopup.create(`${Config.url}/modules/center/popup/object/ModuleCenterPopupObject.php?id=` + id + "&type=" + type + "&page=values", "32_icon_center", "Marché", 520, 650, id);
        });

        CompMasonry.start("moduleCenterValueRareContainer", "moduleCenterValueRareBubbles");
    }
}