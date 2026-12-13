import {CompRoutabs} from "../../../assets/comp/routabs/comp-routabs.js";
import {CompRoutabsResearch} from "../../../assets/comp/routabs/research/comp-routabs-research.js";
import {Config} from "../../../app/configs/config.js";

export class ModuleCenterInventory {
    module;
    router = null;

    constructor() {
        this.module = $(".moduleCenterInventory").last();
        this.router = null;

        this.initRoutes();
        this.initSearch();
    }

    initRoutes() {
        this.router = new CompRoutabs(this.module, this.module.find('.moduleCenterInventoryContent'), [
            {
                selector: ".moduleCenterInventoryHighMenuButtonRichess",
                module: `${Config.url}/modules/center/inventory/richess/ModuleCenterInventoryRichess.php`
            },
            {
                selector: ".moduleCenterInventoryHighMenuButtonSells",
                module: `${Config.url}/modules/center/inventory/sells/ModuleCenterInventorySells.php`
            },
            {
                selector: ".moduleCenterInventoryHighMenuButtonHistory",
                module: `${Config.url}/modules/center/inventory/history/ModuleCenterInventoryHistory.php`
            },
            {
                selector: ".moduleCenterInventoryHighMenuButtonRares",
                module: `${Config.url}/modules/center/inventory/rares/ModuleCenterInventoryRares.php`
            },
            {
                selector: ".moduleCenterInventoryHighMenuButtonBadges",
                module: `${Config.url}/modules/center/inventory/badges/ModuleCenterInventoryBadges.php`
            },
            {
                selector: ".moduleCenterInventoryHighMenuButtonRooms",
                module: `${Config.url}/modules/center/inventory/rooms/ModuleCenterInventoryRooms.php`
            },
            {
                selector: ".moduleCenterInventoryHighMenuButtonBanners",
                module: `${Config.url}/modules/center/inventory/banners/ModuleCenterInventoryBanners.php`
            }
        ], true, true);

        CompRoutabs.globalId("moduleCenterInventory", this.router);
    }

    initSearch() {
        new CompRoutabsResearch(this.module.find('.moduleCenterInventoryContent'), this.module.find('.moduleCenterInventoryMenuSearchBar'), () => this.router.currentRoute.module + '?search=');
    }
}