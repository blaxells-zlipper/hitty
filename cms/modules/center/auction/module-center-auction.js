import {CompRoutabs} from "../../../assets/comp/routabs/comp-routabs.js";
import {Config} from "../../../app/configs/config.js";
import {CompRoutabsResearch} from "../../../assets/comp/routabs/research/comp-routabs-research.js";

export class ModuleCenterAuction {
    module;
    router = null;

    constructor() {
        this.module = $(".moduleCenterAuction").last();
        this.router = null;

        this.initRoutes();
        this.initSearch();
    }

    initRoutes() {
        this.router = new CompRoutabs(this.module, this.module.find('.moduleCenterAuctionContent'), [
            {
                selector: ".moduleCenterAuctionHighMenuButtonRares",
                module: `${Config.url}/modules/center/auction/rares/ModuleCenterAuctionRares.php`
            },
            {
                selector: ".moduleCenterAuctionHighMenuButtonBadges",
                module: `${Config.url}/modules/center/auction/badges/ModuleCenterAuctionBadges.php`
            }
        ], true, true);

        CompRoutabs.globalId("moduleCenterAuction", this.router);
    }

    initSearch() {
        new CompRoutabsResearch(this.module.find('.moduleCenterAuctionContent'), this.module.find('.moduleCenterAuctionHighMenuSearchBar'), () => this.router.currentRoute.module + '?search=');
    }
}