import {CompRoutabs} from "../../assets/comp/routabs/comp-routabs.js";
import {Config} from "../../app/configs/config.js";

export class ModuleGamers {
    module;
    tabTitle;
    tabInformationText;

    constructor() {
        this.module = $(".moduleGamer").last();
        this.tabTitle = this.module.find(".moduleGamerMenuTitle").last();
        this.tabInformationText = this.module.find(".moduleGamerInformationText").last();
        this.initRoutes();
        this.initText();
    }

    initRoutes() {
        new CompRoutabs(this.module, this.module.find(".moduleGamerContainer"), [
            {
                selector: ".moduleGamerMenuButtonGamers",
                module: `${Config.url}/modules/gamers/load/ModuleGamersLoadGamers.php`
            },
            {
                selector: ".moduleGamerMenuButtonWealth",
                module: `${Config.url}/modules/gamers/load/ModuleGamersLoadWealth.php`
            },
            {
                selector: ".moduleGamerMenuButtonForum",
                module: `${Config.url}/modules/gamers/load/ModuleGamersLoadForum.php`
            },
            {
                selector: ".moduleGamerMenuButtonActive",
                module: `${Config.url}/modules/gamers/load/ModuleGamersLoadActive.php`
            }
        ]);
    }

    initText() {
        this.module[0].querySelectorAll('.moduleGamerMenuButton').forEach((element) => {
            element.addEventListener("click", () => {
                if (element.classList.contains('moduleGamerMenuButtonGamers')) {
                    this.tabTitle.text("Meilleurs joueurs aux animations");
                    this.tabInformationText.text("Ce classement est destiné aux Pros Gameurs de l'hôtel, les \"PGM\" sont des personnes qui détiennent une popularité et une acquisition extrême des jeux animés par les Animateurs de l'hôtel, tu les retrouveras généralement dans les premières positions. Toi aussi, grâce à cette page, deviens un Gameur et bats des records aux animations !");
                } else if (element.classList.contains('moduleGamerMenuButtonWealth')) {
                    this.tabTitle.text("Joueurs les plus riches");
                    this.tabInformationText.text("Ce classement regroupe les joueurs les plus riches.");
                } else if (element.classList.contains('moduleGamerMenuButtonForum')) {
                    this.tabTitle.text("Joueurs les plus actifs sur le forum");
                    this.tabInformationText.text("Ce classement est destiné aux joueurs ayant posté le plus de commentaires sur le forum dans les divers sujets proposés par les membres de la communauté !");
                } else if (element.classList.contains('moduleGamerMenuButtonActive')) {
                    this.tabTitle.text("Joueurs les plus actifs sur l'hôtel");
                    this.tabInformationText.text("Ce classement est destiné aux joueurs les plus actifs et les plus respectés. Ce classement s'actualise toutes les heures.");
                }
            });
        });
    }
}