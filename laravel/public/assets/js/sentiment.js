document.addEventListener("DOMContentLoaded", function () {
    const inputText =
        document.getElementById("inputText");
    const counter =
        document.getElementById("characterCounter");
    const algorithm =
        document.getElementById("algorithm");
    const featureSelection =
        document.getElementById("featureSelection");
    const ratio =
        document.getElementById("ratio");
    const selectedModel =
        document.getElementById("selectedModel");
    const algorithmDescription =
        document.getElementById("algorithmDescription");
    const form =
        document.getElementById("sentimentForm");
    const analyzeButton =
        document.getElementById("analyzeButton");
    // Character Counter
    function updateCounter() {
        const length = inputText.value.length;
        counter.textContent =
            length.toLocaleString("id-ID") +
            " / 10000";
        counter.classList.toggle(
            "text-danger",
            length >= 10000
        );
    }
    // Selected Model Preview
    function updateModel() {
        const modelType =
            algorithm.value + "_" +
            featureSelection.value;
        selectedModel.textContent =
            modelType + "_" +
            ratio.value + ".joblib";
        algorithmDescription.textContent =
            algorithm.value === "cnb"
                ? "Metode utama penelitian"
                : "Metode pembanding penelitian";
    }
    inputText.addEventListener(
        "input",
        updateCounter
    );
    [algorithm, featureSelection, ratio]
        .forEach(function (element) {
            element.addEventListener(
                "change",
                updateModel
            );
        });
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
            analyzeButton.disabled = true;
            analyzeButton.innerHTML = `
                <span class="spinner-border
                    spinner-border-sm me-2">
                </span>
                Sedang Menganalisis...
            `;
        }
    );
    window.addEventListener(
        "pageshow",
        function () {
            analyzeButton.disabled = false;
            analyzeButton.innerHTML = `
                <i class="bi bi-search me-2"></i>
                Analisis Sentimen
            `;
            updateCounter();
            updateModel();
        }
    );
    // Initialization
    updateCounter();
    updateModel();
});
