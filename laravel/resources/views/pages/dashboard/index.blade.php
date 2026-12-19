@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    <div class="mb-4">
        <h3 class="fw-bold mb-1">
            Dashboard Penelitian
        </h3>
        <p class="text-secondary mb-0">
            Analisis sentimen masyarakat terhadap
            kebijakan Tabungan Perumahan Rakyat.
        </p>
    </div>
    @php
        $statistics = [
            [
                'label' => 'Total Dataset',
                'value' => $dataset['total'],
                'icon' => 'bi-database',
                'color' => 'primary',
            ],
            [
                'label' => 'Sentimen Positif',
                'value' => $dataset['positive'],
                'icon' => 'bi-emoji-smile',
                'color' => 'success',
            ],
            [
                'label' => 'Sentimen Negatif',
                'value' => $dataset['negative'],
                'icon' => 'bi-emoji-frown',
                'color' => 'danger',
            ],
            [
                'label' => 'Model Tersedia',
                'value' => $apiStatus['available_models'] ?? null,
                'icon' => 'bi-cpu',
                'color' => 'info',
            ],
        ];
    @endphp
    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        @foreach ($statistics as $stat)
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="dashboard-card">
                    <div class="d-flex align-items-center gap-3">
                        <div
                            class="stat-icon
                        bg-{{ $stat['color'] }}-subtle
                        text-{{ $stat['color'] }}">
                            <i class="bi {{ $stat['icon'] }}"></i>
                        </div>
                        <span class="stat-label">
                            {{ $stat['label'] }}
                        </span>
                    </div>
                    <div class="stat-value">
                        {{ $stat['value'] === null ? '—' : number_format($stat['value'], 0, ',', '.') }}
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <!-- Chart and System Status -->
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="dashboard-card">
                <h5 class="fw-semibold">
                    Distribusi Sentimen
                </h5>
                <p class="text-secondary small">
                    Distribusi kelas pada dataset penelitian
                </p>
                <div class="chart-container">
                    <canvas id="sentimentChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="dashboard-card">
                <h5 class="fw-semibold">
                    Status Sistem
                </h5>
                <p class="text-secondary small">
                    Pemeriksaan komponen aplikasi
                </p>
                <div class="status-row">
                    <span>
                        <i class="bi bi-globe me-2"></i>
                        Laravel Application
                    </span>
                    <span class="badge text-bg-success">
                        Aktif
                    </span>
                </div>
                <div class="status-row">
                    <span>
                        <i class="bi bi-server me-2"></i>
                        FastAPI Service
                    </span>
                    @if ($apiStatus['status'] !== 'offline')
                        <span class="badge text-bg-success">
                            Aktif
                        </span>
                    @else
                        <span class="badge text-bg-danger">
                            Offline
                        </span>
                    @endif
                </div>
                <div class="status-row">
                    <span>
                        <i class="bi bi-database me-2"></i>
                        MySQL Database
                    </span>
                    <span class="badge
                    {{ $databaseStatus ? 'text-bg-success' : 'text-bg-danger' }}">
                        {{ $databaseStatus ? 'Aktif' : 'Offline' }}
                    </span>
                </div>
                <div class="status-row">
                    <span>
                        <i class="bi bi-cpu me-2"></i>
                        File Model Machine Learning
                    </span>
                    <span
                        class="badge
                    {{ $apiStatus['status'] === 'healthy' ? 'text-bg-success' : 'text-bg-warning' }}">
                        {{ $apiStatus['available_models'] ?? '—' }}
                        /
                        {{ $apiStatus['expected_models'] ?? 16 }}
                    </span>
                </div>
            </div>
        </div>
    </div>
    <!-- Research Methods -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="dashboard-card">
                <span class="badge text-bg-success mb-3">
                    Metode Utama
                </span>
                <h5 class="fw-bold">
                    Complement Naive Bayes
                </h5>
                <p class="text-secondary mb-0">
                    Metode klasifikasi probabilistik yang
                    memanfaatkan statistik dari komplemen
                    kelas untuk menentukan hasil klasifikasi.
                </p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="dashboard-card">
                <span class="badge text-bg-primary mb-3">
                    Metode Pembanding
                </span>
                <h5 class="fw-bold">
                    Support Vector Machine
                </h5>
                <p class="text-secondary mb-0">
                    Metode klasifikasi yang menentukan
                    batas keputusan untuk memisahkan
                    kelas sentimen.
                </p>
            </div>
        </div>
    </div>
    <!-- Call to Action -->
    <div class="dashboard-card text-white" style="background: #0f172a;">
        <div class="d-flex flex-wrap
        justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold">
                    Mulai Analisis Sentimen
                </h5>
                <p class="mb-0 text-white-50">
                    Uji teks baru menggunakan model
                    machine learning hasil penelitian.
                </p>
            </div>
            <a href="{{ route('sentiment') }}" class="btn btn-teal px-4 py-2">
                Mulai Analisis
                <i class="bi bi-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
    <!-- Prediction Activity -->
    <div class="dashboard-card mt-4">
        <div class="d-flex flex-wrap
        justify-content-between
        align-items-center gap-3 mb-4">
            <div>
                <h5 class="fw-bold mb-1">
                    Aktivitas Analisis Sentimen
                </h5>
                <p class="small text-secondary mb-0">
                    Statistik hasil prediksi pengguna.
                </p>
            </div>
            <a href="{{ route('history') }}" class="btn btn-outline-secondary btn-sm">
                Lihat Riwayat
                <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-3">
            @foreach ([
            'total' => ['Total Prediksi', 'primary'],
            'positive' => ['Prediksi Positif', 'success'],
            'negative' => ['Prediksi Negatif', 'danger'],
        ] as $key => [$label, $color])
                <div class="col-md-4">
                    <div class="border rounded p-3">
                        <div class="stat-label">
                            {{ $label }}
                        </div>
                        <div class="stat-value text-{{ $color }}">
                            {{ $historyStatistics[$key] !== null ? number_format($historyStatistics[$key], 0, ',', '.') : '—' }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        const sentimentData = @json($dataset);
        const canvas = document.getElementById('sentimentChart');
        new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: ['Positif', 'Negatif'],
                datasets: [{
                    data: [
                        sentimentData.positive ?? 0,
                        sentimentData.negative ?? 0
                    ],
                    backgroundColor: [
                        '#16a34a',
                        '#dc2626'
                    ],
                    borderWidth: 0,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const percentage = sentimentData.total > 0 ?
                                    (
                                        context.raw /
                                        sentimentData.total * 100
                                    ).toFixed(2) :
                                    '0.00';
                                return context.label + ': ' +
                                    context.raw + ' (' +
                                    percentage + '%)';
                            }
                        }
                    }
                }
            }
        });
    </script>
@endpush
