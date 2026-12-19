@extends('layouts.app')
@section('title', 'Perbandingan Model')
@section('content')
    <div class="mb-4">
        <h3 class="fw-bold mb-1">
            Perbandingan Model
        </h3>
        <p class="text-secondary mb-0">
            Perbandingan Complement Naive Bayes dan
            Support Vector Machine dengan dan tanpa
            seleksi fitur Information Gain.
        </p>
    </div>
    <!-- Input Section -->
    <div class="dashboard-card mb-4">
        <h5 class="fw-bold mb-3">
            Input Teks dan Konfigurasi
        </h5>
        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('comparison.process') }}" id="comparisonForm">
            @csrf
            <label class="form-label fw-semibold">
                Teks yang Dianalisis
            </label>
            <textarea name="text" id="inputText" class="form-control" rows="5" maxlength="10000"
                placeholder="Masukkan opini mengenai kebijakan TAPERA..." required>{{ old('text', $text) }}</textarea>
            <div class="text-end mt-2 mb-3">
                <small class="text-secondary" id="characterCounter">
                    0 / 10000
                </small>
            </div>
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
                    data-text="Tujuan TAPERA sebenarnya baik, tetapi potongan gajinya terlalu memberatkan masyarakat.">
                    Contoh Campuran
                </button>
            </div>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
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
                <div class="col-md-6">
                    <label class="form-label fw-semibold">
                        Jumlah Model
                    </label>
                    <input type="text" class="form-control" value="4 Model Klasifikasi" readonly>
                </div>
            </div>
            <!-- Model Preview -->
            <div class="row g-2 mb-4">
                @foreach ([
            'cnb_ig' => 'CNB + IG',
            'cnb_no_ig' => 'CNB tanpa IG',
            'svm_ig' => 'SVM + IG',
            'svm_no_ig' => 'SVM tanpa IG',
        ] as $key => $label)
                    <div class="col-sm-6 col-xl-3">
                        <div class="comparison-model-preview">
                            <div class="fw-semibold small">
                                {{ $label }}
                            </div>
                            <small class="text-secondary
                            font-monospace model-filename"
                                data-model="{{ $key }}">
                                {{ $key }}_{{ old('ratio', $ratio) }}.joblib
                            </small>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-teal px-4" id="compareButton">
                    <i class="bi bi-bar-chart me-2"></i>
                    Bandingkan Model
                </button>
                <a href="{{ route('comparison') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-clockwise me-2"></i>
                    Reset
                </a>
            </div>
        </form>
    </div>
    @if ($statistics !== null)
        <!-- Statistics -->
        <div class="row g-3 mb-4">
            @foreach ([
            [
                'label' => 'Model Diuji',
                'value' => $statistics['total_models'],
                'icon' => 'bi-cpu',
                'color' => 'primary',
            ],
            [
                'label' => 'Prediksi Positif',
                'value' => $statistics['positive'],
                'icon' => 'bi-emoji-smile',
                'color' => 'success',
            ],
            [
                'label' => 'Prediksi Negatif',
                'value' => $statistics['negative'],
                'icon' => 'bi-emoji-frown',
                'color' => 'danger',
            ],
            [
                'label' => 'Kesepakatan Model',
                'value' => $statistics['agreement'] . '%',
                'icon' => 'bi-intersect',
                'color' => 'info',
            ],
        ] as $stat)
                <div class="col-sm-6 col-xl-3">
                    <div class="dashboard-card h-100">
                        <div class="d-flex align-items-center gap-3">
                            <div
                                class="stat-icon
                        bg-{{ $stat['color'] }}-subtle
                        text-{{ $stat['color'] }}">
                                <i class="bi {{ $stat['icon'] }}"></i>
                            </div>
                            <div>
                                <div class="stat-label">
                                    {{ $stat['label'] }}
                                </div>
                                <div class="fs-3 fw-bold">
                                    {{ $stat['value'] }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <!-- Model Results -->
        <div class="d-flex justify-content-between
    align-items-center mb-3">
            <h5 class="fw-bold mb-0">
                Hasil Perbandingan
            </h5>
            <span class="text-secondary small">
                Rasio {{ str_replace('-', ':', $ratio) }}
            </span>
        </div>
        <div class="row g-3 mb-4">
            @foreach ($results as $model)
                @php
                    $isPositive = $model['prediction'] === 'positif';
                    $color = $isPositive ? 'success' : 'danger';
                @endphp
                <div class="col-md-6">
                    <div class="dashboard-card
                comparison-result-card h-100">
                        <div
                            class="d-flex
                    justify-content-between
                    align-items-start gap-2 mb-3">
                            <div>
                                <h6 class="fw-bold mb-1">
                                    {{ $model['model_name'] }}
                                </h6>
                                <small class="text-secondary">
                                    {{ $model['algorithm'] === 'CNB' ? 'Metode utama' : 'Metode pembanding' }}
                                </small>
                            </div>
                            <span class="badge text-bg-light">
                                {{ $model['ratio'] }}
                            </span>
                        </div>
                        <div class="d-flex align-items-center
                    gap-3 mb-4">
                            <div
                                class="comparison-sentiment-icon
                        bg-{{ $color }}-subtle
                        text-{{ $color }}">
                                <i
                                    class="bi {{ $isPositive ? 'bi-emoji-smile' : 'bi-emoji-frown' }}"></i>
                            </div>
                            <div>
                                <small class="text-secondary">
                                    Hasil Prediksi
                                </small>
                                <h3 class="fw-bold
                            text-{{ $color }} mb-0">
                                    {{ strtoupper($model['prediction']) }}
                                </h3>
                            </div>
                        </div>
                        @if ($model['algorithm'] === 'CNB')
                            @forelse ($model['probabilities']
                            as $label => $probability)
                                @php
                                    $percentage = $probability * 100;
                                    $barColor = $label === 'positif' ? 'success' : 'danger';
                                @endphp
                                <div class="mb-3">
                                    <div
                                        class="d-flex
                                justify-content-between
                                small mb-1">
                                        <span>{{ ucfirst($label) }}</span>
                                        <strong>
                                            {{ number_format($percentage, 2, ',', '.') }}%
                                        </strong>
                                    </div>
                                    <div class="progress" style="height: 10px">
                                        <div class="progress-bar
                                    bg-{{ $barColor }}"
                                            style="width: {{ $percentage }}%">
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <p class="small text-secondary">
                                    Probabilitas tidak tersedia.
                                </p>
                            @endforelse
                        @else
                            <small class="text-secondary">
                                Decision Score
                            </small>
                            <div class="comparison-score mb-3">
                                {{ $model['decision_score'] !== null ? number_format($model['decision_score'], 6, '.', '') : 'Tidak tersedia' }}
                            </div>
                            <small class="text-secondary">
                                Skor keputusan SVM, bukan probabilitas.
                            </small>
                        @endif
                        <hr>
                        <small class="text-secondary">
                            Model File
                        </small>
                        <div class="font-monospace small
                    text-break">
                            {{ $model['model_file'] }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <!-- Prediction Distribution -->
        <div class="row g-3 mb-4">
            <div class="col-lg-5">
                <div class="dashboard-card h-100">
                    <h5 class="fw-bold mb-3">
                        Distribusi Prediksi
                    </h5>
                    <div class="comparison-chart">
                        <canvas id="comparisonChart" data-positive="{{ $statistics['positive'] }}"
                            data-negative="{{ $statistics['negative'] }}">
                        </canvas>
                    </div>
                    <div class="text-center mt-3">
                        <small class="text-secondary">
                            Prediksi Mayoritas
                        </small>
                        <h5 class="fw-bold mb-0">
                            {{ ucfirst($statistics['majority']) }}
                        </h5>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="dashboard-card h-100">
                    <h5 class="fw-bold mb-4">
                        Ringkasan Perbandingan
                    </h5>
                    <div class="comparison-summary mb-3">
                        <h6 class="fw-semibold">
                            Kesamaan Prediksi
                        </h6>
                        <p class="small mb-0">
                            @if ($statistics['unanimous'])
                                Seluruh model menghasilkan
                                prediksi sentimen yang sama.
                            @elseif ($statistics['majority'] === 'seimbang')
                                Dua model memprediksi positif
                                dan dua model memprediksi negatif.
                            @else
                                Mayoritas model menghasilkan
                                prediksi sentimen
                                {{ $statistics['majority'] }}.
                            @endif
                        </p>
                    </div>
                    <div class="comparison-summary mb-3">
                        <h6 class="fw-semibold">
                            Perbandingan IG pada CNB
                        </h6>
                        <p class="small mb-0">
                            {{ $statistics['cnb_ig_changed']
                                ? 'CNB dengan dan tanpa IG menghasilkan prediksi berbeda.'
                                : 'CNB dengan dan tanpa IG menghasilkan prediksi yang sama.' }}
                        </p>
                    </div>
                    <div class="comparison-summary">
                        <h6 class="fw-semibold">
                            Perbandingan IG pada SVM
                        </h6>
                        <p class="small mb-0">
                            {{ $statistics['svm_ig_changed']
                                ? 'SVM dengan dan tanpa IG menghasilkan prediksi berbeda.'
                                : 'SVM dengan dan tanpa IG menghasilkan prediksi yang sama.' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <!-- Comparison Table -->
        <div class="dashboard-card mb-4">
            <h5 class="fw-bold mb-4">
                Tabel Perbandingan Model
            </h5>
            <div class="table-responsive">
                <table class="table table-hover
            align-middle comparison-table">
                    <thead>
                        <tr>
                            <th>Model</th>
                            <th>Seleksi Fitur</th>
                            <th>Rasio</th>
                            <th>Prediksi</th>
                            <th>Probabilitas Kelas Prediksi</th>
                            <th>Decision Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($results as $model)
                            <tr>
                                <td class="fw-semibold">
                                    {{ $model['algorithm'] }}
                                </td>
                                <td>
                                    {{ $model['feature_selection'] }}
                                </td>
                                <td>{{ $model['ratio'] }}</td>
                                <td>
                                    <span
                                        class="badge
                                text-bg-{{ $model['prediction'] === 'positif' ? 'success' : 'danger' }}">
                                        {{ ucfirst($model['prediction']) }}
                                    </span>
                                </td>
                                <td>
                                    {{ $model['prediction_probability'] !== null
                                        ? number_format($model['prediction_probability'] * 100, 2, ',', '.') . '%'
                                        : '—' }}
                                </td>
                                <td>
                                    {{ $model['decision_score'] !== null ? number_format($model['decision_score'], 6, '.', '') : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <small class="text-secondary">
                Probabilitas CNB dan decision score SVM
                memiliki interpretasi yang berbeda dan
                tidak dapat dibandingkan secara langsung.
            </small>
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
            <div class="step-result">{{ $processedText ?? 'Tidak tersedia' }}</div>
        </div>
        <div class="alert alert-light border small">
            <i class="bi bi-info-circle me-2"></i>
            Perbandingan ini menunjukkan hasil inferensi
            terhadap satu teks. Penentuan performa model
            terbaik harus berdasarkan hasil evaluasi
            terhadap data pengujian.
        </div>
    @endif
@endsection
@push('scripts')
    <script src="{{ asset('assets/js/comparison.js') }}"></script>
@endpush
