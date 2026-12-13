import {CompPopup} from "../../../assets/comp/popup/comp-popup.js";
import {Config} from "../../../app/configs/config.js";

export class ModuleCenterAuctionItem {
    constructor() {
        $("body").off("click", ".moduleCenterAuctionButtonAuctionBox");
        $('body').on('click', '.moduleCenterAuctionButtonAuctionBox', (element) => {
            let id = element.currentTarget.getAttribute('data-id');
            let type = element.currentTarget.getAttribute('data-type');
            let objectId = element.currentTarget.getAttribute('data-objectId');

            let popup = CompPopup.create(`${Config.url}/modules/center/popup/object/ModuleCenterPopupObject.php?id=` + objectId + `&type=` + type + `&page=auction&auctionId=` + id, "32_icon_center", "Enchérir", 520, 650, objectId);
        });
    }
}