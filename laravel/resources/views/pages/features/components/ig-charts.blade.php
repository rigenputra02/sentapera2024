<div class="row g-3 mb-4">
    {{-- Global vocabulary reduction --}}
    <div class="col-xl-6">
        <div class="dashboard-card">
            <h5 class="fw-semibold mb-1">
                Reduksi Vocabulary
            </h5>
            <p class="text-secondary small">
                Perbandingan seluruh fitur model.
            </p>
            <div class="feature-doughnut-container">
                <canvas id="igReductionChart"></canvas>
            </div>
            <div class="text-center mt-3">
                <h2 class="fw-bold mb-1 text-success">
                    {{ number_format($igStats['reduction_percentage'] ?? 0, 2, ',', '.') }}%
                </h2>
                <small class="text-secondary">
                    Reduksi dimensi global
                </small>
            </div>
        </div>
    </div>
    {{-- Active feature reduction --}}
    <div class="col-xl-6">
        <div class="dashboard-card">
            <h5 class="fw-semibold mb-1">
                Fitur Aktif pada Dokumen
            </h5>
            <p class="text-secondary small">
                Perbandingan fitur bernilai nonzero
                sebelum dan sesudah seleksi.
            </p>
            <div class="feature-chart-container">
                <canvas id="activeFeatureChart"></canvas>
            </div>
        </div>
    </div>
</div>
@if ($igEnabled && count($topFeatures) > 0)
    <div class="dashboard-card mb-4">
        <div
            class="d-flex flex-wrap
                justify-content-between
                align-items-center gap-2 mb-3">
            <div>
                <h5 class="fw-semibold mb-1">
                    Ranking Information Gain Global
                </h5>
                <small class="text-secondary">
                    Skor Information Gain hasil training (nats)
                </small>
            </div>
            <select id="igChartLimit" class="form-select form-select-sm
                       feature-chart-select">
                <option value="10">Top 10</option>
                <option value="15" selected>Top 15</option>
                <option value="20">Top 20</option>
                <option value="30">Top 30</option>
                <option value="50">Top 50</option>
            </select>
        </div>
        <div class="feature-chart-container" id="igChartContainer">
            <canvas id="igRankingChart"></canvas>
        </div>
        <div class="alert alert-light border small mt-3 mb-0">
            Skor Information Gain diperoleh dari proses training.
            Status fitur ditentukan berdasarkan selection mask
            model, bukan hanya urutan ranking.
        </div>
    </div>
@endif
@if ($igEnabled && count($features) > 0)
    <div class="dashboard-card mb-4">
        <h5 class="fw-semibold mb-1">
            Bobot TF-IDF Sebelum dan Sesudah IG
        </h5>
        <p class="text-secondary small">
            Perbandingan 15 term aktif dengan bobot TF-IDF
            tertinggi sebelum proses seleksi.
        </p>
        <div class="feature-chart-container feature-chart-tall">
            <canvas id="beforeAfterWeightChart"></canvas>
        </div>
        <p class="small text-secondary mt-3 mb-0">
            Term yang dieliminasi tidak memiliki kolom pada
            vektor akhir. Nilai nol pada grafik hanya digunakan
            sebagai representasi visual fitur yang dieliminasi.
        </p>
    </div>
@endif
