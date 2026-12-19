document.addEventListener("DOMContentLoaded", function () {
    const inputText =
        document.getElementById("inputText");
    const counter =
        document.getElementById("characterCounter");
    const ratio =
        document.getElementById("ratio");
    const form =
        document.getElementById("comparisonForm");
    const compareButton =
        document.getElementById("compareButton");
    // Character Counter
    function updateCounter() {
        counter.textContent =
            inputText.value.length.toLocaleString("id-ID") +
            " / 10000";
        counter.classList.toggle(
            "text-danger",
            inputText.value.length >= 10000
        );
    }
    // Model Filename Preview
    function updateModels() {
        document.querySelectorAll(".model-filename")
            .forEach(function (element) {
                element.textContent =
                    element.dataset.model +
                    "_" + ratio.value +
                    ".joblib";
            });
    }
    inputText.addEventListener(
        "input",
        updateCounter
    );
    ratio.addEventListener(
        "change",
        updateModels
    );
    // Sample Text
    document.querySelectorAll(".sample-text")
        .forEach(function (button) {
            button.addEventListener(
                "click",
                function () {
                    inputText.value =
                        button.dataset.text;
                    updateCounter();
                    inputText.focus();
                }
            );
        });
    // Loading State
    form.addEventListener(
        "submit",
        function () {
            compareButton.disabled = true;
            compareButton.innerHTML = `
                <span class="spinner-border
                    spinner-border-sm me-2">
                </span>
                Sedang Membandingkan...
            `;
        }
    );
    window.addEventListener("pageshow", function () {
        compareButton.disabled = false;
        compareButton.innerHTML = `
            <i class="bi bi-bar-chart me-2"></i>
            Bandingkan Model
        `;
        updateCounter();
        updateModels();
    });
    // Prediction Distribution Chart
    const chartCanvas =
        document.getElementById("comparisonChart");
    if (
        chartCanvas &&
        typeof Chart !== "undefined"
    ) {
        const positive = Number(
            chartCanvas.dataset.positive
        );
        const negative = Number(
            chartCanvas.dataset.negative
        );
        new Chart(chartCanvas, {
            type: "doughnut",
            data: {
                labels: [
                    "Positif",
                    "Negatif"
                ],
                datasets: [{
                    data: [
                        positive,
                        negative
                    ],
                    backgroundColor: [
                        "#16a34a",
                        "#dc2626"
                    ],
                    borderWidth: 0,
                    hoverOffset: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: "72%",
                plugins: {
                    legend: {
                        position: "bottom"
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                const total =
                                    positive + negative;
                                const percentage = total > 0
                                    ? context.raw / total * 100
                                    : 0;
                                return context.label +
                                    ": " + context.raw +
                                    " model (" +
                                    percentage.toFixed(0) +
                                    "%)";
                            }
                        }
                    }
                }
            }
        });
    }
    updateCounter();
    updateModels();
});
