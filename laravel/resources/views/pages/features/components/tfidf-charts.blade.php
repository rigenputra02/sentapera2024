<div class="row g-3 mb-4">
    <div class="col-xl-7">
        <div class="dashboard-card">
            <div
                class="d-flex flex-wrap
                        justify-content-between
                        align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-semibold mb-1">
                        Distribusi Bobot TF-IDF
                    </h5>
                    <small class="text-secondary">
                        Term dengan bobot normalisasi tertinggi
                    </small>
                </div>
                <select id="tfidfChartLimit"
                    class="form-select form-select-sm
                               feature-chart-select">
                    <option value="10">Top 10</option>
                    <option value="15" selected>Top 15</option>
                    <option value="20">Top 20</option>
                    <option value="30">Top 30</option>
                </select>
            </div>
            @if (count($features) > 0)
                <div class="feature-chart-container" id="tfidfChartContainer">
                    <canvas id="tfidfWeightChart"></canvas>
                </div>
            @else
                <div class="feature-empty-state">
                    Tidak terdapat fitur aktif.
                </div>
            @endif
        </div>
    </div>
    <div class="col-xl-5">
        <div class="dashboard-card">
            <h5 class="fw-semibold mb-1">
                Perbandingan TF dan IDF
            </h5>
            <p class="text-secondary small">
                Nilai TF dan IDF pada 10 term dengan
                bobot TF-IDF tertinggi.
            </p>
            @if (count($features) > 0)
                <div class="feature-chart-container">
                    <canvas id="tfIdfComparisonChart"></canvas>
                </div>
            @else
                <div class="feature-empty-state">
                    Tidak terdapat fitur aktif.
                </div>
            @endif
        </div>
    </div>
</div>
