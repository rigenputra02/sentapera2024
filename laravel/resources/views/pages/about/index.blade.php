@extends('layouts.app')
@section('title', 'Tentang Penelitian')
@section('content')
    <!-- Hero Section -->
    <div class="about-hero mb-4">
        <span class="about-eyebrow">
            <i class="bi bi-mortarboard me-2"></i>
            RESEARCH PROJECT
        </span>
        <h1 class="fw-bold mt-3">
            Tentang Sentapera
        </h1>
        <p class="about-research-title">
            {{ $research['title'] }}
        </p>
        <div class="d-flex flex-wrap gap-2 mt-4">
            @foreach (['Natural Language Processing', 'Sentiment Analysis', 'Machine Learning'] as $tag)
                <span class="about-tag">
                    {{ $tag }}
                </span>
            @endforeach
        </div>
    </div>
    <!-- Research Statistics -->
    <div class="row g-3 mb-4">
        @foreach ([['dataset', 'Dataset Penelitian', 'bi-database'], ['models', 'Skenario Model', 'bi-cpu'], ['ratios', 'Rasio Pengujian', 'bi-pie-chart'], ['folds', 'Cross-Validation', 'bi-diagram-3'], ['classes', 'Kelas Sentimen', 'bi-chat-square-text']] as [$key, $label, $icon])
            <div class="col-6 col-lg">
                <div class="dashboard-card">
                    <div class="stat-icon
                    bg-success-subtle text-success mb-3">
                        <i class="bi {{ $icon }}"></i>
                    </div>
                    <div class="stat-value">
                        {{ number_format($statistics[$key], 0, ',', '.') }}
                    </div>
                    <div class="stat-label">
                        {{ $label }}
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <!-- Research Background -->
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="dashboard-card about-card">
                <h5 class="fw-bold mb-3">
                    <i class="bi bi-journal-text
                    text-teal me-2"></i>
                    Latar Belakang
                </h5>
                <p>
                    Kebijakan Tabungan Perumahan Rakyat
                    (TAPERA) menimbulkan beragam tanggapan
                    masyarakat, baik berupa dukungan maupun
                    penolakan yang disampaikan melalui
                    media sosial X.
                </p>
                <p>
                    Banyaknya opini masyarakat dalam bentuk
                    data teks tidak terstruktur memerlukan
                    pendekatan komputasional untuk membantu
                    mengidentifikasi kecenderungan sentimen.
                </p>
                <p class="mb-0">
                    Sentapera dikembangkan sebagai implementasi
                    analisis sentimen menggunakan Complement
                    Naive Bayes dengan seleksi fitur
                    Information Gain serta Support Vector
                    Machine sebagai metode pembanding.
                </p>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="dashboard-card about-card">
                <h5 class="fw-bold mb-3">
                    <i class="bi bi-bullseye
                    text-teal me-2"></i>
                    Tujuan Penelitian
                </h5>
                <ol class="about-list">
                    <li>
                        Mengimplementasikan Complement
                        Naive Bayes untuk klasifikasi
                        sentimen terhadap kebijakan TAPERA.
                    </li>
                    <li>
                        Menganalisis pengaruh seleksi fitur
                        Information Gain terhadap performa
                        klasifikasi.
                    </li>
                    <li>
                        Membandingkan performa Complement
                        Naive Bayes dan Support Vector Machine.
                    </li>
                    <li>
                        Mengevaluasi performa model berdasarkan
                        beberapa skenario pembagian data.
                    </li>
                </ol>
            </div>
        </div>
    </div>
    <!-- Research Methodology -->
    @include('pages.about.components.methodology')
    <!-- Research Models -->
    @include('pages.about.components.models')
    <!-- System Architecture -->
    @include('pages.about.components.architecture')
    <!-- Researcher Profile -->
    <div class="dashboard-card mb-4">
        <h5 class="fw-bold mb-4">
            Profil Peneliti
        </h5>
        <div class="d-flex flex-wrap gap-4 align-items-center">
            <div class="researcher-avatar">
                <i class="bi bi-person-fill"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-1">
                    {{ $research['researcher'] }}
                </h4>
                @if (!empty($research['nim']))
                    <p class="text-secondary mb-1">
                        NIM: {{ $research['nim'] }}
                    </p>
                @endif
                <p class="mb-1">
                    Program Studi {{ $research['program'] }}
                </p>
                <p class="mb-1">
                    Fakultas {{ $research['faculty'] }}
                </p>
                <p class="text-secondary mb-0">
                    {{ $research['university'] }}
                </p>
            </div>
        </div>
    </div>
    <!-- Technology Stack -->
    <div class="dashboard-card mb-4">
        <h5 class="fw-bold mb-1">
            Teknologi Pengembangan
        </h5>
        <p class="small text-secondary mb-4">
            Teknologi yang digunakan dalam pengembangan Sentapera.
        </p>
        <div class="row g-3">
            @foreach ($technologies as $technology)
                <div class="col-sm-6 col-xl-3">
                    <div class="technology-card">
                        <div
                            class="stat-icon
                        bg-{{ $technology['color'] }}-subtle
                        text-{{ $technology['color'] }}">
                            <i class="bi
                            {{ $technology['icon'] }}"></i>
                        </div>
                        <div>
                            <div class="fw-semibold">
                                {{ $technology['name'] }}
                            </div>
                            <small class="text-secondary">
                                {{ $technology['role'] }}
                            </small>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    <!-- Research Results -->
    <div class="dashboard-card mb-4">
        <h5 class="fw-bold mb-3">
            Hasil Penelitian
        </h5>
        <p class="text-secondary">
            Evaluasi dilakukan menggunakan Accuracy,
            Precision, Recall, F1-score, Confusion Matrix,
            serta Stratified 5-Fold Cross-Validation
            untuk membandingkan seluruh konfigurasi model.
        </p>
        <a href="{{ route('evaluation') }}" class="btn btn-teal">
            <i class="bi bi-bar-chart me-2"></i>
            Lihat Hasil Evaluasi Penelitian
        </a>
    </div>
    <!-- Limitations -->
    <div class="dashboard-card mb-4">
        <h5 class="fw-bold mb-3">
            Batasan Sistem
        </h5>
        <ul class="about-list mb-0">
            <li>
                Model dikembangkan berdasarkan dataset
                penelitian mengenai kebijakan TAPERA.
            </li>
            <li>
                Klasifikasi terbatas pada dua kelas,
                yaitu positif dan negatif.
            </li>
            <li>
                Sistem tidak menyediakan kelas netral.
            </li>
            <li>
                Model menggunakan hasil pelatihan yang
                telah disimpan dalam format Joblib.
            </li>
            <li>
                Sistem tidak melakukan pelatihan ulang
                secara otomatis.
            </li>
            <li>
                Hasil prediksi dapat mengandung kesalahan,
                khususnya pada teks ambigu, sarkasme,
                dan opini dengan konteks yang kompleks.
            </li>
        </ul>
    </div>
    <div class="text-center text-secondary small py-3">
        Sentapera &copy; {{ $research['year'] }}
        <br>
        Dikembangkan untuk keperluan penelitian akademik.
    </div>
@endsection
