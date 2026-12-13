import {CompRoutabsResearch} from "../../assets/comp/routabs/research/comp-routabs-research.js";
import {Config} from "../../app/configs/config.js";

export class News {
    constructor() {
        new CompRoutabsResearch($('.newsBox'), $('.newsSearchBoxWrite'), Config.url + '/website/news/action/ActionNewsSearch.php?search=');
    }
}