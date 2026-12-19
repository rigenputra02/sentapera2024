@extends('layouts.app')
@section('title', 'Ekstraksi & Seleksi Fitur')
@section('content')
    @php
        $tfidf = $result['tfidf'] ?? [];
        $ig = $result['information_gain'] ?? [];
        $vectors = $result['vectors'] ?? [];
        $tfidfStats = $tfidf['statistics'] ?? [];
        $igStats = $ig['statistics'] ?? [];
        $parameters = $tfidf['parameters'] ?? [];
        $features = $tfidf['features'] ?? [];
        $topFeatures = $ig['top_features'] ?? [];
        $unknownTerms = $tfidf['unknown_terms'] ?? [];
        $igEnabled = $ig['enabled'] ?? false;
    @endphp
    {{-- Page heading --}}
    <div class="mb-4">
        <h3 class="fw-bold mb-1">
            Ekstraksi & Seleksi Fitur
        </h3>
        <p class="text-secondary mb-0">
            Visualisasi pembobotan TF-IDF dan seleksi fitur
            Information Gain berdasarkan pipeline model penelitian.
        </p>
    </div>
    {{-- Error messages --}}
    @if (session('error'))
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-circle me-2"></i>
            {{ session('error') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    {{-- Analysis form --}}
    <div class="dashboard-card mb-4">
        <h5 class="fw-semibold mb-3">
            <i class="bi bi-sliders me-2"></i>
            Konfigurasi Analisis
        </h5>
        <form method="POST" action="{{ route('features.process') }}" id="featureAnalysisForm">
            @csrf
            <div class="mb-3">
                <label for="text" class="form-label fw-semibold">
                    Teks yang akan dianalisis
                </label>
                <textarea name="text" id="text" class="form-control" rows="5" maxlength="10000" required
                    placeholder="Masukkan teks terkait kebijakan TAPERA...">{{ old('text', $text) }}</textarea>
                <div class="form-text">
                    Maksimal 10.000 karakter.
                </div>
            </div>
            <div class="row g-3 mb-4">
                {{-- Algorithm --}}
                <div class="col-lg-3 col-md-6">
                    <label for="algorithm" class="form-label">
                        Algoritma
                    </label>
                    <select name="algorithm" id="algorithm" class="form-select">
                        <option value="cnb" @selected(old('algorithm', $algorithm) === 'cnb')>
                            Complement Naive Bayes
                        </option>
                        <option value="svm" @selected(old('algorithm', $algorithm) === 'svm')>
                            Support Vector Machine
                        </option>
                    </select>
                </div>
                {{-- Feature selection --}}
                <div class="col-lg-3 col-md-6">
                    <label for="feature_selection" class="form-label">
                        Seleksi Fitur
                    </label>
                    <select name="feature_selection" id="feature_selection" class="form-select">
                        <option value="ig" @selected(old('feature_selection', $featureSelection) === 'ig')>
                            Dengan Information Gain
                        </option>
                        <option value="no_ig" @selected(old('feature_selection', $featureSelection) === 'no_ig')>
                            Tanpa Information Gain
                        </option>
                    </select>
                </div>
                {{-- Ratio --}}
                <div class="col-lg-3 col-md-6">
                    <label for="ratio" class="form-label">
                        Rasio Train:Test
                    </label>
                    <select name="ratio" id="ratio" class="form-select">
                        @foreach (['6-4', '7-3', '8-2', '9-1'] as $item)
                            <option value="{{ $item }}" @selected(old('ratio', $ratio) === $item)>
                                {{ str_replace('-', ':', $item) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                {{-- Top IG ranking --}}
                <div class="col-lg-3 col-md-6">
                    <label for="top_k" class="form-label">
                        Jumlah Ranking IG
                    </label>
                    <input type="number" name="top_k" id="top_k" class="form-control" min="1" max="200"
                        required value="{{ old('top_k', $topK) }}">
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-teal" id="featureSubmitButton">
                    <i class="bi bi-play-circle me-1"></i>
                    Analisis Fitur
                </button>
                <a href="{{ route('features') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    Reset
                </a>
            </div>
        </form>
    </div>
    {{-- Analysis results --}}
    @if ($result !== null)
        {{-- Model information --}}
        <div class="dashboard-card mb-4">
            <h5 class="fw-semibold mb-3">
                Konfigurasi Model
            </h5>
            <div class="row g-3">
                <div class="col-md-4">
                    <small class="text-secondary">
                        Model Pipeline
                    </small>
                    <div class="fw-semibold text-break">
                        {{ $result['model_file'] ?? '-' }}
                    </div>
                </div>
                <div class="col-md-4">
                    <small class="text-secondary">
                        Rasio Train:Test
                    </small>
                    <div class="fw-semibold">
                        {{ $result['ratio'] ?? '-' }}
                    </div>
                </div>
                <div class="col-md-4">
                    <small class="text-secondary">
                        Information Gain
                    </small>
                    <div class="fw-semibold">
                        {{ $igEnabled ? 'Aktif' : 'Tidak aktif' }}
                    </div>
                </div>
            </div>
        </div>
        {{-- Processed text --}}
        <div class="dashboard-card mb-4">
            <h5 class="fw-semibold mb-3">
                Hasil Preprocessing
            </h5>
            <div class="bg-light border rounded p-3 text-break">
                {{ $result['processed_text'] ?? '-' }}
            </div>
        </div>
        @include('pages.features.components.pipeline')
        {{-- Feature statistics --}}
        <div class="row g-3 mb-4">
            @php
                $statistics = [
                    [
                        'label' => 'Vocabulary TF-IDF',
                        'value' => number_format($igStats['total_features'] ?? 0, 0, ',', '.'),
                        'icon' => 'bi-grid-3x3-gap',
                    ],
                    [
                        'label' => 'Fitur Dipertahankan',
                        'value' => number_format($igStats['selected_features'] ?? 0, 0, ',', '.'),
                        'icon' => 'bi-check2-square',
                    ],
                    [
                        'label' => 'Fitur Dieliminasi',
                        'value' => number_format($igStats['removed_features'] ?? 0, 0, ',', '.'),
                        'icon' => 'bi-funnel',
                    ],
                    [
                        'label' => 'Reduksi Dimensi',
                        'value' => number_format($igStats['reduction_percentage'] ?? 0, 2, ',', '.') . '%',
                        'icon' => 'bi-bar-chart',
                    ],
                ];
            @endphp
            @foreach ($statistics as $stat)
                <div class="col-xl-3 col-sm-6">
                    <div class="dashboard-card">
                        <div class="stat-icon mb-3">
                            <i class="bi {{ $stat['icon'] }}"></i>
                        </div>
                        <div class="stat-label">
                            {{ $stat['label'] }}
                        </div>
                        <div class="stat-value">
                            {{ $stat['value'] }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        {{-- TF-IDF parameters --}}
        <div class="dashboard-card mb-4">
            <h5 class="fw-semibold mb-3">
                Parameter TF-IDF
            </h5>
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Parameter</th>
                            <th>Nilai</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($parameters as $key => $value)
                            <tr>
                                <td>
                                    <code>{{ $key }}</code>
                                </td>
                                <td>
                                    @if (is_bool($value))
                                        {{ $value ? 'True' : 'False' }}
                                    @elseif(is_array($value))
                                        ({{ implode(', ', $value) }})
                                    @else
                                        {{ $value ?? '-' }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @include('pages.features.components.tfidf-charts')
        {{-- TF-IDF weighting --}}
        <div class="dashboard-card mb-4">
            <h5 class="fw-semibold mb-2">
                Pembobotan TF-IDF
            </h5>
            <p class="text-secondary small">
                Bobot dihitung menggunakan vectorizer
                hasil fitting pada data training.
            </p>
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <div class="bg-light rounded border p-3">
                        <small class="text-secondary">
                            Fitur Aktif
                        </small>
                        <h5 class="mb-0 mt-1">
                            {{ $tfidfStats['active_features'] ?? 0 }}
                        </h5>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="bg-light rounded border p-3">
                        <small class="text-secondary">
                            Fitur Bernilai Nol
                        </small>
                        <h5 class="mb-0 mt-1">
                            {{ $tfidfStats['zero_features'] ?? 0 }}
                        </h5>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="bg-light rounded border p-3">
                        <small class="text-secondary">
                            Faktor Normalisasi
                        </small>
                        <h5 class="mb-0 mt-1">
                            {{ isset($tfidfStats['normalization_factor'])
                                ? number_format($tfidfStats['normalization_factor'], 4, '.', '')
                                : '-' }}
                        </h5>
                    </div>
                </div>
            </div>
            @if ($result['warnings']['empty_vector'] ?? false)
                <div class="alert alert-warning">
                    Tidak terdapat fitur aktif yang dikenali
                    dalam vocabulary model.
                </div>
            @endif
            <div class="feature-table-toolbar">

                <input type="search" id="tfidfSearch" class="form-control form-control-sm"
                    placeholder="Cari term TF-IDF...">

                <span id="tfidfTableCount" class="feature-table-count"></span>

            </div>
            <div class="table-responsive">
                <table id="tfidfFeatureTable" class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Term</th>
                            <th>Frekuensi</th>
                            <th>TF</th>
                            <th>IDF</th>
                            <th>TF × IDF</th>
                            <th>TF-IDF L2</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($features as $feature)
                            <tr data-term="{{ $feature['term'] }}">
                                <td>{{ $loop->iteration }}</td>
                                <td class="fw-semibold">
                                    {{ $feature['term'] }}
                                </td>
                                <td>{{ $feature['frequency'] }}</td>
                                <td>
                                    {{ number_format($feature['tf'], 4, '.', '') }}
                                </td>
                                <td>
                                    {{ number_format($feature['idf'], 4, '.', '') }}
                                </td>
                                <td>
                                    {{ number_format($feature['raw_tfidf'], 4, '.', '') }}
                                </td>
                                <td class="fw-semibold text-success">
                                    {{ number_format($feature['tfidf'], 4, '.', '') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-secondary py-4">
                                    Tidak ada fitur aktif.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @include('pages.features.components.tfidf-calculation')
        {{-- Out-of-vocabulary terms --}}
        @if (count($unknownTerms) > 0)
            <div class="dashboard-card mb-4">
                <h5 class="fw-semibold mb-2">
                    Term di Luar Vocabulary
                </h5>
                <p class="text-secondary small">
                    Term berikut tidak tersedia dalam
                    vocabulary model sehingga tidak memiliki
                    kolom pada vektor TF-IDF.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($unknownTerms as $term)
                        <span class="badge bg-light text-dark border p-2">
                            {{ $term['term'] }}
                            ({{ $term['frequency'] }})
                        </span>
                    @endforeach
                </div>
            </div>
        @endif
        @include('pages.features.components.ig-charts')
        {{-- Information Gain --}}
        <div class="dashboard-card mb-4">
            <h5 class="fw-semibold mb-3">
                Seleksi Fitur Information Gain
            </h5>
            @if (!$igEnabled)
                <div class="alert alert-secondary mb-0">
                    <i class="bi bi-info-circle me-2"></i>
                    Model ini tidak menggunakan Information Gain.
                    Seluruh fitur TF-IDF diteruskan ke classifier.
                </div>
            @else
                <div class="alert alert-info">
                    @if (($ig['selection_status'] ?? '') === 'all_retained')
                        Information Gain dijalankan, tetapi
                        seluruh fitur dipertahankan karena
                        jumlah fitur tidak melebihi target seleksi.
                    @else
                        Information Gain mempertahankan
                        {{ number_format($igStats['selected_features'] ?? 0, 0, ',', '.') }}
                        dari
                        {{ number_format($igStats['total_features'] ?? 0, 0, ',', '.') }}
                        fitur vocabulary model.
                    @endif
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <small class="text-secondary">
                            Parameter K
                        </small>
                        <h5>{{ $ig['k'] ?? '-' }}</h5>
                    </div>
                    <div class="col-md-4">
                        <small class="text-secondary">
                            Fitur Aktif Sebelum IG
                        </small>
                        <h5>
                            {{ $igStats['active_before'] ?? 0 }}
                        </h5>
                    </div>
                    <div class="col-md-4">
                        <small class="text-secondary">
                            Fitur Aktif Setelah IG
                        </small>
                        <h5>
                            {{ $igStats['active_after'] ?? 0 }}
                        </h5>
                    </div>
                </div>
                <h6 class="fw-semibold">
                    Seleksi Fitur pada Dokumen
                </h6>
                <div class="feature-table-toolbar">

                    <input type="search" id="igSearch" class="form-control form-control-sm"
                        placeholder="Cari term...">

                    <select id="igStatusFilter" class="form-select form-select-sm">

                        <option value="all">
                            Semua Status
                        </option>

                        <option value="selected">
                            Terpilih
                        </option>

                        <option value="removed">
                            Dieliminasi
                        </option>

                    </select>

                    <span id="igTableCount" class="feature-table-count"></span>

                </div>
                <div class="table-responsive mb-4">
                    <table id="igFeatureTable" class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Term</th>
                                <th>TF-IDF</th>
                                <th>IG Score (nats)</th>
                                <th>Ranking Global</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($features as $feature)
                                <tr data-term="{{ $feature['term'] }}"
                                    data-status="{{ $feature['selected'] ? 'selected' : 'removed' }}">
                                    <td>{{ $feature['term'] }}</td>
                                    <td>
                                        {{ number_format($feature['tfidf'], 4, '.', '') }}
                                    </td>
                                    <td>
                                        {{ isset($feature['ig_score']) ? number_format($feature['ig_score'], 6, '.', '') : '-' }}
                                    </td>
                                    <td>
                                        {{ $feature['ig_rank'] ?? '-' }}
                                    </td>
                                    <td>
                                        @if ($feature['selected'])
                                            <span class="badge bg-success">
                                                Terpilih
                                            </span>
                                        @else
                                            <span class="badge bg-danger">
                                                Eliminasi
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-secondary">
                                        Tidak ada fitur aktif.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <h6 class="fw-semibold">
                    Ranking Information Gain Global
                </h6>
                <p class="small text-secondary">
                    Ranking berdasarkan seluruh vocabulary
                    hasil training, bukan hanya term yang
                    muncul pada dokumen pengguna.
                </p>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Ranking</th>
                                <th>Term</th>
                                <th>IG Score (nats)</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($topFeatures as $feature)
                                <tr>
                                    <td>{{ $feature['rank'] }}</td>
                                    <td>{{ $feature['term'] }}</td>
                                    <td>
                                        {{ isset($feature['ig_score']) ? number_format($feature['ig_score'], 6, '.', '') : '-' }}
                                    </td>
                                    <td>
                                        @if ($feature['selected'])
                                            <span class="badge bg-success">
                                                Terpilih
                                            </span>
                                        @else
                                            <span class="badge bg-danger">
                                                Eliminasi
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        {{-- Vector transformation --}}
        <div class="dashboard-card mb-4">
            <h5 class="fw-semibold mb-3">
                Transformasi Vektor Fitur
            </h5>
            <div class="row g-3 align-items-center text-center">
                <div class="col-md-5">
                    <div class="border rounded bg-light p-4">
                        <small class="text-secondary">
                            Sebelum Seleksi
                        </small>
                        <h3 class="fw-bold mt-2">
                            {{ implode(' × ', $vectors['before_shape'] ?? []) }}
                        </h3>
                        <small>
                            {{ $igStats['active_before'] ?? 0 }}
                            fitur aktif
                        </small>
                    </div>
                </div>
                <div class="col-md-2">
                    <i class="bi bi-arrow-right fs-2 text-secondary d-none d-md-inline"></i>
                    <i class="bi bi-arrow-down fs-2 text-secondary d-md-none"></i>
                </div>
                <div class="col-md-5">
                    <div class="border rounded bg-light p-4">
                        <small class="text-secondary">
                            Setelah Seleksi
                        </small>
                        <h3 class="fw-bold text-success mt-2">
                            {{ implode(' × ', $vectors['after_shape'] ?? []) }}
                        </h3>
                        <small>
                            {{ $igStats['active_after'] ?? 0 }}
                            fitur aktif
                        </small>
                    </div>
                </div>
            </div>
            @if ($result['warnings']['empty_selected_vector'] ?? false)
                <div class="alert alert-warning mt-3 mb-0">
                    Vektor akhir tidak memiliki fitur aktif.
                </div>
            @endif
            <p class="text-secondary small mt-3 mb-0">
                Dimensi matriks mencakup seluruh fitur,
                termasuk fitur dengan bobot nol.
                Information Gain hanya menyeleksi kolom
                tanpa menghitung ulang bobot TF-IDF.
            </p>
        </div>
    @endif
    @if ($result !== null)
        <script type="application/json"
            id="featureAnalysisData">{!! json_encode(
                $result,
                JSON_HEX_TAG
                | JSON_HEX_AMP
                | JSON_HEX_APOS
                | JSON_HEX_QUOT
                | JSON_INVALID_UTF8_SUBSTITUTE
            ) !!}</script>
        @include('pages.features.components.sparse-vector')
        @include('pages.features.components.export')
        @include('pages.features.components.next-step')
    @endif
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/features.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('assets/js/features.js') }}"></script>
    <script src="{{ asset('assets/js/features-export.js') }}"></script>
@endpush
