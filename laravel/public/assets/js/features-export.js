document.addEventListener("DOMContentLoaded", function () {
    "use strict";
    const dataElement = document.getElementById(
        "featureAnalysisData"
    );
    if (!dataElement) {
        return;
    }
    let data;
    try {
        data = JSON.parse(dataElement.textContent);
    } catch (error) {
        console.error(
            "Unable to read export data.",
            error
        );
        return;
    }
    const tfidf = data.tfidf || {};
    const ig = data.information_gain || {};
    const vectors = data.vectors || {};
    const features = tfidf.features || [];
    const topFeatures = ig.top_features || [];
    const tfidfStats = tfidf.statistics || {};
    const igStats = ig.statistics || {};
    /*
    =========================================
    CSV UTILITIES
    =========================================
    */
    function escapeCsv(value) {
        if (value === null || value === undefined) {
            return '""';
        }
        let text = String(value);
        // Prevent spreadsheet formula injection
        // for text values.
        if (
            typeof value === "string"
            && /^[\s\u0000-\u001f]*[=+\-@]/.test(text)
        ) {
            text = "'" + text;
        }
        return '"' + text.replace(/"/g, '""') + '"';
    }
    function createCsv(headers, rows) {
        const lines = [
            headers.map(escapeCsv).join(","),
            ...rows.map(
                row => row.map(escapeCsv).join(",")
            ),
        ];
        return "\uFEFF" + lines.join("\r\n");
    }
    function downloadCsv(filename, headers, rows) {
        const content = createCsv(headers, rows);
        const blob = new Blob(
            [content],
            {
                type: "text/csv;charset=utf-8;",
            }
        );
        const url = URL.createObjectURL(blob);
        const link = document.createElement("a");
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(function () {
            URL.revokeObjectURL(url);
        }, 1000);
    }
    function getFilename(type) {
        const model = String(
            data.model_type || "model"
        ).replace(/[^a-zA-Z0-9_-]/g, "_");
        const ratio = String(
            data.ratio || "ratio"
        ).replace(/:/g, "-")
            .replace(/[^a-zA-Z0-9_-]/g, "_");
        const timestamp = new Date()
            .toISOString()
            .replace(/[:.]/g, "-");
        return [
            "sentapera",
            type,
            model,
            ratio,
            timestamp,
        ].join("_") + ".csv";
    }
    /*
    =========================================
    1. TF-IDF EXPORT
    =========================================
    */
    function exportTfidf() {
        const headers = [
            "Feature Index",
            "Term",
            "Frequency",
            "Sublinear TF",
            "IDF",
            "Raw TF-IDF",
            "Normalized TF-IDF",
        ];
        const rows = features.map(feature => [
            feature.feature_index,
            feature.term,
            feature.frequency,
            feature.tf,
            feature.idf,
            feature.raw_tfidf,
            feature.tfidf,
        ]);
        downloadCsv(
            getFilename("tfidf"),
            headers,
            rows
        );
    }
    /*
    =========================================
    2. INFORMATION GAIN EXPORT
    =========================================
    */
    function exportInformationGain() {
        if (!ig.enabled) {
            return;
        }
        const headers = [
            "Feature Index",
            "Term",
            "Frequency",
            "TF-IDF Before Selection",
            "IG Score (nats)",
            "IG Global Rank",
            "Selected",
            "TF-IDF After Selection",
        ];
        const rows = features.map(feature => [
            feature.feature_index,
            feature.term,
            feature.frequency,
            feature.tfidf,
            feature.ig_score,
            feature.ig_rank,
            feature.selected
                ? "Selected"
                : "Removed",
            feature.selected
                ? feature.tfidf_after_selection
                : null,
        ]);
        downloadCsv(
            getFilename("information-gain"),
            headers,
            rows
        );
    }
    /*
    =========================================
    3. GLOBAL IG RANKING EXPORT
    =========================================
    */
    function exportIgRanking() {
        if (!ig.enabled) {
            return;
        }
        const headers = [
            "Rank",
            "Feature Index",
            "Term",
            "IG Score (nats)",
            "Selected",
        ];
        const rows = topFeatures.map(feature => [
            feature.rank,
            feature.feature_index,
            feature.term,
            feature.ig_score,
            feature.selected
                ? "Selected"
                : "Removed",
        ]);
        downloadCsv(
            getFilename("ig-ranking"),
            headers,
            rows
        );
    }
    /*
    =========================================
    4 & 5. SPARSE VECTOR EXPORT
    =========================================
    */
    function exportVector(type) {
        const vector = vectors[type] || [];
        const shape = vectors[
            `${type}_shape`
        ] || [];
        const headers = [
            "Column Index",
            "Term",
            "Weight",
            "Matrix Rows",
            "Matrix Columns",
        ];
        const rows = vector.map(feature => [
            feature.index,
            feature.term,
            feature.weight,
            shape[0] ?? null,
            shape[1] ?? null,
        ]);
        downloadCsv(
            getFilename(`vector-${type}`),
            headers,
            rows
        );
    }
    /*
    =========================================
    6. ANALYSIS SUMMARY EXPORT
    =========================================
    */
    function exportSummary() {
        const headers = [
            "Parameter",
            "Value",
        ];
        const rows = [
            ["Model Type", data.model_type],
            ["Model File", data.model_file],
            ["Train Test Ratio", data.ratio],
            ["Processed Text", data.processed_text],
            ["Vocabulary Size",
                igStats.total_features],
            ["Selected Features",
                igStats.selected_features],
            ["Removed Features",
                igStats.removed_features],
            ["Reduction Percentage",
                igStats.reduction_percentage],
            ["Information Gain Enabled",
                ig.enabled ? "Yes" : "No"],
            ["Information Gain K", ig.k],
            ["Selection Status",
                ig.selection_status],
            ["Active Features Before",
                igStats.active_before],
            ["Active Features After",
                igStats.active_after],
            ["Active Features Removed",
                igStats.active_removed],
            ["Zero Features",
                tfidfStats.zero_features],
            ["Unknown Unique Terms",
                tfidfStats.unknown_term_count],
            ["Normalization Factor",
                tfidfStats.normalization_factor],
            ["IG Ranking Rows Exported",
                topFeatures.length],
            ["Vector Before Shape",
                (vectors.before_shape || []).join(" x ")],
            ["Vector After Shape",
                (vectors.after_shape || []).join(" x ")],
        ];
        Object.entries(
            tfidf.parameters || {}
        ).forEach(([key, value]) => {
            rows.push([
                `TF-IDF ${key}`,
                Array.isArray(value)
                    ? value.join(", ")
                    : value,
            ]);
        });
        downloadCsv(
            getFilename("summary"),
            headers,
            rows
        );
    }
    /*
    =========================================
    EXPORT EVENT HANDLER
    =========================================
    */
    const handlers = {
        "tfidf": exportTfidf,
        "ig": exportInformationGain,
        "ig-ranking": exportIgRanking,
        "vector-before": () => exportVector("before"),
        "vector-after": () => exportVector("after"),
        "summary": exportSummary,
    };
    document.querySelectorAll(
        "[data-feature-export]"
    ).forEach(button => {
        button.addEventListener(
            "click",
            function () {
                const type =
                    this.dataset.featureExport;
                const handler = handlers[type];
                if (handler) {
                    handler();
                }
            }
        );
    });
});
