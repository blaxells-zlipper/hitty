import {CompNotification} from "../../assets/comp/notification/comp-notification.js";

document.querySelectorAll('.indexGenderBubble').forEach(box => {
    box.addEventListener("click", () => {
        document.querySelectorAll('.indexGenderBubble').forEach(l => l.classList.remove('active'));
        box.classList.add('active');
        const radio = box.querySelector('input[type="radio"]');
        if (radio) {
            radio.checked = true;
        }
    });
});

document.querySelector(".indexRegisterButton").addEventListener("click", (event) => {
    event.preventDefault();

    let form = document.querySelector("#captchaForm");
    let formData = new FormData(form);

    fetch(form.action, {
        method: "POST",
        body: formData,
    })
        .then(async (response) => {
            const text = await response.text();
            try {
                return JSON.parse(text);
            } catch (error) {
                console.error("Respuesta no válida del servidor:", text);
                throw new Error("Error en la respuesta del servidor.");
            }
        })
        .then((data) => {
            if (data.success) {
                CompNotification.create("Éxito", data.response, undefined, undefined, false);
                setTimeout(() => {
                    window.location.href = '/world';
                }, 800);
            } else {
                CompNotification.create("Error", data.response, undefined, undefined, true);
            }
        })
        .catch((error) => {
            CompNotification.create("Error", "Ocurrió un error inesperado al procesar el registro.", undefined, undefined, true);
            console.log("Error detectado:", error);
        });
});
