import {CompNotification} from "../../../../assets/comp/notification/comp-notification.js";
import {ModuleCenter} from "../../module-center.js";
import {Config} from "../../../../app/configs/config.js";

export class ModuleCenterInventorySells {
    constructor() {
        let body = $("body");
        body.off("click", ".moduleCenterInventorySellsGiveButtonMarket");
        $('body').on('click', '.moduleCenterInventorySellsGiveButtonMarket', (element) => {
            let id = element.currentTarget.getAttribute('data-id');
            let status = element.currentTarget.getAttribute('data-status');
            let type = element.currentTarget.getAttribute('data-type');
            let bubble = $(".moduleCenterInventorySellsBubble-" + id);

            $(element.currentTarget).find(".moduleCenterInventorySellsGiveButtonText").html('Chargement...');

            if (type === "r") {
                status === "1" ? this.rareRemove(bubble, id) : this.rareReward(bubble, id);
            } else if (type === "b") {
                status === "1" ? this.badgeRemove(bubble, id) : this.badgeReward(bubble, id);
            }
        });

        body.off("click", ".moduleCenterInventorySellsGiveButtonAuction");
        body.on('click', '.moduleCenterInventorySellsGiveButtonAuction', (element) => {
            let id = element.currentTarget.getAttribute('data-id');
            let type = element.currentTarget.getAttribute('data-type');
            let bubble = $(".moduleCenterInventorySellsBubbleAuction-" + id);

            $(element.currentTarget).find(".moduleCenterInventorySellsGiveButtonText").html('Chargement...');
            this.auctionEnd(bubble, id, type);
        });

        body.off("click", ".moduleCenterInventorySellsGiveButtonRoom");
        body.on('click', '.moduleCenterInventorySellsGiveButtonRoom', (element) => {
            let id = element.currentTarget.getAttribute('data-id');
            let bubble = $(".moduleCenterInventorySellsBubbleRoom-" + id);
            $(element.currentTarget).find(".moduleCenterInventorySellsGiveButtonText").html('Chargement...');

            this.roomRemove(bubble, id);
        });
    }

    badgeReward(bubble, id) {
        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/market/badge/ActionMarketBadgeReward.php`,
            data: {
                sell: id
            },
            dataType: "json",
            success: (json) => {
                CompNotification.create("Billy", json.message, undefined, undefined);
                if (json.reponse === "success") {
                    bubble.remove();
                    ModuleCenter.updateCurrencies();
                }
            }
        });
    }

    badgeRemove(bubble, id) {
        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/market/badge/ActionMarketBadgeRemove.php`,
            data: {
                sell: id
            },
            dataType: "json",
            success: (json) => {
                CompNotification.create("Billy", json.message, undefined, undefined);
                if (json.reponse === "success") {
                    bubble.remove();
                    ModuleCenter.updateCurrencies();
                }
            }
        });
    }

    rareRemove(bubble, id) {
        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/market/rare/ActionMarketRareRemove.php`,
            data: {
                sell: id
            },
            dataType: "json",
            success: (json) => {
                CompNotification.create("Billy", json.message, undefined, undefined);
                if (json.reponse === "success") {
                    bubble.remove();
                    ModuleCenter.updateCurrencies();
                }
            }
        });
    }

    rareReward(bubble, id) {
        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/market/rare/ActionMarketRareReward.php`,
            data: {
                sell: id
            },
            dataType: "json",
            success: (json) => {
                CompNotification.create("Billy", json.message, undefined, undefined);
                if (json.reponse === "success") {
                    bubble.remove();
                    ModuleCenter.updateCurrencies();
                }
            }
        });
    }

    auctionEnd(bubble, id, type) {
        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/market/auction/ActionMarketAuctionEnd.php`,
            data: {
                id: id,
                type: type
            },
            dataType: "json",
            success: (json) => {
                CompNotification.create("Billy", json.message, undefined, undefined);
                if (json.type === "success") {
                    bubble.remove();
                    ModuleCenter.updateCurrencies();
                }
            }
        });
    }

    roomRemove(bubble, id) {
        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/market/room/ActionMarketRoomRemove.php`,
            data: {
                room: id
            },
            dataType: "json",
            success: (json) => {
                CompNotification.create("Billy", json.message, undefined, undefined);
                console.log(json)
                if (json.type === "success") {
                    bubble.remove();
                    ModuleCenter.updateCurrencies();
                }
            }
        });
    }
}