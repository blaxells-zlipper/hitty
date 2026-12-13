import {CompRoutabs} from "../../../assets/comp/routabs/comp-routabs.js";
import {CompRoutabsResearch} from "../../../assets/comp/routabs/research/comp-routabs-research.js";
import {Config} from "../../../app/configs/config.js";

export class ModuleCenterValue {
    module;
    router;

    constructor() {
        this.module = $(".moduleCenterValue").last();
        this.router = null;

        this.initRoutes();
        this.initSearch();
    }

    initRoutes() {
        this.router = new CompRoutabs(this.module, this.module.find('.moduleCenterValueContent'), [
            {
                selector: ".moduleCenterValueHighMenuButtonRares",
                module: `${Config.url}/modules/center/values/rares/ModuleCenterValuesRares.php`
            },
            {
                selector: ".moduleCenterValueHighMenuButtonBadges",
                module: `${Config.url}/modules/center/values/badges/ModuleCenterValuesBadges.php`
            }
        ], true, true);
    }

    initSearch() {
        new CompRoutabsResearch(this.module.find('.moduleCenterValueContent'), this.module.find('.moduleCenterValueHighMenuSearchBar'), () => this.router.currentRoute.module + '?search=');
    }
}