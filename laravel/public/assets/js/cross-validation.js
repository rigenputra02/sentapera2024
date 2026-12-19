document.addEventListener("DOMContentLoaded", function () {
    const canvas =
        document.getElementById("foldDetailChart");
    const data = window.foldDetailData;
    if (
        !canvas ||
        !data ||
        typeof Chart === "undefined"
    ) {
        return;
    }
    const color = data.algorithm === "CNB"
        ? "#16a34a"
        : "#2563eb";
    new Chart(canvas, {
        type: "bar",
        data: {
            labels: [
                "Fold 1",
                "Fold 2",
                "Fold 3",
                "Fold 4",
                "Fold 5"
            ],
            datasets: [
                {
                    label: "Macro F1",
                    data: data.scores,
                    backgroundColor: color,
                    borderRadius: 5,
                    maxBarThickness: 65
                },
                {
                    type: "line",
                    label: "Mean CV Macro F1",
                    data: Array(5).fill(data.mean),
                    borderColor: "#ea580c",
                    borderWidth: 2,
                    borderDash: [6, 4],
                    pointRadius: 0,
                    fill: false,
                    order: -1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    min: 0,
                    max: 1,
                    title: {
                        display: true,
                        text: "Macro F1-score"
                    },
                    ticks: {
                        callback: value =>
                            Number(value).toFixed(1)
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: "Fold"
                    }
                }
            },
            plugins: {
                legend: {
                    position: "bottom"
                },
                tooltip: {
                    callbacks: {
                        label: context => {
                            const precision =
                                context.dataset.type === "line"
                                    ? 6 : 2;
                            return context.dataset.label +
                                ": " +
                                context.raw.toFixed(precision);
                        }
                    }
                }
            }
        }
    });
});
