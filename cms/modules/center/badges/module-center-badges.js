import {CompNotification} from "../../../assets/comp/notification/comp-notification.js";
import {CompPopup} from "../../../assets/comp/popup/comp-popup.js";
import {ModuleCenter} from "../module-center.js";
import {Config} from "../../../app/configs/config.js";

export class ModuleCenterBadges {
    module;

    constructor() {
        this.module = $(".moduleCenterBadge").last();
        this.initButtons();
        this.addBadgeFunctions();
    }

    initButtons() {
        this.module[0].querySelectorAll('.moduleCenterBadgeBubblesLittle').forEach((el) => {
            el.addEventListener('click', (e) => {
                CompPopup.createConfirmation("Es-tu sûr de vouloir effectuer cet achat ?", () => {
                    this.buy(el);
                }, () => {

                });
            });
        });
    }

    addBadgeFunctions() {
        window.OpenMyBadgeBackground = function() {
            $("#b179x").show();
            $("img").each(function () {
                $(this).attr('src', $(this).data('src'));
            });
        }

        window.CloseMyBadgeBackground = function() {
            $("#b179x").hide();
        }

        window.MyBadgeBackground = function(num) {
            $("#b187").css({background: "url(../../../assets/img/badge-perso/" + num + ".png)"});
            $("#mybfond").attr('value', num);
        }

        window.CloseMyBadgeDirection = function() {
            $("#b179u").hide();
        }

        window.OpenMyBadgeDirection = function() {
            $("#b179u").show();
        }

        window.MyBadgeDirection = function(num, img) {
            $("#b187img").attr('src', img);
            $("#mybdirection").attr('value', num);
        }

        window.BuyMyBadge = function() {
            const badgeButton = document.querySelector('.buyBadgeButton');

            $(".moduleCenterBadgeContainerCreateBoxPersoBuyText").text("Chargement...");
            var description = $("#mybdescription").val(),
                titre = $("#mybtitre").val(),
                fond = $("#mybfond").attr('value'),
                look = $("#b187img").attr('src'),
                direction = $("#mybdirection").attr('value');

                $.ajax({
                    type: "POST",
                    url: "./modules/center/action/badges/ActionBuyMyBadge.php",
                    data: {
                        description: description,
                        titre: titre,
                        fond: fond,
                        look: look,
                        direction: direction
                    },
                    dataType: 'json',
                    success: function (json) {
                        $(".moduleCenterBadgeContainerCreateBoxPersoBuyText").text("Acheter mon badge");
                        CompNotification.create("Billy", json.message, undefined, undefined, json.type === 'error');
                        ModuleCenter.updateCurrencies();
                    },
                    error: function(xhr, status, error) {
                        $(".moduleCenterBadgeContainerCreateBoxPersoBuyText").text("Acheter mon badge");
                        CompNotification.create("Billy", "Ton badge a bien été acheté", undefined, undefined, true);
                        ModuleCenter.updateCurrencies();
                    }
                });
        }
    }

    buy(el) {
        const offerId = el.id.replace('badgeoffer-', '');
        const bodyData = new FormData();
        bodyData.append('id', offerId);

        const oldHTML = el.querySelector('.moduleCenterBadgePriceBox').innerHTML;
        el.querySelector('.moduleCenterBadgePriceBox').innerHTML = '<div class="moduleCenterBadgePriceBoxText Other">Chargement...</div>';
        fetch(`${Config.url}/modules/center/action/badges/ActionBuyBadges.php`, {
            method: 'POST',
            body: bodyData
        }).then((r) => {
            return r.json();
        }).then((data) => {
            el.querySelector('.moduleCenterBadgePriceBox').innerHTML = oldHTML;
            CompNotification.create("Billy", data.message, undefined, undefined, data.error);

            ModuleCenter.updateCurrencies();
        });
    }
}