@extends('layouts.app')
@section('title', 'Analisis Sentimen')
@section('content')
    <div class="mb-4">
        <h3 class="fw-bold mb-1">
            Analisis Sentimen
        </h3>
        <p class="text-secondary mb-0">
            Klasifikasi sentimen masyarakat terhadap
            kebijakan Tabungan Perumahan Rakyat.
        </p>
    </div>
    <!-- Input Section -->
    <div class="dashboard-card mb-4">
        <div class="d-flex align-items-center gap-3 mb-4">
            <div class="stat-icon bg-primary-subtle text-primary">
                <i class="bi bi-chat-square-text"></i>
            </div>
            <div>
                <h5 class="fw-bold mb-1">
                    Input Teks dan Konfigurasi Model
                </h5>
                <small class="text-secondary">
                    Masukkan teks dan pilih model penelitian.
                </small>
            </div>
        </div>
        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('sentiment.process') }}" id="sentimentForm">
            @csrf
            <label class="form-label fw-semibold">
                Teks yang Dianalisis
            </label>
            <textarea name="text" id="inputText" class="form-control" rows="5" maxlength="10000"
                placeholder="Masukkan opini mengenai kebijakan TAPERA..." required>{{ old('text', $text) }}</textarea>
            <div class="d-flex justify-content-between mt-2 mb-3">
                <small class="text-secondary">
                    Maksimal 10.000 karakter
                </small>
                <small class="text-secondary" id="characterCounter">
                    0 / 10000
                </small>
            </div>
            <!-- Sample Text -->
            <div class="d-flex flex-wrap gap-2 mb-4">
                <button type="button" class="btn btn-sm btn-outline-success sample-text"
                    data-text="Program TAPERA membantu masyarakat memiliki rumah sendiri.">
                    Contoh Positif
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger sample-text"
                    data-text="Kebijakan TAPERA sangat memberatkan masyarakat karena menambah potongan gaji.">
                    Contoh Negatif
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary sample-text"
                    data-text="gw gk setuju sm kebijakan tapera yg bikin rakyat susah">
                    Contoh Tidak Baku
                </button>
            </div>
            <hr class="my-4">
            <!-- Model Configuration -->
            <h6 class="fw-bold mb-3">
                Konfigurasi Model
            </h6>
            <div class="row g-3 mb-4">
                <div class="col-lg-4">
                    <label class="form-label fw-semibold">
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
                    <small class="text-secondary" id="algorithmDescription">
                        Metode utama penelitian
                    </small>
                </div>
                <div class="col-lg-4">
                    <label class="form-label fw-semibold">
                        Seleksi Fitur
                    </label>
                    <select name="feature_selection" id="featureSelection" class="form-select">
                        <option value="ig" @selected(old('feature_selection', $feature_selection) === 'ig')>
                            Information Gain
                        </option>
                        <option value="no_ig" @selected(old('feature_selection', $feature_selection) === 'no_ig')>
                            Tanpa Information Gain
                        </option>
                    </select>
                </div>
                <div class="col-lg-4">
                    <label class="form-label fw-semibold">
                        Rasio Training : Testing
                    </label>
                    <select name="ratio" id="ratio" class="form-select">
                        @foreach ([
            '6-4' => '60% : 40%',
            '7-3' => '70% : 30%',
            '8-2' => '80% : 20%',
            '9-1' => '90% : 10%',
        ] as $key => $label)
                            <option value="{{ $key }}" @selected(old('ratio', $ratio) === $key)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <!-- Selected Model -->
            <div class="model-preview mb-4">
                <i class="bi bi-cpu fs-4 text-teal"></i>
                <div>
                    <small class="text-secondary">
                        Model yang dipilih
                    </small>
                    <div class="fw-semibold font-monospace" id="selectedModel">
                        cnb_ig_9-1.joblib
                    </div>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-teal px-4" id="analyzeButton">
                    <i class="bi bi-search me-2"></i>
                    Analisis Sentimen
                </button>
                <a href="{{ route('sentiment') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-clockwise me-2"></i>
                    Reset
                </a>
            </div>
        </form>
    </div>
    @if ($result !== null)
        @php
            $isPositive = $result['prediction'] === 'positif';
            $color = $isPositive ? 'success' : 'danger';
            $icon = $isPositive ? 'bi-emoji-smile' : 'bi-emoji-frown';
        @endphp
        <!-- Prediction Result -->
        <div class="row g-3 mb-4">

            @if (isset($result['history_id']))
                <div class="alert alert-success border-0">

                    <i class="bi bi-check-circle-fill me-2"></i>

                    Hasil prediksi berhasil disimpan ke riwayat.

                    <a href="{{ route('history.show', $result['history_id']) }}" class="alert-link ms-2">

                        Lihat riwayat

                    </a>

                </div>
            @elseif (isset($result['history_warning']))
                <div class="alert alert-warning">

                    {{ $result['history_warning'] }}

                </div>
            @endif

            <div class="col-lg-5">
                <div class="dashboard-card h-100">
                    <h5 class="fw-bold mb-4">
                        Hasil Klasifikasi
                    </h5>
                    <div class="text-center py-3">
                        <div
                            class="sentiment-result-icon
                    bg-{{ $color }}-subtle
                    text-{{ $color }} mx-auto mb-3">
                            <i class="bi {{ $icon }}"></i>
                        </div>
                        <div class="text-secondary small mb-1">
                            Prediksi Sentimen
                        </div>
                        <h2 class="fw-bold text-{{ $color }}">
                            {{ strtoupper($result['prediction']) }}
                        </h2>
                        <p class="text-secondary small mb-0">
                            {{ $result['model_name'] }}
                        </p>
                    </div>
                </div>
            </div>
            <!-- Probability / Decision Score -->
            <div class="col-lg-7">
                <div class="dashboard-card h-100">
                    @if ($result['algorithm'] === 'cnb')
                        <h5 class="fw-bold mb-4">
                            Probabilitas Kelas
                        </h5>
                        @forelse ($result['probabilities']
                                            as $label => $probability)
                            @php
                                $percentage = $probability * 100;
                                $barColor = $label === 'positif' ? 'success' : 'danger';
                            @endphp
                            <div class="mb-4">
                                <div class="d-flex
                            justify-content-between mb-2">
                                    <span class="fw-semibold">
                                        {{ ucfirst($label) }}
                                    </span>
                                    <span class="fw-bold
                                text-{{ $barColor }}">
                                        {{ number_format($percentage, 2, ',', '.') }}%
                                    </span>
                                </div>
                                <div class="progress
                            sentiment-progress">
                                    <div class="progress-bar
                                bg-{{ $barColor }}"
                                        role="progressbar" style="width: {{ $percentage }}%"
                                        aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100">
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-secondary">
                                Probabilitas tidak tersedia.
                            </p>
                        @endforelse
                        <small class="text-secondary">
                            Probabilitas berasal dari output
                            predict_proba() model CNB dan
                            belum tentu terkalibrasi.
                        </small>
                    @else
                        <h5 class="fw-bold mb-4">
                            SVM Decision Score
                        </h5>
                        @php
                            $scores = is_array($result['decision_score'])
                                ? $result['decision_score']
                                : [$result['decision_score']];
                        @endphp
                        @forelse ($scores as $score)
                            @if (is_numeric($score))
                                <div class="decision-score mb-3">
                                    {{ number_format((float) $score, 6, '.', '') }}
                                </div>
                            @else
                                <p class="text-secondary">
                                    Decision score tidak tersedia.
                                </p>
                            @endif
                        @empty
                            <p class="text-secondary">
                                Decision score tidak tersedia.
                            </p>
                        @endforelse
                        @if (count($result['classes']) === 2)
                            <div class="small text-secondary mb-3">
                                <div>
                                    Skor negatif:
                                    {{ $result['classes'][0] }}
                                </div>
                                <div>
                                    Skor positif:
                                    {{ $result['classes'][1] }}
                                </div>
                            </div>
                        @endif
                        <div class="alert alert-info small mb-0">
                            Decision score menunjukkan posisi
                            terhadap batas keputusan SVM,
                            bukan probabilitas atau persentase
                            tingkat keyakinan.
                        </div>
                    @endif
                </div>
                @include('pages.sentiment.components.feature-summary')
            </div>
        </div>
        <!-- Text Information -->
        <div class="dashboard-card mb-4">
            <h5 class="fw-bold mb-4">
                Informasi Teks
            </h5>
            <label class="fw-semibold small mb-2">
                Original Text
            </label>
            <div class="step-result mb-4">{{ $text }}</div>
            <label class="fw-semibold small mb-2">
                Preprocessed Text
            </label>
            <div class="step-result">{{ $result['processed_text'] ?? 'Tidak tersedia' }}</div>
        </div>
        <!-- Model Information -->
        <div class="dashboard-card mb-4">
            <h5 class="fw-bold mb-4">
                Informasi Model
            </h5>
            <div class="table-responsive">
                <table class="table model-information-table mb-0">
                    <tbody>
                        <tr>
                            <th>Algoritma</th>
                            <td>{{ $result['model_name'] }}</td>
                        </tr>
                        <tr>
                            <th>Ekstraksi Fitur</th>
                            <td>TF-IDF</td>
                        </tr>
                        <tr>
                            <th>Seleksi Fitur</th>
                            <td>
                                {{ $result['feature_selection'] }}
                            </td>
                        </tr>
                        <tr>
                            <th>Rasio Training : Testing</th>
                            <td>{{ $result['ratio'] }}</td>
                        </tr>
                        <tr>
                            <th>Model File</th>
                            <td>
                                <code>{{ $result['model_file'] }}</code>
                            </td>
                        </tr>
                        <tr>
                            <th>Hasil Prediksi</th>
                            <td>
                                <span class="badge text-bg-{{ $color }}">
                                    {{ ucfirst($result['prediction']) }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="alert alert-light border small">
            <i class="bi bi-info-circle me-2"></i>
            Hasil klasifikasi merupakan prediksi model
            machine learning dan tidak selalu mencerminkan
            label sentimen yang sebenarnya.
        </div>
    @endif
@endsection
@push('scripts')
    <script src="{{ asset('assets/js/sentiment.js') }}"></script>
@endpush
