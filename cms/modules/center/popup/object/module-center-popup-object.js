import {CompNotification} from "../../../../assets/comp/notification/comp-notification.js";
import {CompPopup} from "../../../../assets/comp/popup/comp-popup.js";
import {CompRoutabs} from "../../../../assets/comp/routabs/comp-routabs.js";
import {ModuleCenter} from "../../module-center.js";
import {CompHabblet} from "../../../../assets/comp/habblet/comp-habblet.js";
import {CompTabs} from "../../../../assets/comp/tabs/comp-tabs.js";
import {Config} from "../../../../app/configs/config.js";

export class ModuleCenterPopupObject {
    module;
    moduleCenterPopupObjectId;
    moduleCenterPopupObjectType;
    moduleCenterInventoryKey = "moduleCenterInventory";

    constructor() {
        this.module = $(".moduleCenterPopupObject").last();
        this.moduleCenterPopupObjectId = this.module.find(".moduleCenterPopupObjectId").html()
        this.moduleCenterPopupObjectType = this.module.find(".moduleCenterPopupObjectType").html()

        this.initMarketBuy();
        this.initMarket();
        this.initRoomTransfer();
        this.initSpeedSell();
        this.initAuction();
        this.initAuctionBid();
        this.initLimitedStack();

        let buttons = this.module.find(".moduleCenterPopupObjectOwnerContainer");
        buttons.each((x) => {
            let button = $(buttons[x]);
            button.click(() => CompTabs.createProfile(button.attr("data-id")));
        });
    }

    initMarketBuy() {
        let objectMarketBuyButton = this.module.find(".objectMarketBuyButton");
        let venteId = this.module.find(".moduleCenterPopupVenteId").html();

        objectMarketBuyButton.click(() => {
            this.setButtonLoading(objectMarketBuyButton);
            let url;
            switch (this.moduleCenterPopupObjectType) {
                case "rare":
                    url = `${Config.url}/modules/center/action/market/rare/ActionMarketRareBuy.php`;
                    break;
                case "badge":
                    url = `${Config.url}/modules/center/action/market/badge/ActionMarketBadgeBuy.php`;
                    break;
                case "room":
                    url = `${Config.url}/modules/center/action/market/room/ActionMarketRoomBuy.php`;
                    break;
            }

            $.ajax({
                type: "POST",
                url: url,
                data: {
                    item: venteId
                },
                dataType: "json",
                success: (json) => {
                    CompNotification.create("Billy", json.message, undefined, undefined);
                    if (json['type'] === "success") {
                        CompPopup.removeId(this.moduleCenterPopupObjectId);
                        CompRoutabs.globalReload("moduleCenterMarket");
                        ModuleCenter.updateCurrencies();
                    }
                }
            });

            this.remButtonLoading(objectMarketBuyButton);
        });

        let objectMarketVisitRoom = this.module.find(".moduleCenterPopupObjectVisitRoom");
        objectMarketVisitRoom.click(() => {
            CompHabblet.sendJoinRoom(objectMarketVisitRoom.attr("data-id"));
        });
    }

    initAuctionBid() {
        let objectAuctionButton = this.module.find(".objectAuctionBidButton");
        let objectAuctionPrice = this.module.find(".objectAuctionBidPrice");

        let auctionId = this.module.find(".moduleCenterPopupAuctionId").html();
        let auctionType = this.moduleCenterPopupObjectType === "rare" ? 1 : 2;

        objectAuctionButton.click(() => {
            this.setButtonLoading(objectAuctionButton);

            $.ajax({
                type: "POST",
                url: `${Config.url}/modules/center/action/market/auction/ActionMarketAuctionBid.php`,
                data: {
                    id: auctionId,
                    type: auctionType,
                    diamonds: objectAuctionPrice.val()
                },
                dataType: "json",
                success: (json) => {
                    CompNotification.create("Billy", json.message, undefined, undefined);
                    if (json['type'] === "success") {
                        CompPopup.removeId(this.moduleCenterPopupObjectId);
                        CompRoutabs.globalReload("moduleCenterAuction");
                        ModuleCenter.updateCurrencies();
                    }
                }
            });

            this.remButtonLoading(objectAuctionButton);
        });
    }

