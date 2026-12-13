import {CompTabs} from "../../../assets/comp/tabs/comp-tabs.js";

export class ModuleProfileFriends {
    module;

    constructor() {
        this.module = $(".moduleProfileFriends").last();

        this.init();
    }

    init() {
        let boxes = this.module.find(".moduleProfileFriendsBox");
        boxes.each((x) => {
            let button = boxes[x];
            let playerId = button.getAttribute("data-id");

            button.addEventListener("click", () => {
                CompTabs.createProfile(playerId);
            });
        });
    }
}

new ModuleProfileFriends();