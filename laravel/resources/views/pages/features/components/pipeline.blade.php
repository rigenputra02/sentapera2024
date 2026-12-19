<div class="dashboard-card mb-4">
    <h5 class="fw-semibold mb-2">
        <i class="bi bi-diagram-3 me-2"></i>
        Alur Ekstraksi dan Seleksi Fitur
    </h5>
    <p class="text-secondary small mb-4">
        Transformasi dokumen menjadi representasi numerik
        berdasarkan pipeline model terlatih.
    </p>
    <div class="feature-pipeline">
        <div class="feature-pipeline-step">
            <div class="feature-step-icon">
                <i class="bi bi-file-text"></i>
            </div>
            <strong>Preprocessing</strong>
            <small>Processed Text</small>
        </div>
        <div class="feature-pipeline-arrow">
            <i class="bi bi-arrow-right"></i>
        </div>
        <div class="feature-pipeline-step">
            <div class="feature-step-icon">
                <i class="bi bi-list-ol"></i>
            </div>
            <strong>Term Frequency</strong>
            <small>Sublinear TF</small>
        </div>
        <div class="feature-pipeline-arrow">
            <i class="bi bi-arrow-right"></i>
        </div>
        <div class="feature-pipeline-step">
            <div class="feature-step-icon">
                <i class="bi bi-calculator"></i>
            </div>
            <strong>TF-IDF</strong>
            <small>Normalisasi L2</small>
            <span class="feature-dimension">
                {{ number_format($igStats['total_features'] ?? 0, 0, ',', '.') }}
                fitur
            </span>
        </div>
        <div class="feature-pipeline-arrow">
            <i class="bi bi-arrow-right"></i>
        </div>
        <div class="feature-pipeline-step
            {{ !$igEnabled ? 'feature-step-disabled' : '' }}">
            <div class="feature-step-icon">
                <i class="bi bi-funnel"></i>
            </div>
            <strong>
                {{ $igEnabled ? 'Information Gain' : 'Tanpa Seleksi' }}
            </strong>
            <small>
                {{ $igEnabled ? 'K = ' . ($ig['k'] ?? '-') : 'Bypass' }}
            </small>
        </div>
        <div class="feature-pipeline-arrow">
            <i class="bi bi-arrow-right"></i>
        </div>
        <div class="feature-pipeline-step feature-step-final">
            <div class="feature-step-icon">
                <i class="bi bi-grid-3x3-gap"></i>
            </div>
            <strong>Feature Vector</strong>
            <small>Input Classifier</small>
            <span class="feature-dimension">
                {{ number_format($igStats['selected_features'] ?? 0, 0, ',', '.') }}
                fitur
            </span>
        </div>
    </div>
</div>
