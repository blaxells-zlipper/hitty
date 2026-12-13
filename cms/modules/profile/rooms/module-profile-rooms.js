import {CompHabblet} from "../../../assets/comp/habblet/comp-habblet.js";

export class ModuleProfileRooms {
    module;

    constructor() {
        this.module = $(".moduleProfileRooms").last();

        this.init();
    }

    init() {
        let roomsCases = this.module.find(".moduleProfileRoomsBox");
        roomsCases.each((x) => {
            let roomCase = roomsCases[x];
            let roomId = roomCase.getAttribute("data-room");
            roomCase.addEventListener("click", () => {
                CompHabblet.sendJoinRoom(roomId);
            });
        });
    }
}

new ModuleProfileRooms();