    initAuction() {
        let objectAuctionButton = this.module.find(".objectAuctionButton");
        let objectAuctionPrice = this.module.find(".objectAuctionPrice");

        objectAuctionButton.click(() => {
            this.setButtonLoading(objectAuctionButton);

            $.ajax({
                type: "POST",
                url: `${Config.url}/modules/center/action/market/auction/ActionMarketAuctionCreate.php`,
                data: {
                    contentId: this.moduleCenterPopupObjectId,
                    contentType: this.moduleCenterPopupObjectType,
                    diamonds: objectAuctionPrice.val()
                },
                dataType: "json",
                success: (json) => {
                    CompNotification.create("Billy", json.message, undefined, undefined);
                    if (json['type'] === "success") {
                        CompPopup.removeId(this.moduleCenterPopupObjectId);
                        CompRoutabs.globalReload(this.moduleCenterInventoryKey);
                        ModuleCenter.updateCurrencies();
                    }
                }
            });

            this.remButtonLoading(objectAuctionButton);
        });
    }

    initSpeedSell() {
        let objectSpeedQuantity = this.module.find(".objectSpeedQuantity");
        let objectSpeedPrice = this.module.find(".objectSpeedPrice");
        let objectSpeedPriceValue = parseInt(objectSpeedPrice.val());
        let objectSpeedButton = this.module.find(".objectSpeedButton");

        objectSpeedQuantity.on("keyup", function () {
            let val = parseInt(objectSpeedQuantity.val());
            if (Number.isNaN(val)) {
                val = 1;
            }

            objectSpeedPrice.val(val * objectSpeedPriceValue + " diamants");
        });

        objectSpeedButton.click(() => {
            let val = parseInt(objectSpeedQuantity.val());
            if (Number.isNaN(val)) {
                val = 1;
            }

            this.setButtonLoading(objectSpeedButton);
            this.speedSellRare(val);
            this.remButtonLoading(objectSpeedButton);
        });
    }

    initLimitedStack() {
        let limitedNumber = this.module.find(".limitedNumber");
        let limitedButton = this.module.find(".limitedButton");

        limitedButton.click(() => {
            this.setButtonLoading(limitedButton);
            $.ajax({
                type: "POST",
                url: `${Config.url}/modules/center/action/inventory/ActionCreateLimitedItem.php`,
                data: {
                    baseItem: this.moduleCenterPopupObjectId,
                    limitedNumber: limitedNumber.val()
                },
                dataType: "json",
                success: (json) => {
                    CompNotification.create("Billy", json.message, undefined, undefined);
                    if (json['reponse'] === "success") {
                        CompPopup.removeId(this.moduleCenterPopupObjectId);
                        CompRoutabs.globalReload(this.moduleCenterInventoryKey);
                    }
                }
            });
            this.remButtonLoading(limitedButton);
        });
    }

    initMarket() {
        this.module.find(".objectMarketButton").click((btn) => {
            let button = $(btn.currentTarget);
            if (!this.isButtonLoading(button)) {
                let price = this.module.find(".objectMarketPrice").val();
                let quantity = this.module.find(".objectMarketQuantity").val();

                this.setButtonLoading(button);

                switch (this.moduleCenterPopupObjectType) {
                    case "badge":
                        this.placeBadge(price);
                        break;
                    case "room":
                        this.placeRoom(price);
                        break;
                    default:
                        this.placeRare(quantity, price);
                        break;
                }

                this.remButtonLoading(button);
            }
        });
    }

    initRoomTransfer() {
        this.module.find(".objectTransferButton").click((btn) => {
            let button = $(btn.currentTarget);
            if (!this.isButtonLoading(button)) {
                let username = this.module.find(".objectTransferUsername").val();

                this.setButtonLoading(button);

                if (this.moduleCenterPopupObjectType === "room") {
                    this.transferRoom(username);
                } else if (this.moduleCenterPopupObjectType === "badge") {
                    this.transferBadge(username);
                }

                this.remButtonLoading(button);
            }
        });
    }

