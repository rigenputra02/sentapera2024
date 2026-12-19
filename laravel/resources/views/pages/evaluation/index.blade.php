@extends('layouts.app')
@section('title', 'Evaluasi Model')
@section('content')
    <div class="mb-4">
        <h3 class="fw-bold mb-1">
            Evaluasi Model
        </h3>
        <p class="text-secondary mb-0">
            Hasil pengujian Complement Naive Bayes dan
            Support Vector Machine dengan dan tanpa
            seleksi fitur Information Gain.
        </p>
    </div>
    @if ($error)
        <div class="alert alert-danger">
            {{ $error }}
        </div>
    @endif
    <!-- Filter -->
    <div class="dashboard-card mb-4">
        <h5 class="fw-bold mb-3">
            Filter Evaluasi
        </h5>
        <form method="GET" action="{{ route('evaluation') }}">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">
                        Algoritma
                    </label>
                    <select name="algorithm" class="form-select">
                        <option value="">Semua</option>
                        @foreach (['CNB', 'SVM'] as $algorithm)
                            <option value="{{ $algorithm }}" @selected(($filters['algorithm'] ?? '') === $algorithm)>
                                {{ $algorithm }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">
                        Seleksi Fitur
                    </label>
                    <select name="feature_selection" class="form-select">
                        <option value="">Semua</option>
                        <option value="ig" @selected(($filters['feature_selection'] ?? '') === 'ig')>
                            Information Gain
                        </option>
                        <option value="no_ig" @selected(($filters['feature_selection'] ?? '') === 'no_ig')>
                            Tanpa Information Gain
                        </option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">
                        Rasio Data
                    </label>
                    <select name="ratio" class="form-select">
                        <option value="">Semua</option>
                        @foreach (['6:4', '7:3', '8:2', '9:1'] as $ratio)
                            <option value="{{ $ratio }}" @selected(($filters['ratio'] ?? '') === $ratio)>
                                {{ $ratio }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <div class="d-flex gap-2">
                        <button class="btn btn-teal flex-grow-1">
                            <i class="bi bi-funnel me-1"></i>
                            Terapkan
                        </button>
                        <a href="{{ route('evaluation') }}" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
    @if ($statistics !== null)
        <!-- Summary Cards -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="dashboard-card h-100">
                    <div class="stat-icon bg-primary-subtle
                text-primary mb-3">
                        <i class="bi bi-cpu"></i>
                    </div>
                    <div class="stat-label">
                        Total Skenario
                    </div>
                    <div class="stat-value">
                        {{ $statistics['total'] }}
                    </div>
                    <small class="text-secondary">
                        Konfigurasi model
                    </small>
                </div>
            </div>
            @foreach ([
            [
                'key' => 'best_accuracy',
                'metric' => 'accuracy',
                'label' => 'Best Accuracy',
                'icon' => 'bi-bullseye',
            ],
            [
                'key' => 'best_macro_f1',
                'metric' => 'macro_f1',
                'label' => 'Best Macro F1',
                'icon' => 'bi-graph-up',
            ],
            [
                'key' => 'best_cv',
                'metric' => 'cv_macro_f1',
                'label' => 'Best CV Macro F1',
                'icon' => 'bi-diagram-3',
            ],
        ] as $card)
                @php
                    $best = $statistics[$card['key']];
                @endphp
                <div class="col-sm-6 col-xl-3">
                    <div class="dashboard-card h-100">
                        <div class="stat-icon bg-success-subtle
                    text-success mb-3">
                            <i class="bi {{ $card['icon'] }}"></i>
                        </div>
                        <div class="stat-label">
                            {{ $card['label'] }}
                        </div>
                        <div class="stat-value">
                            {{ $best ? number_format($best[$card['metric']] * 100, 2, ',', '.') . '%' : '—' }}
                        </div>
                        @if ($best)
                            <small class="text-secondary">
                                {{ $best['model'] }}
                                · {{ $best['ratio'] }}
                            </small>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
    @if (count($results) > 0)
        <!-- Performance Chart -->
        <div class="dashboard-card mb-4">
            <div class="d-flex flex-wrap
        justify-content-between
        align-items-center gap-3 mb-4">
                <h5 class="fw-bold mb-0">
                    Perbandingan Performa Model
                </h5>
                <select id="metricSelector" class="form-select w-auto">
                    <option value="accuracy">
                        Test Accuracy
                    </option>
                    <option value="macro_f1">
                        Test Macro F1
                    </option>
                    <option value="weighted_f1">
                        Test Weighted F1
                    </option>
                    <option value="cv_macro_f1">
                        CV Macro F1
                    </option>
                </select>
            </div>
            <div class="evaluation-chart">
                <canvas id="performanceChart"></canvas>
            </div>
        </div>
        <!-- Cross-Validation Comparison -->
        <div class="dashboard-card mb-4">
            <div class="d-flex flex-wrap
        justify-content-between align-items-center
        gap-3 mb-3">
                <div>
                    <h5 class="fw-bold mb-1">
                        Perbandingan Cross-Validation
                    </h5>
                    <p class="small text-secondary mb-0">
                        Macro F1 setiap fold berdasarkan
                        konfigurasi model.
                    </p>
                </div>
                <select id="foldRatioSelector" class="form-select w-auto">
                    @foreach (['6:4', '7:3', '8:2', '9:1'] as $ratio)
                        <option value="{{ $ratio }}" @selected(($filters['ratio'] ?? '9:1') === $ratio)>
                            Rasio {{ $ratio }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="evaluation-chart">
                <canvas id="foldComparisonChart"></canvas>
            </div>
            <p id="foldEmptyMessage" class="text-secondary text-center d-none">
                Tidak ada data fold untuk filter ini.
            </p>
            <small class="text-secondary">
                Nilai individual fold ditampilkan berdasarkan
                grafik penelitian dengan presisi dua desimal.
            </small>
        </div>
        <!-- Process Time Chart -->
        <div class="dashboard-card mb-4">
            <h5 class="fw-bold mb-1">
                Perbandingan Waktu Proses
            </h5>
            <p class="small text-secondary mb-4">
                Menggunakan skala logaritmik karena
                perbedaan waktu proses yang besar.
            </p>
            <div class="evaluation-chart">
                <canvas id="timeChart"></canvas>
            </div>
        </div>
        <!-- Evaluation Table -->
        <div class="dashboard-card mb-4">
            <h5 class="fw-bold mb-4">
                Ringkasan Hasil Evaluasi
            </h5>
            <div class="table-responsive">
                <table class="table table-hover
            align-middle evaluation-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Model</th>
                            <th>Rasio</th>
                            <th>CV Macro F1</th>
                            <th>Accuracy</th>
                            <th>Macro F1</th>
                            <th>Weighted F1</th>
                            <th>Waktu (s)</th>
                            <th>Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($results as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="fw-semibold">
                                    {{ $item['model'] }}
                                </td>
                                <td>{{ $item['ratio'] }}</td>
                                @foreach (['cv_macro_f1', 'accuracy', 'macro_f1', 'weighted_f1'] as $metric)
                                    <td>
                                        {{ number_format($item[$metric] * 100, 2, ',', '.') }}%
                                    </td>
                                @endforeach
                                <td>
                                    {{ number_format($item['process_time'], 2, ',', '.') }}
                                </td>
                                <td>
                                    <a href="{{ route('evaluation.show', [
                                        'model' => $item['model_type'],
                                        'ratio' => $item['ratio_slug'],
                                    ]) }}"
                                        class="btn btn-sm
                                btn-outline-secondary">
                                        <i class="bi bi-eye"></i>
                                        Lihat
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <!-- Information Gain Analysis -->
        <div class="dashboard-card mb-4">
            <h5 class="fw-bold mb-1">
                Analisis Information Gain
            </h5>
            <p class="text-secondary small mb-4">
                Selisih performa model dengan IG
                dikurangi performa model tanpa IG.
                Perbandingan tetap menampilkan kedua
                konfigurasi seleksi fitur.
            </p>
            <div class="evaluation-chart mb-4">
                <canvas id="igChart"></canvas>
            </div>
            <div class="table-responsive">
                <table class="table table-hover
            align-middle evaluation-table">
                    <thead>
                        <tr>
                            <th>Algoritma</th>
                            <th>Rasio</th>
                            <th>Accuracy IG</th>
                            <th>Accuracy tanpa IG</th>
                            <th>Δ Accuracy (pp)</th>
                            <th>Δ Macro F1 (pp)</th>
                            <th>Rasio Waktu IG / tanpa IG</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($igAnalysis as $item)
                            <tr>
                                <td class="fw-semibold">
                                    {{ $item['algorithm'] }}
                                </td>
                                <td>{{ $item['ratio'] }}</td>
                                <td>
                                    {{ number_format($item['accuracy_ig'] * 100, 2, ',', '.') }}%
                                </td>
                                <td>
                                    {{ number_format($item['accuracy_no_ig'] * 100, 2, ',', '.') }}%
                                </td>
                                @foreach (['delta_accuracy', 'delta_macro_f1'] as $key)
                                    <td
                                        class="fw-semibold
                                {{ $item[$key] > 0 ? 'text-success' : ($item[$key] < 0 ? 'text-danger' : 'text-secondary') }}">
                                        {{ $item[$key] > 0 ? '+' : '' }}
                                        {{ number_format($item[$key], 2, ',', '.') }}
                                    </td>
                                @endforeach
                                <td>
                                    {{ $item['time_ratio'] !== null ? number_format($item['time_ratio'], 2, ',', '.') . '×' : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <small class="text-secondary">
                pp = poin persentase.
                Nilai negatif menunjukkan performa
                model dengan IG lebih rendah.
            </small>
        </div>
    @elseif (!$error)
        <div class="dashboard-card text-center py-5">
            <i class="bi bi-inbox fs-1 text-secondary"></i>
            <h5 class="mt-3">
                Tidak ada data evaluasi
            </h5>
            <p class="text-secondary">
                Silakan ubah konfigurasi filter.
            </p>
        </div>
    @endif
    <div class="alert alert-light border small">
        <i class="bi bi-info-circle me-2"></i>
        Seluruh hasil evaluasi berasal dari
        metrics.json hasil eksperimen penelitian.
        Sistem tidak melakukan pelatihan ulang.
    </div>
@endsection
@push('scripts')
    <script>
        window.evaluationData =
            {{ Illuminate\Support\Js::from($results) }};
        window.igAnalysisData =
            {{ Illuminate\Support\Js::from($igAnalysis) }};
    </script>
    <script src="{{ asset('assets/js/evaluation.js') }}"></script>
@endpush
