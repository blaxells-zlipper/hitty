import {CompRoutabs} from "../../assets/comp/routabs/comp-routabs.js";
import {Config} from "../../app/configs/config.js";

export class ModuleCenter {
    module;

    constructor() {
        this.module = $(".moduleCenter").last();
        this.initRoutes();
    }

    initRoutes() {
        let routes = [];

        routes = [
            {
                selector: ".ModuleCenterBtnInfo",
                module: `${Config.url}/modules/center/informations/ModuleCenterInformations.php`
            },
            {
                selector: ".ModuleCenterBtnClub",
                module: `${Config.url}/modules/center/club/ModuleCenterClub.php`
            },
            {
                selector: ".ModuleCenterBtnValue",
                module: `${Config.url}/modules/center/values/ModuleCenterValue.php`
            },
            {
                selector: ".ModuleCenterBtnMarket",
                module: `${Config.url}/modules/center/market/ModuleCenterMarket.php`
            },
            {
                selector: ".ModuleCenterBtnAuction",
                module: `${Config.url}/modules/center/auction/ModuleCenterAuction.php`
            },
            {
                selector: ".ModuleCenterBtnCrafting",
                module: `${Config.url}/modules/center/crafting/ModuleCenterCrafting.php`
            },
            {
                selector: ".ModuleCenterBtnBonamigo",
                module: `${Config.url}/modules/center/bonamigo/ModuleCenterBonamigo.php`
            },
            {
                selector: ".ModuleCenterBtnCoffers",
                module: `${Config.url}/modules/center/coffers/ModuleCenterCoffers.php`
            },
            {
                selector: ".ModuleCenterBtnBadges",
                module: `${Config.url}/modules/center/badges/ModuleCenterBadges.php`
            },
            {
                selector: ".ModuleCenterBtnCatalog",
                module: `${Config.url}/modules/center/catalog/ModuleCenterCatalog.php`
            },
            {
                selector: ".ModuleCenterBtnBox",
                module: `${Config.url}/modules/center/box/ModuleCenterBox.php`
            }
        ];

        if ($(".moduleCenterBtnInventory")[0]) {
            routes.push({
                selector: ".moduleCenterBtnInventory",
                module: `${Config.url}/modules/center/inventory/ModuleCenterInventory.php`
            });
        }

        new CompRoutabs(this.module, this.module.find(".moduleCenterMenuRight"), routes, true);
    }

    static updateCurrencies() {
        let animate = (currency) => {
            currency.animate({marginLeft: "-=5px"}, 70);
            currency.animate({marginLeft: "+=5px"}, 70);
        };

        let cityCashText = $(".moduleCenterMenuBoxMonneyCityCashText").last();
        let diamondsText = $(".moduleCenterMenuBoxMonneyDiamondsText").last();

        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/inventory/ActionGetCurrency.php`,
            dataType: "json",
            success: (json) => {
                animate(cityCashText);
                animate(diamondsText);

                cityCashText.html(json['citycashs']);
                diamondsText.html(json['diamonds']);

                if (window['websiteUpdateCurrencies']) {
                    window['websiteUpdateCurrencies'](json['citycashs'], json['diamonds']);
                }
            }
        });
    }
}