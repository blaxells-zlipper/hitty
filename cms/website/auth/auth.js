import {Config} from "../../app/configs/config.js";
import {CompNotification} from "../../assets/comp/notification/comp-notification.js";

export class Auth {
    constructor() {
        this.initCreate();
        this.initCheck();
        this.initDelete();
    }

    initDelete() {
        $(".pinDelete").click(() => {
            let code = $(".pinCode").val();
            let password = $(".pinPassword").val();

            $.ajax({
                type: "POST",
                url: `${Config.url}/website/auth/action/ActionDoubleAuthDelete.php`,
                data: {
                    code: code,
                    password: password
                },
                dataType: "json",
                success: (json) => {
                    if (!json.success) {
                        CompNotification.create("Billy", json.response, undefined, undefined);
                    } else {
                        window.location.reload();
                    }
                }
            });
        });
    }

    initCheck() {
        $(".securityPinButton").click(() => {
            let code = $(".securityPinCode").val();

            $.ajax({
                type: "POST",
                url: `${Config.url}/website/auth/action/ActionDoubleAuthCheck.php`,
                data: {
                    code: code
                },
                dataType: "json",
                success: (json) => {
                    if (!json.success) {
                        CompNotification.create("Billy", json.response, undefined, undefined);
                    } else {
                        window.location.href = "/world";
                    }
                }
            });
        });
    }

    initCreate() {
        $(".pinProtect").click(() => {
            let secret = $(".pinSecret").html();
            let code = $(".pinCode").val();
            let emergency = $(".pinEmergency").val();
            let password = $(".pinPassword").val();

            $.ajax({
                type: "POST",
                url: `${Config.url}/website/auth/action/ActionDoubleAuthCreate.php`,
                data: {
                    secret: secret,
                    code: code,
                    emergency: emergency,
                    password: password
                },
                dataType: "json",
                success: (json) => {
                    if (!json.success) {
                        CompNotification.create("Billy", json.response, undefined, undefined);
                    } else {
                        window.location.reload();
                    }
                }
            });
        });
    }
}
