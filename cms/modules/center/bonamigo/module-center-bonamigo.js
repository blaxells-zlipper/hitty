import {ModuleCenter} from "../module-center.js";
import {Config} from "../../../app/configs/config.js";
import {CompNotification} from "../../../assets/comp/notification/comp-notification.js";

export class ModuleCenterBonamigo {
    module;

    bubbles;

    constructor() {
        this.module = $(".moduleCenterBonamigoContainer").last();
        this.bubbles = [];
        let bubbles = this.module.find(".moduleCenterBonamigoBubble");
        bubbles.each(value => {
            let bubble = $(bubbles[value]);
            this.bubbles.push(bubble);
        });

        let cityCashButton = this.module.find(".bonamigoCityCashs").last();
        cityCashButton.click(() => this.play(cityCashButton, "citycashs"));

        let diamondsButton = this.module.find(".bonamigoDiamants").last();
        diamondsButton.click(() => this.play(diamondsButton, "diamants"));
    }

    play(button, monnaie) {
        if (!button.attr("action")) {
            $.ajax({
                type: "POST",
                url: `${Config.url}/modules/center/action/bonamigo/ActionBuyBonamigo.php`,
                dataType: "json",
                data: {
                    monnaie: monnaie
                },

                success: (json) => {
                    if (json.error) {
                        CompNotification.create("Billy", json.message, undefined, undefined, json.error);
                    } else {
                        button.attr("action", "ok");

                        this.bubbles.forEach(bubble => bubble.removeClass("moduleCenterBonamigoBubbleSelected"));
                        let count = 0;
                        let interval = setInterval(() => {
                            this.randomScale();
                            if (count === 8) {
                                clearInterval(interval);
                                this.setScale();

                                let winBubble = this.bubbles.find(value => parseInt(value.attr("data-id")) === json.id);
                                winBubble.addClass("moduleCenterBonamigoBubbleSelected");
                                winBubble.css({transition: "0.25s", transform: "scale(1)"});
                                winBubble.get(0).scrollIntoView({behavior: 'smooth'});

                                setTimeout(() => {
                                    this.removeScale();
                                    setTimeout(() => {
                                        button.removeAttr("action");


                                    }, 250);
                                }, 1000);
                            }

                            count++;
                        }, 250);

                        ModuleCenter.updateCurrencies();
                    }
                }
            });
        }
    }

    removeScale() {
        this.bubbles.forEach((bubble) => {
            bubble.css({transition: "0.25s", transform: "scale(1)"});
        });
    }

    setScale() {
        this.bubbles.forEach((bubble) => {
            bubble.css({transition: "0.25s", transform: "scale(0)"});
        });
    }

    randomScale() {
        this.bubbles.forEach((bubble) => {
            if (Math.floor(Math.random() * 2) === 1) {
                bubble.css({transition: "0.25s", transform: "scale(0)"});
            } else {
                bubble.css({transition: "0.25s", transform: "scale(1)"});
            }
        });
    }
}