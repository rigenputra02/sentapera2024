@extends('layouts.app')
@section('title', 'Detail Evaluasi')
@section('content')
    <div class="d-flex flex-wrap
    justify-content-between align-items-center
    gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1">
                Detail Evaluasi Model
            </h3>
            <p class="text-secondary mb-0">
                {{ $result['model'] }}
                — Rasio {{ $result['ratio'] }}
            </p>
        </div>
        <a href="{{ route('evaluation') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-2"></i>
            Kembali
        </a>
    </div>
    <!-- Metrics -->
    <div class="row g-3 mb-4">
        @foreach ([
            'accuracy' => 'Test Accuracy',
            'macro_f1' => 'Test Macro F1',
            'weighted_f1' => 'Test Weighted F1',
            'cv_macro_f1' => 'CV Macro F1',
        ] as $key => $label)
            <div class="col-sm-6 col-xl-3">
                <div class="dashboard-card h-100">
                    <div class="stat-label mb-2">
                        {{ $label }}
                    </div>
                    <div class="stat-value text-teal">
                        {{ number_format($result[$key] * 100, 2, ',', '.') }}%
                    </div>
                    <div class="progress mt-3" style="height: 8px">
                        <div class="progress-bar"
                            style="background: #0d9488;
                        width: {{ $result[$key] * 100 }}%">
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="row g-3 mb-4">
        <!-- Model Information -->
        <div class="col-lg-6">
            <div class="dashboard-card h-100">
                <h5 class="fw-bold mb-4">
                    Informasi Model
                </h5>
                <table class="table
                model-information-table mb-0">
                    <tbody>
                        <tr>
                            <th>Model</th>
                            <td>{{ $result['model'] }}</td>
                        </tr>
                        <tr>
                            <th>Algoritma</th>
                            <td>{{ $result['algorithm'] }}</td>
                        </tr>
                        <tr>
                            <th>Ekstraksi Fitur</th>
                            <td>TF-IDF</td>
                        </tr>
                        <tr>
                            <th>Seleksi Fitur</th>
                            <td>
                                {{ $result['feature_selection'] === 'ig' ? 'Information Gain' : 'Tanpa Information Gain' }}
                            </td>
                        </tr>
                        <tr>
                            <th>Rasio Data</th>
                            <td>{{ $result['ratio'] }}</td>
                        </tr>
                        <tr>
                            <th>Cross-validation</th>
                            <td>Stratified 5-Fold</td>
                        </tr>
                        <tr>
                            <th>Waktu Proses</th>
                            <td>
                                {{ number_format($result['process_time'], 2, ',', '.') }}
                                detik
                            </td>
                        </tr>
                        <tr>
                            <th>Model File</th>
                            <td>
                                <code>
                                    {{ $result['model_type'] }}_{{ $result['ratio_slug'] }}.joblib
                                </code>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <!-- Hyperparameters -->
        <div class="col-lg-6">
            <div class="dashboard-card h-100">
                <h5 class="fw-bold mb-4">
                    Best Hyperparameters
                </h5>
                <div class="table-responsive">
                    <table class="table
                    evaluation-table mb-0">
                        <thead>
                            <tr>
                                <th>Parameter</th>
                                <th>Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($result['best_parameters']
                                        as $parameter => $value)
                                <tr>
                                    <td>
                                        <code>{{ $parameter }}</code>
                                    </td>
                                    <td class="font-monospace">
                                        {{ is_string($value) ? $value : json_encode($value) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2">
                                        Parameter tidak tersedia.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <!-- Cross-validation -->
    @include('pages.evaluation.components.cross-validation')
    {{-- <div class="dashboard-card mb-4">
        <h5 class="fw-bold mb-1">
            Stratified K-Fold Cross-Validation
        </h5>
        <p class="small text-secondary mb-4">
            Ilustrasi pembagian data training
            menggunakan lima fold.
        </p>
        <div class="table-responsive">
            <div class="fold-visualization">
                @for ($i = 0; $i < 5; $i++)
                    <div class="fold-row">
                        <div class="fold-label">
                            Fold {{ $i + 1 }}
                        </div>
                        @for ($j = 0; $j < 5; $j++)
                            <div
                                class="fold-block
                            {{ $i === $j ? 'fold-validation' : 'fold-training' }}">
                                {{ $i === $j ? 'Validation' : 'Training' }}
                            </div>
                        @endfor
                    </div>
                @endfor
            </div>
        </div>
        <div class="d-flex gap-3 mt-3 small">
            <span>
                <span class="fold-legend
                fold-training"></span>
                Training
            </span>
            <span>
                <span class="fold-legend
                fold-validation"></span>
                Validation
            </span>
        </div>
        <hr>
        <div class="stat-label">
            Mean CV Macro F1
        </div>
        <div class="stat-value text-teal">
            {{ number_format($result['cv_macro_f1'] * 100, 2, ',', '.') }}%
        </div>
        <small class="text-secondary">
            Nilai individual setiap fold belum
            tersedia dalam file hasil evaluasi.
        </small>
    </div> --}}
    <!-- Additional Evaluation -->
    <!-- Feature Analysis -->
    @include('pages.evaluation.components.feature-analysis')
    <!-- Confusion Matrix and Classification Report -->
    <div class="row g-3 mb-4">
        <div class="col-xl-5">
            @include('pages.evaluation.components.confusion-matrix')
        </div>
        <div class="col-xl-7">
            @include('pages.evaluation.components.classification-report')
        </div>
    </div>
@endsection
