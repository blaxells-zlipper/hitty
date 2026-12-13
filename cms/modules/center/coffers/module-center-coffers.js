import {CompNotification} from "../../../assets/comp/notification/comp-notification.js";
import {ModuleCenter} from "../module-center.js";
import {Config} from "../../../app/configs/config.js";

export class ModuleCenterCoffers {
    module;
    background;
    items;
    closeButton;
    buyButton;

    constructor() {
        this.module = $(".moduleCenterCoffers").last();
        this.background = $(".moduleCenterCoffersBackground").last();
        this.items = $(".moduleCenterCoffersBackgroundItems").last();
        this.closeButton = $(".moduleCenterCoffersBackgroundClose").last();
        this.buyButton = $(".moduleCenterCoffersBackgroundBuy").last();

        $("body").off("click", ".moduleCenterCoffersBubblesClick");
        $('body').on('click', '.moduleCenterCoffersBubblesClick', (e) => {
            let element = $(e.currentTarget);

            if (!element.hasClass("moduleCenterCoffersOpen")) {
                this.openCoffer(element);
            }
        });
    }

    openCoffer(element) {
        this.background.css({display: "block"});
        element.css({transition: "0s", transform: "scale(0)"});
        element.addClass("moduleCenterCoffersOpen");

        setTimeout(() => {
            element.css({transition: "1s", transform: "scale(1)"});
        }, 1);

        this.closeButton.click(() => this.closeCoffer(element));
        this.buyButton.click(() => this.buyCoffer(element));
    }

    closeCoffer(element) {
        this.buyButton.unbind();
        this.closeButton.unbind();

        element.css({transition: "0s", top: "", transform: "scale(1)"});
        element.removeClass("moduleCenterCoffersOpen");
        this.background.css({display: "none"});
        this.buyButton.css({display: "flex", transform: ""});
        this.items.html("");
        this.items.css({display: "none", transform: "scale(0)"});
    }

    buyCoffer(element) {
        this.buyButton.css({transform: "scale(0)", transition: "0.5s"});
        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/coffers/ActionBuyCoffer.php`,
            data: {
                id: element.attr("data-id")
            },
            dataType: "json",
            success: (json) => {
                if (json.error) {
                    CompNotification.create("Billy", json.message, undefined, undefined, json.error);
                } else {
                    let animations = 0;
                    let interval = setInterval(() => {
                        if (animations >= 8) {
                            clearInterval(interval);
                            this.items.css({display: "flex"});
                            setTimeout(() => this.items.css({transform: "scale(1)", transition: "1s"}), 1);
                            JSON.parse(json['rares']).forEach((rare) => {
                                this.items.append(`<img class="moduleCenterCoffersBackgroundImg" src="${rare}"/>`);
                            });
                            ModuleCenter.updateCurrencies();
                        }
                        if ((animations % 2) === 1) {
                            element.css({transition: "0.2s", top: "+=50px"});
                        } else {
                            element.css({transition: "0.2s", top: "-=50px"});
                        }
                        animations++;
                    }, 120);
                }
            },
        });
    }
}