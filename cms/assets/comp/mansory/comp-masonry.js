export class CompMasonry {
    static apply(containerClass, elementClass) {
        let elem = document.querySelector('.' + containerClass);
        new Masonry(elem, {
            // options
            itemSelector: '.' + elementClass, columnWidth: '.' + elementClass, percentPosition: true
        });

        setTimeout(() => $('.' + elementClass).css('opacity', '1'), 10);
    }

    static start(containerClass, elementClass) {
        if ($("." + containerClass).length) {

            this.apply(containerClass, elementClass);

            let intervalIndex = 0;
            let interval = setInterval(() => {
                if (intervalIndex >= 10) {
                    clearInterval(interval);
                }

                this.apply(containerClass, elementClass);
                intervalIndex++;
            }, 50);
        }
    }

}