import {Config} from "../../../../app/configs/config.js";
import {CompNotification} from "../../../../assets/comp/notification/comp-notification.js";
import {ModuleCenter} from "../../module-center.js";

export class ModuleCenterInventoryRichess {
    module;
    centerRichessPlayerId;

    constructor() {
        this.module = $(".moduleCenterInventoryRichess").last();
        this.centerRichessPlayerId = this.module.find(".centerRichessPlayerId").html();

        this.renderChart();
        this.initTransfertCityCash();
    }

    renderPrestigePosition() {
        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/inventory/ActionCalcPrestigePosition.php?playerId=` + this.centerRichessPlayerId,
            dataType: "json",
            success: (json) => {
                $(".prestigePosition").html(json);
                $(".prestigePositionText").html("En el ranking de riqueza");
            }
        });
    }

    renderChart() {
        $.ajax({
            type: "POST",
            url: `${Config.url}/modules/center/action/inventory/ActionGraphicRichest.php?playerId=` + this.centerRichessPlayerId,
            dataType: "json",
            success: (json) => {
                let badges = [];
                let diamants = [];
                let patrimoine = [];
                let classiques = [];
                let labels = [];
                for (let i = (json.result.length - 1); i >= 0; i--) {
                    diamants.push(JSON.parse(json.result[i]).diamants);
                    patrimoine.push(JSON.parse(json.result[i]).patrimoine);
                    classiques.push(JSON.parse(json.result[i]).classiques);
                    badges.push(JSON.parse(json.result[i]).badges);
                    labels.push(JSON.parse(json.result[i]).date);
                }

                let data = {
                    labels: labels,
                    datasets: [{
                        label: "Diamantes",
                        backgroundColor: "rgb(227,240,255)",
                        borderColor: "rgb(154,220,220)",
                        borderWidth: 2,
                        data: diamants,
                    }, {
                        label: "Clásicos",
                        backgroundColor: "rgb(255,230,213)",
                        borderColor: "rgb(255,166,106)",
                        borderWidth: 2,
                        data: classiques,
                    }, {
                        label: "Riqueza total",
                        backgroundColor: "rgb(207,245,219)",
                        borderColor: "rgb(84,222,125)",
                        borderWidth: 2,
                        data: patrimoine,
                    }, {
                        label: "Valor de las placas",
                        backgroundColor: "rgb(244,213,239)",
                        borderColor: "rgb(217,103,198)",
                        borderWidth: 2,
                        data: badges,
                    }]
                };
                let option = {
                    legend: {
                        display: true,
                        position: 'top'
                    },
                    responsive: false,
                    scales: {
                        yAxes: [{
                            stacked: true,
                            gridLines: {
                                display: false,
                            }
                        }],
                        xAxes: [{
                            gridLines: {
                                display: false,
                            }
                        }]
                    }
                };

                Chart.Line('chart', {
                    options: option,
                    data: data
                });

                this.renderPrestigePosition();
            }
        });
    }

    initTransfertCityCash() {
        const form = document.querySelector('#transfertCityCash');
        if (!form) return;

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const submitBtn = form.querySelector('button[type="submit"]');
            submitBtn.disabled = true;

            const formData = new FormData(form);

            fetch(`${Config.url}/modules/center/action/coffers/ActionTransfertCityCash.php`, {
                method: 'POST',
                body: formData,
            })
                .then((response) => response.json())
                .then((data) => {
                    submitBtn.disabled = false;
                    if (data.type === 'error') {
                        CompNotification.create("Billy", data.message, undefined, undefined, true);
                    } else if (data.type === 'ok') {
                        CompNotification.create("Billy", data.message, undefined, undefined, false);
                        form.reset();
                    }
                })
                .catch((error) => {
                    submitBtn.disabled = false;
                    console.error('Error:', error);
                    CompNotification.create("Billy", "Ocurrió un error inesperado.", undefined, undefined, true);
                });
        });
    }
}