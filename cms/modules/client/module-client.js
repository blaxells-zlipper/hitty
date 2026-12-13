import {CompTabs} from "../../assets/comp/tabs/comp-tabs.js";
import {CompHabblet} from "../../assets/comp/habblet/comp-habblet.js";

export class ModuleClient {
    static module;
    static moduleProfileSsoTicket;
    static moduleClientPlayerId;
    static moduleProfileHabbletTicket;

    static init() {
        this.module = $(".ModuleClient").last();
        this.moduleProfileSsoTicket = this.module.find(".ModuleClientSsoTicket").html();
        this.moduleClientPlayerId = this.module.find(".ModuleClientPlayerId").html();
        this.moduleProfileHabbletTicket = this.module.find(".ModuleClientHabbletTicket").html();

        this.initButtons();
        this.initHabblet();
    }

    static initButtons() {
        this.module.find(".Profile").click(() => CompTabs.createProfile(this.moduleClientPlayerId));
        this.module.find('.ModuleClientMenuReduce').click(() => {
            if (!this.module[0].querySelector('.ModuleClientMenuReduce').classList.contains('closed')) {
                this.module[0].querySelector('.ModuleClientMenuReduce').classList.add('closed');
                this.module.find('.ModuleClientMenu').css('height', '0');
            } else {
                this.module[0].querySelector('.ModuleClientMenuReduce').classList.remove('closed');
                this.module.find('.ModuleClientMenu').css('height', '85px');
            }
        });
    }

    static initHabblet() {
        setTimeout(() => CompHabblet.init(this.moduleProfileHabbletTicket), 100);
    }

    static joinLinkedRoom(roomId) {
        setTimeout(() => CompHabblet.sendJoinRoom(roomId), 10000);
    }
}