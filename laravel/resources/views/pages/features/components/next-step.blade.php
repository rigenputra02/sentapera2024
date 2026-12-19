<div class="dashboard-card mb-4">
    <div class="d-flex flex-wrap
                justify-content-between
                align-items-center gap-3">
        <div>
            <h5 class="fw-semibold mb-1">
                Lanjutkan ke Analisis Sentimen
            </h5>
            <p class="text-secondary small mb-0">
                Gunakan teks dan konfigurasi model
                yang sama untuk melakukan klasifikasi.
            </p>
        </div>
        <form method="POST" action="{{ route('sentiment.from-features') }}">
            @csrf
            <input type="hidden" name="text" value="{{ $text }}">
            <input type="hidden" name="algorithm" value="{{ $algorithm }}">
            <input type="hidden" name="feature_selection" value="{{ $featureSelection }}">
            <input type="hidden" name="ratio" value="{{ $ratio }}">
            <button type="submit" class="btn btn-teal">
                <i class="bi bi-chat-square-text me-2"></i>
                Analisis Sentimen
                <i class="bi bi-arrow-right ms-2"></i>
            </button>
        </form>
    </div>
</div>
