import {Config} from "../../../app/configs/config.js";
import {CompNotification} from "../../../assets/comp/notification/comp-notification.js";
import {Website} from "../../website.js";
import {CompPopup} from "../../../assets/comp/popup/comp-popup.js";

export class SupportPost {

    addPostButton;
    postThreadId;
    postsContainer;
    editorContainer;

    constructor() {
        if (window.HittyEditor) {
            HittyEditor.autoInit();
        }
        this.editorContainer = $(".forumPostWriteBoxEditor");
        this.postsContainer = $(".forumPostWriteContainer");
        this.postThreadId = $(".postThreadId").html();
        this.addPostButton = $(".forumPostWriteBoxButton");
        this.addPostButton.click(() => {
            if (!this.addPostButton.hasClass("active")) {
                this.addPostButton.addClass("active");
                let message = tinymce.get("editor").getContent();
                this.createPost("create", this.postThreadId, message);
            }
        });

        let posts = $(".forumPostWriteBoxPost");
        posts.each((x) => {
            let post = $(posts[x]);
            this.initPost(post);
        });
    }

    createPost(type, threadId, message, postId) {
        return new Promise(resolve => {
            $.ajax({
                type: "POST",
                url: `${Config.url}/website/support/action/ActionSupportPostCreate.php`,
                data: {
                    type: type,
                    threadId: threadId,
                    message: message,
                    postId: postId
                },
                dataType: "json",
                success: (json) => {
                    if (json.success) {
                        this.templatePost(json['createdId'])
                            .then(template => {
                                if (type === "create") {
                                    let elem = $(template);
                                    elem.insertBefore(this.editorContainer);
                                    this.initPost(elem);
                                    let editor = tinymce.get('editor');
                                    if (editor)
                                        editor.setContent('');

                                    elem.css('transform', 'scale(0.8)');

                                    setTimeout(() => {
                                        elem.css('transition', '0.2s');
                                        elem.css('transform', 'scale(1)');
                                    });
                                }

                                this.addPostButton.removeClass("active");
                                resolve(template);
                            });
                    } else {
                        CompNotification.create("Billy", json.response, undefined, undefined, true);
                        this.addPostButton.removeClass("active");
                    }
                },
                error: () => {
                    this.addPostButton.removeClass("active");
                }
            });
        });
    }

    deletePost(postId, post) {
        if (!window.confirm("¿Realmente deseas eliminar este comentario? Esta acción es irreversible.")) {
            return;
        }
        $.ajax({
            type: "POST",
            url: `${Config.url}/website/support/action/ActionSupportPostDelete.php`,
            data: {
                id: postId
            },
            dataType: "json",
            success: (json) => {
                if (json.success) {
                    post.css('transform', 'scale(1)');
                    setTimeout(() => {
                        post.css('transition', '0.2s');
                        post.css('transform', 'scale(0.8)');
                        post.css('opacity', '0');
                        setTimeout(() => {
                            post.remove();
                        }, 200);
                    });
                } else {
                    CompNotification.create("Billy", "Le commentaire n'a pas été supprimé.", undefined, undefined, true);
                }
            }
        });
    }

    actionThread(threadId, type, post) {
        if (type === "delete" && !window.confirm("¿Realmente deseas eliminar este ticket? Esta acción es irreversible.")) {
            return;
        }  
        $.ajax({
            type: "POST",
            url: `${Config.url}/website/support/action/ActionSupportThreadAction.php`,
            data: {
                type: type,
                threadId: threadId
            },
            dataType: "json",
            success: (json) => {
                if (json.success) {
                    let button;
                    switch (type) {
                        case "delete":
                            Website.routerExec(`${Config.url}/support/my`);
                            break;
                        case "close":
                            button = post.find(".forumPostWriteBubbleButtonClose");
                            button.html(json.response ? "Abrir ticket" : "Cerrar ticket");
                            break;
                    }
                } else {
                    CompNotification.create("Billy", "¡Ups! Algo salió mal, por favor inténtalo de nuevo.", undefined, undefined, true);
                }
            }
        });
    }

    initPost(post) {
        let postId = post.attr("data-id");
        let threadId = post.attr("data-thread");

        post.find(".forumPostWriteBubbleButtonClose").click(() => {
            this.actionThread(threadId, "close", post);
        });

        post.find(".forumPostWriteBubbleButtonDelete").click(() => {
            if (post.hasClass("forumPostWriteBoxFirst")) {
                this.actionThread(threadId, "delete", post);
            } else {
                this.deletePost(postId, post);
            }
        });

        post.find(".forumPostWriteBubbleButtonEdit").click(() => {
            let popup = CompPopup.create(`${Config.url}/website/support/post/edit/SupportPostEdit.php?id=` + postId, "32_icon_chat", "Modifier le commentaire", 430, 580);
            popup.onload = () => {
                popup.find(".forumPostEditValidBtn").click(() => {
                    let text = tinymce.get("editorEdit").getContent();

                    this.createPost("edit", this.postThreadId, text, postId)
                        .then(value => {
                            let doc = new DOMParser().parseFromString(value, 'text/html');

                            post.html(doc.querySelector(".forumPostWriteBox").innerHTML);
                            this.initPost(post);
                        });

                    CompPopup.remove(popup);
                });
            }
        });
    }

    async templatePost(id) {
        return new Promise((resolve, reject) => {
            $.ajax({
                type: "POST",
                url: `${Config.url}/website/support/action/ActionSupportPostTemplate.php`,
                data: {
                    postId: id
                },
                dataType: "json",
                success: (json) => {
                    if (json['template'] != null) {
                        resolve(json['template']);
                    } else {
                        reject();
                    }
                }
            });
        });
    }
}