    transferRoom(username) {
        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/inventory/ActionGiveRoom.php`,
            data: {
                roomid: this.moduleCenterPopupObjectId,
                username: username
            },
            dataType: "json",
            success: (json) => {
                CompNotification.create("Billy", json.message, undefined, undefined);
                if (json['type'] === "success") {
                    CompPopup.removeId(this.moduleCenterPopupObjectId);
                    CompRoutabs.globalReload(this.moduleCenterInventoryKey);
                    ModuleCenter.updateCurrencies();
                }
            }
        });
    }

    transferBadge(username) {
        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/inventory/ActionGiveBadge.php`,
            data: {
                badgeid: this.moduleCenterPopupObjectId,
                username: username
            },
            dataType: "json",
            success: (json) => {
                CompNotification.create("Billy", json.message, undefined, undefined);
                if (json['type'] === "success") {
                    CompPopup.removeId(this.moduleCenterPopupObjectId);
                    CompRoutabs.globalReload(this.moduleCenterInventoryKey);
                    ModuleCenter.updateCurrencies();
                }
            }
        });
    }

    placeBadge(price) {
        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/market/badge/ActionMarketBadgePlace.php`,
            data: {
                item: this.moduleCenterPopupObjectId,
                diamants: price
            },
            dataType: "json",
            success: (json) => {
                CompNotification.create("Billy", json.message, undefined, undefined);
                if (json['reponse'] === "success") {
                    CompPopup.removeId(this.moduleCenterPopupObjectId);
                    CompRoutabs.globalReload(this.moduleCenterInventoryKey);
                    ModuleCenter.updateCurrencies();
                }
            }
        });
    }

    placeRoom(price) {
        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/market/room/ActionMarketRoomPlace.php`,
            data: {
                roomid: this.moduleCenterPopupObjectId,
                diamants: price
            },
            dataType: "json",
            success: (json) => {
                CompNotification.create("Billy", json.message, undefined, undefined);
                if (json['type'] === "success") {
                    CompPopup.removeId(this.moduleCenterPopupObjectId);
                    CompRoutabs.globalReload(this.moduleCenterInventoryKey);
                    ModuleCenter.updateCurrencies();
                }
            }
        });
    }

    placeRare(quantity, price) {
        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/market/rare/ActionMarketRarePlace.php`,
            data: {
                item: this.moduleCenterPopupObjectId,
                quantity: quantity,
                diamants: price
            },
            dataType: "json",
            success: (json) => {
                CompNotification.create("Billy", json.message, undefined, undefined);
                if (json['reponse'] === "success") {
                    CompPopup.removeId(this.moduleCenterPopupObjectId);
                    CompRoutabs.globalReload(this.moduleCenterInventoryKey);
                    ModuleCenter.updateCurrencies();
                }
            }
        });
    }

    speedSellRare(quantity) {
        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/market/rare/ActionMarketRareSpeedSell.php`,
            data: {
                item: this.moduleCenterPopupObjectId,
                quantity: quantity
            },
            dataType: "json",
            success: (json) => {
                CompNotification.create("Billy", json.message, undefined, undefined);
                if (json['reponse'] === "success") {
                    CompPopup.removeId(this.moduleCenterPopupObjectId);
                    CompRoutabs.globalReload(this.moduleCenterInventoryKey);
                    ModuleCenter.updateCurrencies();
                }
            }
        });
    }

    isButtonLoading(button) {
        return button.attr("savedText");
    }

    setButtonLoading(button) {
        let text = button.find(".moduleCenterPopupObjectButtonText");
        button.attr("savedText", text.html());
        text.html("...");
    }

    remButtonLoading(button) {
        let text = button.find(".moduleCenterPopupObjectButtonText");
        text.html(button.attr("savedText"));

        button.removeAttr("savedText");
    }
}