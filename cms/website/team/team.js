export class Team {
    constructor() {
        let buttons = $(".teamLeftStaffBox");
        buttons.each((x) => {
            let button = $(buttons[x]);
            button.click(() => {
                console.log(button.attr("data-id"))
                $([document.documentElement, document.body]).animate({
                    scrollTop: $("#category-" + button.attr("data-id")).offset().top - 90
                }, 500);
            });
        });
    }
}