document.addEventListener("DOMContentLoaded", function () {
    const inputText =
        document.getElementById("inputText");
    const characterCounter =
        document.getElementById("characterCounter");
    const form =
        document.getElementById("preprocessingForm");
    const processButton =
        document.getElementById("processButton");
    const copyButton =
        document.getElementById("copyResultButton");
    const finalText =
        document.getElementById("finalText");
    // Character Counter
    function updateCounter() {
        if (!inputText || !characterCounter) {
            return;
        }
        const length = inputText.value.length;
        characterCounter.textContent =
            length.toLocaleString("id-ID") +
            " / 10000";
        characterCounter.classList.toggle(
            "text-danger",
            length >= 10000
        );
    }
    if (inputText) {
        inputText.addEventListener(
            "input",
            updateCounter
        );
        updateCounter();
    }
    // Sample Text
    document.querySelectorAll(".sample-text")
        .forEach(function (button) {
            button.addEventListener(
                "click",
                function () {
                    if (!inputText) {
                        return;
                    }
                    inputText.value =
                        button.dataset.text;
                    updateCounter();
                    inputText.focus();
                }
            );
        });

    // Loading State
    if (form && processButton) {
        form.addEventListener(
            "submit",
            function () {
                processButton.disabled = true;
                processButton.innerHTML = `
                    <span class="spinner-border
                        spinner-border-sm me-2">
                    </span>
                    Sedang Memproses...
                `;
            }
        );
    }
    // Restore button when browser restores page
    window.addEventListener("pageshow", function () {
        if (processButton) {
            processButton.disabled = false;
            processButton.innerHTML = `
                <i class="bi bi-funnel me-2"></i>
                Proses Teks
            `;
        }
    });

    // Copy Final Result
    if (copyButton && finalText) {
        copyButton.addEventListener(
            "click",
            async function () {
                try {
                    await navigator.clipboard.writeText(
                        finalText.textContent
                    );
                    copyButton.innerHTML = `
                        <i class="bi bi-check2 me-2"></i>
                        Berhasil Disalin
                    `;
                    setTimeout(function () {
                        copyButton.innerHTML = `
                            <i class="bi bi-copy me-2"></i>
                            Salin Hasil
                        `;

                    }, 2000);
                } catch (error) {
                    alert(
                        "Tidak dapat menyalin otomatis. " +
                        "Silakan salin teks secara manual."
                    );
                }
            }
        );
    }
});
