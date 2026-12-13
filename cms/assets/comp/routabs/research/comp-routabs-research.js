import {CompLoader} from "../../loader/comp-loader.js";

export class CompRoutabsResearch {

    renderingContainer = null;
    input = null;
    url = null;
    ajax = null;
    timeOut = null;

    constructor(renderingContainer, input, url) {
        this.renderingContainer = renderingContainer;
        this.input = input;
        this.url = url;

        this.input[0].addEventListener('keyup', (e) => {
            const el = e.target;
            if (el)
                this.onKey(el.value);
            if (el === undefined || el.value === undefined || el.value === null) return;

            clearTimeout(this.timeOut);
            this.timeOut = setTimeout(() => this.renderTab(el.value), 500);
        });
    }

    renderTab(query) {
        if (this.ajax) {
            this.ajax.abort();
        }

        this.renderingContainer.html("");
        CompLoader.render(this.renderingContainer, true);

        this.ajax = $.ajax({
            type: "GET",
            url: (typeof this.url == "function" ? this.url() : this.url) + query,
            success: (data) => {
                this.renderingContainer.append(data);
                CompLoader.remove(this.renderingContainer);

                this.onSearch(this.input.val());
            }
        });
    }

    onKey(value) {

    }

    onSearch(value) {

    }

}