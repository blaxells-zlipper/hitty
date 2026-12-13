import {Config} from "../../../app/configs/config.js";
import {CompNotification} from "../../../assets/comp/notification/comp-notification.js";
import {Website} from "../../website.js";

export class ForumCreate {

    editor;

    title;
    select;
    buttondraft;
    publish;
    mode;

    threadEditId;
    threadEditCategory;
    threadEditContent;

    constructor() {
        if (window.HittyEditor) {
            HittyEditor.autoInit();
        }
        this.title = $(".title");
        this.select = $(".select");
        this.buttondraft = $(".draft"); // Bouton pour enregistrer en brouillon
        this.publish = $(".publish");  // Bouton pour publier

        this.threadEditId = $(".threadEditId").html();
        this.threadEditCategory = $(".threadEditCategory").html();
        this.threadEditContent = $(".threadEditContent").html();
        this.mode = this.threadEditId.length > 0 ? "edit" : "new";

        if (this.threadEditCategory.length > 0)
            this.select.val(this.threadEditCategory);

        // Gestion du clic sur le bouton "Publier"
        this.publish.click(() => {
            if (!this.publish.hasClass("active")) {
                this.publish.addClass("active");
                this.createPost(this.mode, false); // false = pas un brouillon
            }
        });

        this.buttondraft.click(() => {
            if (!this.buttondraft.hasClass("active")) {
                this.buttondraft.addClass("active");
                this.createPost(this.mode, true); // true = brouillon
            }
        });
    }

    createPost(type, isDraft) {
        let title = this.title.val();
        let category = this.select.val();
        let message = tinymce.get("editor").getContent();

        $.ajax({
            type: "POST",
            url: `${Config.url}/website/forum/action/ActionForumThreadCreate.php`,
            data: {
                type: type,
                title: title,
                category: category,
                message: message,
                draft: isDraft ? 1 : 0, // État du brouillon
                id: this.threadEditId.length > 0 ? this.threadEditId : undefined
            },
            dataType: "json",
            success: (json) => {
                if (json.success) {
                    Website.routerExec(`${Config.url}/forum/${json.link}`);
                } else {
                    CompNotification.create("Billy", json.response, undefined, undefined, true);
                }

                this.publish.removeClass("active");
                this.buttondraft.removeClass("active");
            },
            error: () => {
                this.publish.removeClass("active");
                this.buttondraft.removeClass("active");
            }
        });
    }
}