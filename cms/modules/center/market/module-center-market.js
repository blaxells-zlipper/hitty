import {CompRoutabs} from "../../../assets/comp/routabs/comp-routabs.js";
import {CompRoutabsResearch} from "../../../assets/comp/routabs/research/comp-routabs-research.js";
import {Config} from "../../../app/configs/config.js";

export class ModuleCenterMarket {
    module;
    router;

    constructor() {
        this.module = $(".moduleCenterMarket").last();
        this.router = null;

        this.initRoutes();
        this.initSearch();
    }

    initRoutes() {
        this.router = new CompRoutabs(this.module, this.module.find('.moduleCenterMarketContent'), [
            {
                selector: ".moduleCenterMarketHighMenuButtonRares",
                module: `${Config.url}/modules/center/market/rares/ModuleCenterMarketRares.php`
            },
            {
                selector: ".moduleCenterMarketHighMenuButtonBadges",
                module: `${Config.url}/modules/center/market/badges/ModuleCenterMarketBadges.php`
            },
            {
                selector: ".moduleCenterMarketHighMenuButtonRooms",
                module: `${Config.url}/modules/center/market/rooms/ModuleCenterMarketRooms.php`
            }
        ], true, true);

        CompRoutabs.globalId("moduleCenterMarket", this.router);
    }

    initSearch() {
        new CompRoutabsResearch(this.module.find('.moduleCenterMarketContent'), this.module.find('.moduleCenterMarketHighMenuSearchBar'), () => this.router.currentRoute.module + '?search=');
    }
}