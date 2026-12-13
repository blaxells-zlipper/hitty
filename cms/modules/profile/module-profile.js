import {CompRoutabs} from "../../assets/comp/routabs/comp-routabs.js";
import {CompUploader} from "../../assets/comp/uploader/comp-uploader.js";
import {CompButtons} from "../../assets/comp/buttons/comp-buttons.js";
import {CompTabs} from "../../assets/comp/tabs/comp-tabs.js";
import {CompNotification} from "../../assets/comp/notification/comp-notification.js";
import {Config} from "../../app/configs/config.js";

export class ModuleProfile {
    module;
    moduleProfilePlayerId;
    moduleProfilePlayerUsername;
    moduleProfileFigureUrl;
    moduleProfileBannerUrl;
    buttons = false;
    buttonsFloater = undefined;
    moduleBannerUploader = undefined;
    moduleAvatarUploader = undefined;
    router = null;

    constructor() {
        this.module = $(".moduleProfile").last();
        this.moduleProfilePlayerId = parseInt(this.module.find(".ModuleProfilePlayerId").html());
        this.moduleProfilePlayerUsername = this.module.find(".ModuleProfilePlayerUsername").html();
        this.moduleProfileFigureUrl = this.module.find(".ModuleProfileFigureUrl").html().replaceAll("&amp;", "&");
        this.moduleProfileBannerUrl = this.module.find(".ModuleProfileBannerUrl").html().replaceAll("&amp;", "&");
        this.buttons = false;
        this.buttonsFloater = undefined;
        this.moduleBannerUploader = undefined;
        this.moduleAvatarUploader = undefined;

        this.initRoutes();
        this.initUploader();
        if (document.documentElement.classList.contains('mobileApp')) {
            const figure = new URL(this.moduleProfileFigureUrl).searchParams.get('figure');
            this.moduleProfileFigureUrl = `${Config.url}/mobile/avatar-image?head=2&look=${encodeURIComponent(figure || '')}`;
            this.module.find('.AvatarFigure').attr('src', this.moduleProfileFigureUrl).addClass('mobileProfileHead');
            const sections = $('<div class="mobileProfileSections"></div>');
            this.module.find('.moduleProfileMenu').before(sections);
            sections.append(this.module.find('.moduleProfileRightContainerBox'), this.module.find('.moduleProfileMenu'));
            this.module.find('.ModuleProfileAvatarEdition, .ModuleProfileCoverBannerEdition').attr('aria-label', 'Subir imagen');
            this.module.find('.ModuleProfileAvatarDelete, .ModuleProfileCoverBannerDelete').attr({ 'aria-label': 'Eliminar imagen', role: 'button', tabindex: 0 });
            this.module.find('.moduleProfileAvatarEdit, .moduleProfileCoverBannerEdit').each((_, container) => {
                const controls = $(container).children().detach();
                const menu = $('<details class="mobileProfileImageMenu"><summary aria-label="Opciones de imagen"></summary><div class="mobileProfileImageOptions"></div></details>');
                controls.each((index, control) => {
                    $(control).append($('<span></span>').text(index === 0 ? 'Cambiar' : 'Eliminar'));
                    $(control).on('change', () => menu.removeAttr('open'));
                    if (index === 1) $(control).on('click', () => menu.removeAttr('open'));
                });
                menu.find('.mobileProfileImageOptions').append(controls);
                $(container).append(menu);
            });
        }
        this.initFriendButtons();
        this.initRelationsButtons();
        this.initMsgButton();
    }

    initRoutes() {
        this.router = new CompRoutabs(this.module, this.module.find(".moduleProfileTabsContainer"), [{
            selector: ".TabGroups",
            module: `${Config.url}/modules/profile/groups/ModuleProfileGroups.php?playerId=` + this.moduleProfilePlayerId
        }, {
            selector: ".TabFriends",
            module: `${Config.url}/modules/profile/friends/ModuleProfileFriends.php?playerId=` + this.moduleProfilePlayerId
        }, {
            selector: ".TabRooms",
            module: `${Config.url}/modules/profile/rooms/ModuleProfileRooms.php?playerId=` + this.moduleProfilePlayerId
        }, {
            selector: ".TabTopics",
            module: `${Config.url}/modules/profile/topics/ModuleProfileTopics.php?playerId=` + this.moduleProfilePlayerId
        }, {
            selector: ".TabRichess",
            module: `${Config.url}/modules/center/inventory/richess/ModuleCenterInventoryRichess.php?playerId=` + this.moduleProfilePlayerId
        }, {
            selector: ".TabPhotos",
            module: `${Config.url}/modules/profile/photos/ModuleProfilePhotos.php?playerId=` + this.moduleProfilePlayerId
        }]);

        CompRoutabs.globalId(`moduleProfileTabs${this.moduleProfilePlayerId}`, this.router);
    }

