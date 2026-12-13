import {Config} from "../../../app/configs/config.js";
import {CompNotification} from "../../../assets/comp/notification/comp-notification.js";
import {Website} from "../../website.js";

export class SupportCreate {

    editor;

    title;
    select;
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
        this.publish = $(".publish");  // Bouton pour publier

        this.threadEditId = $(".threadEditId").html();
        this.threadEditCategory = $(".threadEditCategory").html();
        this.threadEditContent = JSON.parse($(".threadEditContent").text() || '""');
        this.mode = this.threadEditId.length > 0 ? "edit" : "new";
        if (this.mode === "edit") {
            tinymce.get("editor").setContent(this.threadEditContent);
            this.publish.text("Guardar cambios");
        }

        if (this.threadEditCategory.length > 0)
            this.select.val(this.threadEditCategory);

        // Gestion du clic sur le bouton "Publier"
        this.publish.click(() => {
            if (!this.publish.hasClass("active")) {
                this.publish.addClass("active");
                this.createPost(this.mode); // false = pas un brouillon
            }
        });
    }

    createPost(type) {
        let title = this.title.val();
        let category = this.select.val();
        let message = tinymce.get("editor").getContent();

        $.ajax({
            type: "POST",
            url: `${Config.url}/website/support/action/ActionSupportThreadCreate.php`,
            data: {
                type: type,
                title: title,
                category: category,
                message: message,
                draft: 0, // État du brouillon
                ticket: 1,
                id: this.threadEditId.length > 0 ? this.threadEditId : undefined
            },
            dataType: "json",
            success: (json) => {
                if (json.success) {
                    Website.routerExec(`${Config.url}/support/${json.link}`);
                } else {
                    CompNotification.create("Billy", json.response, undefined, undefined, true);
                }

                this.publish.removeClass("active");
            },
            error: () => {
                this.publish.removeClass("active");
            }
        });
    }
}
