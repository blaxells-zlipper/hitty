import {CompNotification} from "../../../assets/comp/notification/comp-notification.js";
import {Config} from "../../../app/configs/config.js";
import {Website} from "../../website.js";

export class forumSettings {
    constructor() {
        this.init();
    }

    init() {
        const container = document.querySelector('.forumSettings');
        if (!container) return;

        container.onclick = (event) => {
            const button = event.target.closest('.settingsChoiceBubble');
            if (button && !button.classList.contains('is-loading')) {
                const action = button.getAttribute('data-action');
                if (action) {
                    this.doAction(action, button);
                }
            }
        };
    }

    doAction(action, button) {
        button.classList.add('is-loading');
        
        const isOff = button.querySelector('.settingsChoiceBubbleOff') !== null;
        const targetState = isOff ? 1 : 0;

        const bodyData = new FormData();
        bodyData.append('action', action);
        bodyData.append('target_state', targetState);

        const categoryMatch = action.match(/categories_id\.(\d+)/);
        const categoryId = categoryMatch ? categoryMatch[1] : null;

        fetch(`${Config.url}/website/forum/action/ActionForumSettingsUpdate.php`, {
            method: 'POST',
            body: bodyData
        }).then((r) => {
            if (!r.ok) return {type: 'error', message: 'Hemos encontrado un problema.'};
            return r.json();
        }).then((data) => {
            if (data.type === 'ok') {
                if (data.state === 0) {
                    button.innerHTML = '<div class="settingsChoiceBubbleOff"></div>';
                    if (categoryId) {
                        document.querySelectorAll(`.forumHeaderCategoryItem_${categoryId}, a[data-category-id="${categoryId}"]`).forEach(el => {
                            el.style.display = 'none';
                        });
                    }
                } else if (data.state === 1) {
                    button.innerHTML = '<div class="settingsChoiceBubbleOn"></div>';
                    if (categoryId) {
                        document.querySelectorAll(`.forumHeaderCategoryItem_${categoryId}, a[data-category-id="${categoryId}"]`).forEach(el => {
                            el.style.display = '';
                        });
                    }
                }
            } else if (data.type === 'error') {
                CompNotification.create("Billy", data.message, undefined, undefined, true);
            }
        }).catch((err) => {
            console.error(err);
        }).finally(() => {
            button.classList.remove('is-loading');
        });
    }
}