    initFriendButtons() {
        let buttons = this.module.find(".moduleProfileActionsFriend");
        buttons.each((x) => {
            let button = buttons[x];
            let state = button.getAttribute("data-state");
            let decline = button.getAttribute("data-decline");

            button.addEventListener("click", () => {
                let buttonText = $(button).find(".moduleProfileActionsFriendText");
                buttonText.html("Cargando...");

                $.ajax({
                    type: "POST",
                    url: `${Config.url}/modules/profile/action/ModuleProfileActionFriend.php`,
                    data: {
                        playerId: this.moduleProfilePlayerId,
                        state: state,
                        decline: decline
                    },
                    dataType: "json",
                    success: (json) => {
                        CompTabs.reloadProfile(this.moduleProfilePlayerId, this.moduleProfilePlayerUsername);
                    }
                });
            });
        });
    }

    initMsgButton() {
        let btn = this.module.find('.moduleProfileActionsMessage')[0];
        if (btn) {
            btn.addEventListener('click', () => {
                const playerId = btn.getAttribute("data-playerid");
                CompTabs.createChat();
                window['ModuleChatOpened'] = (module) => {
                    module.openConversation(playerId);
                }
            });
        }
    }

    initUploader() {
        this.moduleAvatarUploader = new CompUploader(this.module.find(".ModuleProfileAvatarEdition"), 8, CompUploader.allowProfile());
        this.moduleAvatarUploader.initProfile(this.module.find(".moduleProfileAvatar"), this.module.find(".ModuleProfileAvatarDelete"), this.moduleProfileFigureUrl, ["AvatarFigure", "AvatarImage"]);

        this.moduleBannerUploader = new CompUploader(this.module.find(".ModuleProfileCoverBannerEdition"), 8, CompUploader.allowProfile());
        this.moduleBannerUploader.initProfile(this.module.find(".moduleProfileCoverBannerContainer"), this.module.find(".ModuleProfileCoverBannerDelete"), this.moduleProfileBannerUrl);

        this.moduleAvatarUploader.onChange = () => this.initButtons();
        this.moduleBannerUploader.onChange = () => this.initButtons();
    }

    initButtons() {
        if (!this.buttons) {
            this.buttons = true;
            this.buttonsFloater = CompButtons.create(this.module, "Guardar", () => this.saveProfile(), "Cancelar", () => CompTabs.reloadProfile(this.moduleProfilePlayerId, this.moduleProfilePlayerUsername));
        }
    }

    removeButtons() {
        this.buttons = false;
        if (this.buttonsFloater) {
            this.buttonsFloater.animate({bottom: "-100px"}, 100);
            setTimeout(() => this.buttonsFloater.remove(), 100);
        }
    }

    saveProfile() {
        let form = new FormData();
        if (this.moduleAvatarUploader && this.moduleAvatarUploader.pickedFile instanceof Blob) {
            form.append("avatar", this.moduleAvatarUploader.pickedFile);
        }
        if (this.moduleAvatarUploader && this.moduleAvatarUploader.deletedFile) {
            form.append("deletedAvatar", "true");
        }

        if (this.moduleBannerUploader && this.moduleBannerUploader.pickedFile instanceof Blob) {
            form.append("banner", this.moduleBannerUploader.pickedFile);
        }
        if (this.moduleBannerUploader && this.moduleBannerUploader.deletedFile) {
            form.append("deletedBanner", "true");
        }

        form.append("playerId", this.moduleProfilePlayerId + "");

        $.ajax({
            url: `${Config.url}/modules/profile/action/ModuleProfileActionSave.php`,
            type: 'post',
            data: form,
            dataType: 'json',
            contentType: false,
            processData: false,
            success: (response) => {
                CompNotification.create("Billy", response.response, undefined, undefined, !response.error);
                this.removeButtons();
                CompTabs.reloadProfile(this.moduleProfilePlayerId, this.moduleProfilePlayerUsername);
            },
            error: () => {
                CompNotification.create("Billy", "Ocurrió un error al guardar.", undefined, undefined, true);
            }
        });
    }

    initRelationsButtons() {
        let relations = this.module.find(".moduleProfileRelationOpenProfile");
        relations.each((x) => {
            let button = relations[x];
            let playerId = button.getAttribute("data-id");

            button.addEventListener("click", () => {
                CompTabs.createProfile(playerId);
            });
        });
    }
}
