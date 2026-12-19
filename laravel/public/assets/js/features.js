document.addEventListener("DOMContentLoaded", function () {
    "use strict";
    const $ = (id) => document.getElementById(id);
    const colors = {
        teal: "#0d9488",
        blue: "#2563eb",
        slate: "#64748b",
        gray: "#cbd5e1",
        red: "#ef4444",
        green: "#16a34a",
        amber: "#f59e0b",
    };
    const format = (value, digits = 4) => {
        if (value === null || value === undefined) {
            return "-";
        }
        const number = Number(value);
        return Number.isFinite(number)
            ? number.toFixed(digits)
            : "-";
    };
    const setText = (id, value) => {
        const element = $(id);
        if (element) {
            element.textContent = value;
        }
    };
    /* =====================================
       1. FORM LOADING
    ===================================== */
    const form = $("featureAnalysisForm");
    const submitButton = $("featureSubmitButton");
    if (form && submitButton) {
        const originalContent = submitButton.innerHTML;
        form.addEventListener("submit", function () {
            if (!form.checkValidity()) {
                return;
            }
            submitButton.disabled = true;
            submitButton.innerHTML = `
                <span
                    class="spinner-border
                           spinner-border-sm me-2"
                    aria-hidden="true">
                </span>
                Memproses fitur...
            `;
        });
        window.addEventListener("pageshow", function () {
            submitButton.disabled = false;
            submitButton.innerHTML = originalContent;
        });
    }
    /* =====================================
       2. READ FEATURE DATA
    ===================================== */
    const dataElement = $("featureAnalysisData");
    if (!dataElement) {
        return;
    }
    let data;
    try {
        data = JSON.parse(dataElement.textContent);
    } catch (error) {
        console.error(
            "Unable to read feature analysis data.",
            error
        );
        return;
    }
    const tfidf = data.tfidf || {};
    const ig = data.information_gain || {};
    const features = tfidf.features || [];
    const topFeatures = ig.top_features || [];
    const tfidfStats = tfidf.statistics || {};
    const igStats = ig.statistics || {};
    const sortedFeatures = [...features].sort(
        (a, b) => b.tfidf - a.tfidf
    );
    /* =====================================
       3. TF-IDF CALCULATION
    ===================================== */
    function updateCalculation(index) {
        const feature = features[index];
        if (!feature) {
            return;
        }
        const norm = tfidfStats.normalization_factor;
        setText("calcFrequency", feature.frequency);
        setText("calcTF", format(feature.tf));
        setText("calcIDF", format(feature.idf));
        setText("calcRawWeight", format(feature.raw_tfidf));
        setText("calcNorm", format(norm));
        setText("calcFinalWeight", format(feature.tfidf));
        setText(
            "formulaTF",
            `TF = 1 + ln(${feature.frequency}) `
            + `= ${format(feature.tf, 6)}`
        );
        setText(
            "formulaIDF",
            `IDF("${feature.term}") `
            + `= ${format(feature.idf, 6)}`
        );
        setText(
            "formulaRawWeight",
            `w = ${format(feature.tf, 6)} `
            + `× ${format(feature.idf, 6)} `
            + `≈ ${format(feature.raw_tfidf, 6)}`
        );
        setText(
            "formulaNormalization",
            norm > 0
                ? `w' = ${format(feature.raw_tfidf, 6)} `
                + `/ ${format(norm, 6)} `
                + `≈ ${format(feature.tfidf, 6)}`
                : "Normalisasi tidak dapat ditampilkan."
        );
    }
    const calculationTerm = $("calculationTerm");
    if (calculationTerm && features.length > 0) {
        updateCalculation(
            Number(calculationTerm.value)
        );
        calculationTerm.addEventListener(
            "change",
            function () {
                updateCalculation(Number(this.value));
            }
        );
    }
    /* =====================================
       4. INTERACTIVE TABLE FILTERS
    ===================================== */
    function setupTableFilter(
        tableId,
        searchId,
        statusId,
        countId
    ) {
        const table = $(tableId);
        const search = $(searchId);
        const status = statusId ? $(statusId) : null;
        if (!table || !search) {
            return;
        }
        const rows = Array.from(
            table.querySelectorAll(
                "tbody tr[data-term]"
            )
        );
        function filterRows() {
            const query = search.value
                .trim()
                .toLowerCase();
            const selectedStatus = status
                ? status.value
                : "all";
            let visible = 0;
            rows.forEach(function (row) {
                const term = (
                    row.dataset.term || ""
                ).toLowerCase();
                const rowStatus =
                    row.dataset.status || "";
                const matchesTerm =
                    term.includes(query);
                const matchesStatus =
                    selectedStatus === "all"
                    || rowStatus === selectedStatus;
                const show =
                    matchesTerm && matchesStatus;
                row.hidden = !show;
                if (show) {
                    visible++;
                }
            });
            setText(
                countId,
                `${visible} dari ${rows.length} term`
            );
        }
        search.addEventListener("input", filterRows);
        if (status) {
            status.addEventListener("change", filterRows);
        }
        filterRows();
    }
    setupTableFilter(
        "tfidfFeatureTable",
        "tfidfSearch",
        null,
        "tfidfTableCount"
    );
    setupTableFilter(
        "igFeatureTable",
        "igSearch",
        "igStatusFilter",
        "igTableCount"
    );
    /* =====================================
       5. CHART.JS INITIALIZATION
    ===================================== */
    if (typeof Chart === "undefined") {
        console.error("Chart.js is not available.");
        return;
    }
    function horizontalOptions(title) {
        return {
            indexAxis: "y",
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: "nearest",
                intersect: true,
            },
            plugins: {
                legend: {
                    display: false,
                },
                tooltip: {
                    callbacks: {
                        title(items) {
                            return items[0]?.label || "";
                        },
                        label(context) {
                            return `${context.dataset.label}: `
                                + format(context.raw, 6);
                        },
                    },
                },
            },
            scales: {
                x: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: title,
                    },
                },
                y: {
                    grid: {
                        display: false,
                    },
                    ticks: {
                        autoSkip: false,
                        callback(value) {
                            const label =
                                this.getLabelForValue(value);
                            return label.length > 28
                                ? label.slice(0, 25) + "..."
                                : label;
                        },
                    },
                },
            },
        };
    }
    /* =====================================
       6. TF-IDF WEIGHT CHART
    ===================================== */
    let tfidfChart = null;
    function renderTfidfChart(limit = 15) {
        const canvas = $("tfidfWeightChart");
        if (!canvas || features.length === 0) {
            return;
        }
        const rows = sortedFeatures.slice(0, limit);
        const container = $("tfidfChartContainer");
        if (container) {
            container.style.height =
                `${Math.max(260, rows.length * 27 + 65)}px`;
        }
        if (tfidfChart) {
            tfidfChart.destroy();
        }
        tfidfChart = new Chart(canvas, {
            type: "bar",
            data: {
                labels: rows.map(row => row.term),
                datasets: [{
                    label: "TF-IDF",
                    data: rows.map(row => row.tfidf),
                    backgroundColor: colors.teal,
                    borderRadius: 4,
                    maxBarThickness: 22,
                }],
            },
            options: horizontalOptions(
                "Bobot TF-IDF L2"
            ),
        });
    }
    renderTfidfChart();
    $("tfidfChartLimit")?.addEventListener(
        "change",
        function () {
            renderTfidfChart(Number(this.value));
        }
    );
    /* =====================================
       7. TF AND IDF COMPARISON
    ===================================== */
    if ($("tfIdfComparisonChart") && features.length) {
        const rows = sortedFeatures.slice(0, 10);
        new Chart($("tfIdfComparisonChart"), {
            type: "bar",
            data: {
                labels: rows.map(row => row.term),
                datasets: [
                    {
                        label: "Sublinear TF",
                        data: rows.map(row => row.tf),
                        backgroundColor: colors.teal,
                        borderRadius: 3,
                    },
                    {
                        label: "IDF",
                        data: rows.map(row => row.idf),
                        backgroundColor: colors.blue,
                        borderRadius: 3,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                    },
                    x: {
                        ticks: {
                            maxRotation: 60,
                            minRotation: 30,
                        },
                    },
                },
                plugins: {
                    legend: {
                        position: "bottom",
                    },
                },
            },
        });
    }
    /* =====================================
       8. GLOBAL VOCABULARY REDUCTION
    ===================================== */
    if ($("igReductionChart")) {
        new Chart($("igReductionChart"), {
            type: "doughnut",
            data: {
                labels: [
                    "Dipertahankan",
                    "Dieliminasi",
                ],
                datasets: [{
                    data: [
                        igStats.selected_features || 0,
                        igStats.removed_features || 0,
                    ],
                    backgroundColor: [
                        colors.teal,
                        colors.gray,
                    ],
                    borderWidth: 0,
                    hoverOffset: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: "72%",
                plugins: {
                    legend: {
                        position: "bottom",
                    },
                    tooltip: {
                        callbacks: {
                            label(context) {
                                const total =
                                    igStats.total_features || 0;
                                const percentage = total > 0
                                    ? context.raw / total * 100
                                    : 0;
                                return `${context.label}: `
                                    + `${context.raw} fitur `
                                    + `(${percentage.toFixed(2)}%)`;
                            },
                        },
                    },
                },
            },
        });
    }
    /* =====================================
       9. ACTIVE FEATURE COMPARISON
    ===================================== */
    if ($("activeFeatureChart")) {
        new Chart($("activeFeatureChart"), {
            type: "bar",
            data: {
                labels: [
                    "Sebelum Seleksi",
                    "Sesudah Seleksi",
                ],
                datasets: [{
                    label: "Fitur Aktif",
                    data: [
                        igStats.active_before || 0,
                        igStats.active_after || 0,
                    ],
                    backgroundColor: [
                        colors.slate,
                        colors.teal,
                    ],
                    borderRadius: 6,
                    maxBarThickness: 85,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                        },
                        title: {
                            display: true,
                            text: "Jumlah fitur nonzero",
                        },
                    },
                },
                plugins: {
                    legend: {
                        display: false,
                    },
                },
            },
        });
    }
    /* =====================================
       10. INFORMATION GAIN RANKING
    ===================================== */
    let igChart = null;
    function renderIgChart(limit = 15) {
        const canvas = $("igRankingChart");
        if (!canvas || !ig.enabled) {
            return;
        }
        const rows = topFeatures.slice(0, limit);
        if (rows.length === 0) {
            return;
        }
        const container = $("igChartContainer");
        if (container) {
            container.style.height =
                `${Math.max(260, rows.length * 26 + 65)}px`;
        }
        if (igChart) {
            igChart.destroy();
        }
        const options = horizontalOptions(
            "Information Gain (nats)"
        );
        options.plugins.tooltip.callbacks.afterLabel =
            function (context) {
                const row = rows[context.dataIndex];
                return [
                    `Ranking: ${row.rank}`,
                    row.selected
                        ? "Status: Terpilih"
                        : "Status: Eliminasi",
                ];
            };
        igChart = new Chart(canvas, {
            type: "bar",
            data: {
                labels: rows.map(row => row.term),
                datasets: [{
                    label: "IG Score",
                    data: rows.map(row => row.ig_score),
                    backgroundColor: rows.map(
                        row => row.selected
                            ? colors.teal
                            : colors.red
                    ),
                    borderRadius: 4,
                    maxBarThickness: 22,
                }],
            },
            options: options,
        });
    }
    const igChartLimit = $("igChartLimit");
    if (igChartLimit) {
        Array.from(igChartLimit.options).forEach(
            function (option) {
                if (
                    Number(option.value)
                    > topFeatures.length
                ) {
                    option.disabled = true;
                }
            }
        );
        if (igChartLimit.selectedOptions[0]?.disabled) {
            const available = Array.from(
                igChartLimit.options
            ).filter(option => !option.disabled);
            if (available.length) {
                igChartLimit.value =
                    available[available.length - 1].value;
            } else {
                const option = new Option(
                    `Top ${topFeatures.length}`,
                    String(topFeatures.length)
                );
                igChartLimit.add(option);
                igChartLimit.value = option.value;
            }
        }
        renderIgChart(Number(igChartLimit.value));
        igChartLimit.addEventListener(
            "change",
            function () {
                renderIgChart(Number(this.value));
            }
        );
    }
    /* =====================================
       11. TF-IDF BEFORE AND AFTER IG
    ===================================== */
    if (
        $("beforeAfterWeightChart")
        && ig.enabled
        && features.length
    ) {
        const rows = sortedFeatures.slice(0, 15);
        const options = horizontalOptions(
            "Bobot TF-IDF"
        );
        options.plugins.legend = {
            display: true,
            position: "bottom",
        };
        options.plugins.tooltip.callbacks.afterLabel =
            function (context) {
                const row = rows[context.dataIndex];
                return row.selected
                    ? "Fitur dipertahankan"
                    : "Fitur dieliminasi dari vektor akhir";
            };
        new Chart($("beforeAfterWeightChart"), {
            type: "bar",
            data: {
                labels: rows.map(row => row.term),
                datasets: [
                    {
                        label: "Sebelum IG",
                        data: rows.map(row => row.tfidf),
                        backgroundColor: colors.slate,
                        borderRadius: 3,
                    },
                    {
                        label: "Sesudah IG",
                        data: rows.map(
                            row => row.selected
                                ? row.tfidf_after_selection
                                : 0
                        ),
                        backgroundColor: colors.teal,
                        borderRadius: 3,
                    },
                ],
            },
            options: options,
        });
    }
});
