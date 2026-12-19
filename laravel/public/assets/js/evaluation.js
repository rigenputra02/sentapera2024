document.addEventListener("DOMContentLoaded", function () {
    const data = window.evaluationData || [];
    const igData = window.igAnalysisData || [];
    if (!data.length || typeof Chart === "undefined") {
        return;
    }
    const ratios = ["6:4", "7:3", "8:2", "9:1"];
    const models = [
        {
            name: "CNB + IG",
            color: "#0d9488"
        },
        {
            name: "CNB tanpa IG",
            color: "#99d9cf"
        },
        {
            name: "SVM + IG",
            color: "#2563eb"
        },
        {
            name: "SVM tanpa IG",
            color: "#93c5fd"
        }
    ];
    const metricNames = {
        accuracy: "Test Accuracy",
        macro_f1: "Test Macro F1",
        weighted_f1: "Test Weighted F1",
        cv_macro_f1: "CV Macro F1"
    };
    function createDatasets(metric, percentage = true) {
        return models
            .filter(model =>
                data.some(item => item.model === model.name)
            )
            .map(model => ({
                label: model.name,
                backgroundColor: model.color,
                borderRadius: 4,
                data: ratios.map(ratio => {
                    const item = data.find(row =>
                        row.model === model.name &&
                        row.ratio === ratio
                    );
                    if (!item) {
                        return null;
                    }
                    return percentage
                        ? item[metric] * 100
                        : item[metric];
                })
            }));
    }
    // Performance Chart
    const performanceCanvas =
        document.getElementById("performanceChart");
    const metricSelector =
        document.getElementById("metricSelector");
    if (performanceCanvas && metricSelector) {
        const performanceChart = new Chart(
            performanceCanvas,
            {
                type: "bar",
                data: {
                    labels: ratios,
                    datasets: createDatasets("accuracy")
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            min: 0,
                            max: 100,
                            ticks: {
                                callback: value => value + "%"
                            },
                            title: {
                                display: true,
                                text: "Test Accuracy (%)"
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: "Rasio Training : Testing"
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: "bottom"
                        },
                        tooltip: {
                            callbacks: {
                                label: context =>
                                    context.dataset.label +
                                    ": " +
                                    context.raw.toFixed(2) +
                                    "%"
                            }
                        }
                    }
                }
            }
        );
        metricSelector.addEventListener(
            "change",
            function () {
                const metric = this.value;
                performanceChart.data.datasets =
                    createDatasets(metric);
                performanceChart.options.scales.y.title.text =
                    metricNames[metric] + " (%)";
                performanceChart.update();
            }
        );
    }
    // Process Time Chart
    const timeCanvas =
        document.getElementById("timeChart");
    if (timeCanvas) {
        new Chart(timeCanvas, {
            type: "bar",
            data: {
                labels: ratios,
                datasets: createDatasets(
                    "process_time", false
                )
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        type: "logarithmic",
                        title: {
                            display: true,
                            text: "Waktu Proses (detik)"
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: "Rasio Training : Testing"
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: "bottom"
                    },
                    tooltip: {
                        callbacks: {
                            label: context =>
                                context.dataset.label +
                                ": " +
                                context.raw.toFixed(2) +
                                " detik"
                        }
                    }
                }
            }
        });
    }
    // Information Gain Analysis Chart
    const igCanvas =
        document.getElementById("igChart");
    if (igCanvas && igData.length) {
        new Chart(igCanvas, {
            type: "bar",
            data: {
                labels: igData.map(item =>
                    item.algorithm + " " + item.ratio
                ),
                datasets: [
                    {
                        label: "Delta Accuracy",
                        data: igData.map(item =>
                            item.delta_accuracy
                        ),
                        backgroundColor: "#0d9488",
                        borderRadius: 4
                    },
                    {
                        label: "Delta Macro F1",
                        data: igData.map(item =>
                            item.delta_macro_f1
                        ),
                        backgroundColor: "#2563eb",
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: "y",
                scales: {
                    x: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: "Selisih (poin persentase)"
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: "bottom"
                    },
                    tooltip: {
                        callbacks: {
                            label: context =>
                                context.dataset.label +
                                ": " +
                                context.raw.toFixed(2) +
                                " pp"
                        }
                    }
                }
            }
        });
    }
    // Cross-Validation Comparison Chart
    const foldCanvas =
        document.getElementById("foldComparisonChart");
    const foldRatioSelector =
        document.getElementById("foldRatioSelector");
    const foldEmptyMessage =
        document.getElementById("foldEmptyMessage");
    if (foldCanvas && foldRatioSelector) {
        function getFoldDatasets(ratio) {
            return models.map(model => {
                const item = data.find(row =>
                    row.model === model.name &&
                    row.ratio === ratio
                );
                if (
                    !item ||
                    !Array.isArray(item.cv_fold_scores) ||
                    item.cv_fold_scores.length !== 5
                ) {
                    return null;
                }
                return {
                    label: model.name,
                    data: item.cv_fold_scores,
                    backgroundColor: model.color,
                    borderRadius: 4
                };
            }).filter(Boolean);
        }
        const foldChart = new Chart(foldCanvas, {
            type: "bar",
            data: {
                labels: [
                    "Fold 1",
                    "Fold 2",
                    "Fold 3",
                    "Fold 4",
                    "Fold 5"
                ],
                datasets: getFoldDatasets(
                    foldRatioSelector.value
                )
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
                            label: context =>
                                context.dataset.label +
                                ": " +
                                context.raw.toFixed(2)
                        }
                    }
                }
            }
        });
        function updateFoldChart() {
            const datasets = getFoldDatasets(
                foldRatioSelector.value
            );
            foldChart.data.datasets = datasets;
            foldChart.update();
            foldEmptyMessage?.classList.toggle(
                "d-none",
                datasets.length > 0
            );
        }
        foldRatioSelector.addEventListener(
            "change",
            updateFoldChart
        );
        updateFoldChart();
    }
});
