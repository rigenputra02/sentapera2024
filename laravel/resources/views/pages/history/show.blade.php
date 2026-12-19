@extends('layouts.app')
@section('title', 'Detail Riwayat')
@section('content')
    <div class="mb-4">
        <a href="{{ route('history') }}" class="btn btn-outline-secondary btn-sm mb-3">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali
        </a>
        <h3 class="fw-bold">
            Detail Riwayat Prediksi
        </h3>
        <p class="text-secondary">
            ID Prediksi #{{ $history->id }} —
            {{ $history->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB
        </p>
    </div>
    @php
        $positive = $history->prediction === 'positif';
        $color = $positive ? 'success' : 'danger';
    @endphp
    <div class="row g-3 mb-4">
        <!-- Prediction Result -->
        <div class="col-lg-4">
            <div class="dashboard-card text-center">
                <div
                    class="sentiment-result-icon
                bg-{{ $color }}-subtle
                text-{{ $color }} mx-auto mb-3">
                    <i
                        class="bi {{ $positive ? 'bi-emoji-smile' : 'bi-emoji-frown' }}"></i>
                </div>
                <p class="text-secondary">
                    Hasil Klasifikasi
                </p>
                <h2 class="fw-bold text-{{ $color }}">
                    {{ strtoupper($history->prediction) }}
                </h2>
                <p class="small text-secondary">
                    {{ $history->model_name }}
                </p>
            </div>
        </div>
        <!-- Model Configuration -->
        <div class="col-lg-8">
            <div class="dashboard-card">
                <h5 class="fw-bold mb-3">
                    Konfigurasi Model
                </h5>
                <div class="table-responsive">
                    <table class="table
                    model-information-table">
                        @foreach ([
            'Algoritma' => $history->model_name,
            'Ekstraksi Fitur' => 'TF-IDF',
            'Seleksi Fitur' => $history->feature_selection === 'ig' ? 'Information Gain' : 'Tanpa Information Gain',
            'Rasio' => $history->ratio,
            'File Model' => $history->model_file,
            'Sumber' => $history->source === 'single' ? 'Analisis tunggal' : 'Perbandingan model',
        ] as $label => $value)
                            <tr>
                                <th>{{ $label }}</th>
                                <td>{{ $value }}</td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            </div>
        </div>
    </div>
    <!-- Text -->
    <div class="dashboard-card mb-4">
        <h5 class="fw-bold mb-3">
            Teks Analisis
        </h5>
        <h6>Teks Asli</h6>
        <div class="history-text-box mb-4">
            {{ $history->original_text }}
        </div>
        <h6>Hasil Preprocessing</h6>
        <div class="history-text-box text-teal">
            {{ $history->processed_text ?? 'Tidak tersedia' }}
        </div>
    </div>
    <!-- Model Output -->
    <div class="dashboard-card mb-4">
        @if ($history->algorithm === 'CNB')
            <h5 class="fw-bold mb-4">
                Probabilitas Model
            </h5>
            @forelse ($history->probabilities ?? []
                as $label => $value)
                @php
                    $percent = (float) $value * 100;
                    $isPositive = in_array(strtolower($label), ['positive', 'positif']);
                @endphp
                <div class="mb-3">
                    <div class="d-flex
                    justify-content-between mb-2">
                        <span>
                            {{ $isPositive ? 'Positif' : 'Negatif' }}
                        </span>
                        <strong>
                            {{ number_format($percent, 2, ',', '.') }}%
                        </strong>
                    </div>
                    <div class="progress" style="height: 18px">
                        <div class="progress-bar
                        {{ $isPositive ? 'bg-success' : 'bg-danger' }}"
                            style="width: {{ $percent }}%">
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-secondary">
                    Probabilitas tidak tersedia.
                </p>
            @endforelse
            <small class="text-secondary">
                Probabilitas merupakan keluaran model
                dan bukan nilai akurasi pengujian.
            </small>
        @else
            <h5 class="fw-bold mb-3">
                Decision Score
            </h5>
            @forelse ($history->decision_score ?? [] as $score)
                <div class="decision-score mb-3">
                    {{ number_format((float) $score, 6, '.', '') }}
                </div>
            @empty
                <p class="text-secondary">
                    Decision score tidak tersedia.
                </p>
            @endforelse
            @if (!empty($history->classes))
                <p class="small text-secondary">
                    Urutan kelas:
                    {{ implode(', ', $history->classes) }}
                </p>
            @endif
            <small class="text-secondary">
                Decision score menunjukkan posisi
                terhadap batas keputusan SVM,
                bukan probabilitas sentimen.
            </small>
        @endif
    </div>
    <!-- Related Predictions -->
    @if ($relatedHistories->isNotEmpty())
        <div class="dashboard-card mb-4">
            <h5 class="fw-bold mb-3">
                Hasil Perbandingan Terkait
            </h5>
            <p class="small text-secondary">
                Prediksi yang berasal dari satu
                proses perbandingan model.
            </p>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Model</th>
                            <th>Rasio</th>
                            <th>Sentimen</th>
                            <th>Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($relatedHistories as $item)
                            <tr>
                                <td>
                                    {{ $item->model_name }}
                                </td>
                                <td>
                                    {{ $item->ratio }}
                                </td>
                                <td>
                                    <span
                                        class="badge
                                    {{ $item->prediction === 'positif' ? 'text-bg-success' : 'text-bg-danger' }}">
                                        {{ ucfirst($item->prediction) }}
                                    </span>
                                </td>
                                <td>
                                    @if ($item->id === $history->id)
                                        <small class="text-secondary">
                                            Halaman ini
                                        </small>
                                    @else
                                        <a href="{{ route('history.show', $item) }}"
                                            class="btn btn-sm
                                        btn-outline-primary">
                                            Detail
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
    <div class="alert alert-light border small">
        <i class="bi bi-info-circle me-2"></i>
        Hasil ini merupakan prediksi terhadap teks pengguna,
        bukan label aktual atau hasil evaluasi data testing.
    </div>
@endsection
