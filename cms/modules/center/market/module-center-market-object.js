import {CompPopup} from "../../../assets/comp/popup/comp-popup.js";
import {CompMasonry} from "../../../assets/comp/mansory/comp-masonry.js";
import {Config} from "../../../app/configs/config.js";

export class ModuleCenterMarketObject {
    constructor() {
        $("body").off("click", ".moduleCenterMarketObject");
        $('body').on('click', '.moduleCenterMarketObject', (element) => {
            let id = element.currentTarget.getAttribute('data-id');
            let type = element.currentTarget.getAttribute('data-type');
            let venteId = element.currentTarget.getAttribute('data-venteId');

            let popup = CompPopup.create(`${Config.url}/modules/center/popup/object/ModuleCenterPopupObject.php?id=` + id + `&type=` + type + `&page=market&venteId=` + venteId, "32_icon_center", "Marché", 520, 650, id);
        });

        CompMasonry.start("moduleCenterMarketRareContainer", "moduleCenterMarketRareBubbles");
    }
}