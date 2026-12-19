<div class="dashboard-card mb-4">
    <h5 class="fw-semibold mb-2">
        <i class="bi bi-download me-2"></i>
        Export Hasil Analisis
    </h5>
    <p class="text-secondary small mb-3">
        Unduh hasil ekstraksi dan seleksi fitur
        berdasarkan konfigurasi model yang digunakan.
    </p>
    <div class="row g-2">
        @php
            $exports = [
                [
                    'type' => 'tfidf',
                    'label' => 'Pembobotan TF-IDF',
                    'icon' => 'bi-calculator',
                    'enabled' => true,
                ],
                [
                    'type' => 'ig',
                    'label' => 'Seleksi Information Gain',
                    'icon' => 'bi-funnel',
                    'enabled' => $igEnabled,
                ],
                [
                    'type' => 'ig-ranking',
                    'label' => 'Ranking IG Global',
                    'icon' => 'bi-sort-numeric-down',
                    'enabled' => $igEnabled,
                ],
                [
                    'type' => 'vector-before',
                    'label' => 'Vektor Sebelum Seleksi',
                    'icon' => 'bi-grid-3x3',
                    'enabled' => true,
                ],
                [
                    'type' => 'vector-after',
                    'label' => 'Vektor Sesudah Seleksi',
                    'icon' => 'bi-grid-3x3-gap',
                    'enabled' => true,
                ],
                [
                    'type' => 'summary',
                    'label' => 'Ringkasan Analisis',
                    'icon' => 'bi-file-earmark-text',
                    'enabled' => true,
                ],
            ];
        @endphp
        @foreach ($exports as $export)
            <div class="col-xl-4 col-md-6">
                <button type="button"
                    class="btn btn-outline-success
                           feature-export-button w-100"
                    data-feature-export="{{ $export['type'] }}" @disabled(!$export['enabled'])>
                    <i class="bi {{ $export['icon'] }} me-2"></i>
                    {{ $export['label'] }}
                    <i class="bi bi-download ms-auto"></i>
                </button>
            </div>
        @endforeach
    </div>
    <div class="form-text mt-3">
        Export mencakup seluruh data yang tersedia
        dalam respons analisis, bukan hanya baris
        yang sedang ditampilkan oleh filter tabel.
    </div>
</div>
