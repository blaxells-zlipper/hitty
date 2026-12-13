import {CompNotification} from "../../assets/comp/notification/comp-notification.js";
import {Config} from "../../app/configs/config.js";

document.addEventListener('DOMContentLoaded', function () {
    const sendCodeButton = document.getElementById('sendCodeButton');

    const logoutButton = document.getElementById('logoutButton');

    logoutButton.addEventListener('click', function () {
        fetch(`${Config.url}/website/index/action/ActionLogout.php`, {
            method: 'POST',
        })
            .then(response => {
                if (response.ok) {
                    window.location.href = "/index";
                } else {
                    CompNotification.create("Error", "Error al cerrar sesión, inténtalo de nuevo.", undefined, undefined, true);
                }
            })
            .catch(error => {
                CompNotification.create("Error", "Error al cerrar sesión.", undefined, undefined, true);
            });
    });

    sendCodeButton.addEventListener('click', function () {
        const codeInputDiv = document.getElementById('codeInputDiv');
        const submitButtonDiv = document.getElementById('submitButtonDiv');
        codeInputDiv.style.display = 'block';
        submitButtonDiv.style.display = 'block';

        let email = document.getElementById('emailInput').value;
        const bodyData = new FormData();
        bodyData.append('email', email);
        fetch(`${Config.url}/website/verify/action/ActionMailSend.php`, {
            method: 'POST',
            body: bodyData
        })
            .then((response) => response.json())
            .then((data) => {
                if (data.success) {
                    CompNotification.create("Billy", data.response, undefined, undefined, false);
                } else {
                    CompNotification.create("Billy", data.response, undefined, undefined, true);
                }
            })
    });
});

document.querySelector("#verifyForm").addEventListener("submit", (event) => {
    event.preventDefault();
    let email = document.getElementById('emailInput').value;

    let form = document.querySelector("#verifyForm");
    let formData = new FormData(form);
    formData.append('email', email);

    fetch(form.action, {
        method: "POST",
        body: formData,
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.success) {
                CompNotification.create("Éxito", data.response, undefined, undefined, true);

                setTimeout(() => {
                    window.location.href = data.redirect || "/home";
                }, 2000);
            } else {
                CompNotification.create("Billy", data.response, undefined, undefined, true);
            }
        })
        .catch((error) => {
            CompNotification.create("Billy", "Ha ocurrido un error inesperado.", undefined, undefined, true);
        });
});