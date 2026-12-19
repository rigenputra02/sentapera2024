@php
    $before = $result['tfidf_features'];
    $after = $result['selected_features'];
    $reduction = $before > 0 && $after !== null ? (($before - $after) / $before) * 100 : null;
@endphp
<div class="dashboard-card mb-4">
    <h5 class="fw-bold mb-1">
        Analisis Dimensi Fitur
    </h5>
    <p class="text-secondary small mb-4">
        Perbandingan jumlah fitur sebelum dan
        sesudah tahap seleksi fitur.
    </p>
    <div class="row g-3 mb-4">
        @foreach ([
        'Data Training' => $result['training_size'],
        'Data Testing' => $result['testing_size'],
        'Fitur TF-IDF' => $before,
        'Fitur Masuk Model' => $after,
    ] as $label => $value)
            <div class="col-sm-6 col-xl-3">
                <div class="border rounded p-3">
                    <div class="stat-label">
                        {{ $label }}
                    </div>
                    <div class="stat-value">
                        {{ $value !== null ? number_format($value, 0, ',', '.') : '—' }}
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @if ($reduction !== null)
        <div class="mb-3">
            <div class="d-flex justify-content-between mb-2">
                <span class="small fw-semibold">
                    Fitur sebelum seleksi
                </span>
                <span class="small">
                    {{ number_format($before, 0, ',', '.') }}
                </span>
            </div>
            <div class="progress" style="height: 22px">
                <div class="progress-bar bg-secondary" style="width: 100%">
                </div>
            </div>
        </div>
        <div class="mb-4">
            <div class="d-flex justify-content-between mb-2">
                <span class="small fw-semibold">
                    Fitur masuk model
                </span>
                <span class="small">
                    {{ number_format($after, 0, ',', '.') }}
                </span>
            </div>
            <div class="progress" style="height: 22px">
                <div class="progress-bar"
                    style="
                        background: #0d9488;
                        width: {{ ($after / $before) * 100 }}%;
                    ">
                </div>
            </div>
        </div>
        <div class="bg-light rounded p-3">
            <div class="stat-label">
                Persentase Reduksi Fitur
            </div>
            <div class="stat-value text-teal">
                {{ number_format($reduction, 2, ',', '.') }}%
            </div>
            <p class="small text-secondary mb-0">
                @if ($result['feature_selection'] === 'no_ig')
                    Model tidak menggunakan Information Gain.
                @elseif ($before === $after)
                    Information Gain tidak mengurangi
                    jumlah fitur pada konfigurasi ini.
                @else
                    Information Gain mengurangi
                    {{ number_format($before - $after, 0, ',', '.') }}
                    fitur dari hasil ekstraksi TF-IDF.
                @endif
            </p>
        </div>
    @endif
</div>
