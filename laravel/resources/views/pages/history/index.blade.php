@extends('layouts.app')
@section('title', 'Riwayat Prediksi')
@section('content')
    <div class="mb-4">
        <h3 class="fw-bold">Riwayat Prediksi</h3>
        <p class="text-secondary">
            Dokumentasi hasil analisis sentimen
            yang telah dilakukan.
        </p>
    </div>
    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            {{ $errors->first() }}
        </div>
    @endif
    <!-- Statistics -->
    <div class="row g-3 mb-4">
        @foreach ([['Total Prediksi', 'total', 'bi-clock-history', 'primary'], ['Sentimen Positif', 'positive', 'bi-emoji-smile', 'success'], ['Sentimen Negatif', 'negative', 'bi-emoji-frown', 'danger'], ['Model Digunakan', 'models', 'bi-cpu', 'info']] as [$label, $key, $icon, $color])
            <div class="col-sm-6 col-xl-3">
                <div class="dashboard-card">
                    <div
                        class="stat-icon
                    bg-{{ $color }}-subtle
                    text-{{ $color }} mb-3">
                        <i class="bi {{ $icon }}"></i>
                    </div>
                    <div class="stat-label">
                        {{ $label }}
                    </div>
                    <div class="stat-value">
                        {{ number_format($statistics[$key], 0, ',', '.') }}
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <!-- History Table -->
    <div class="dashboard-card">
        <div class="d-flex flex-wrap
        justify-content-between
        align-items-center gap-3 mb-4">
            <div>
                <h5 class="fw-bold mb-1">
                    Daftar Riwayat
                </h5>
                <small class="text-secondary">
                    Hasil prediksi yang tersimpan di database.
                </small>
            </div>
            <a href="{{ route('history.export', request()->except(['page', 'per_page'])) }}"
                class="btn btn-teal">
                <i class="bi bi-download me-2"></i>
                Export CSV
            </a>
        </div>
        <!-- Filters -->
        <form method="GET" action="{{ route('history') }}" class="row g-2 mb-4">
            <div class="col-lg-4">
                <input type="search" name="search" class="form-control" placeholder="Cari teks..."
                    value="{{ $filters['search'] ?? '' }}">
            </div>
            @foreach ([
            'prediction' => [
                '' => 'Semua sentimen',
                'positif' => 'Positif',
                'negatif' => 'Negatif',
            ],
            'algorithm' => [
                '' => 'Semua algoritma',
                'CNB' => 'CNB',
                'SVM' => 'SVM',
            ],
            'feature_selection' => [
                '' => 'Semua seleksi fitur',
                'ig' => 'Dengan IG',
                'no_ig' => 'Tanpa IG',
            ],
            'ratio' => [
                '' => 'Semua rasio',
                '6:4' => '6:4',
                '7:3' => '7:3',
                '8:2' => '8:2',
                '9:1' => '9:1',
            ],
            'source' => [
                '' => 'Semua sumber',
                'single' => 'Analisis tunggal',
                'comparison' => 'Perbandingan',
            ],
            'per_page' => [
                '10' => '10 data',
                '25' => '25 data',
                '50' => '50 data',
                '100' => '100 data',
            ],
        ] as $field => $options)
                <div class="col-sm-6 col-lg-2">
                    <select name="{{ $field }}" class="form-select">
                        @foreach ($options as $value => $label)
                            <option value="{{ $value }}" @selected((string) ($filters[$field] ?? '') === (string) $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endforeach
            <div class="col-auto">
                <button class="btn btn-teal">
                    <i class="bi bi-funnel me-1"></i>
                    Filter
                </button>
                <a href="{{ route('history') }}" class="btn btn-outline-secondary">
                    Reset
                </a>
            </div>
        </form>
        <!-- Table -->
        <div class="table-responsive">
            <table class="table history-table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>Teks</th>
                        <th>Model</th>
                        <th>Rasio</th>
                        <th>Sentimen</th>
                        <th>Waktu</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($histories as $history)
                        <tr>
                            <td>
                                {{ $histories->firstItem() + $loop->index }}
                            </td>
                            <td class="history-text">
                                {{ \Illuminate\Support\Str::limit($history->original_text, 120) }}
                                <div class="small text-secondary mt-1">
                                    {{ $history->source === 'single' ? 'Analisis tunggal' : 'Perbandingan model' }}
                                </div>
                            </td>
                            <td>
                                <span class="fw-semibold">
                                    {{ $history->algorithm }}
                                </span>
                                <div class="small text-secondary">
                                    {{ $history->feature_selection === 'ig' ? 'Dengan IG' : 'Tanpa IG' }}
                                </div>
                            </td>
                            <td>{{ $history->ratio }}</td>
                            <td>
                                <span
                                    class="badge
                                {{ $history->prediction === 'positif' ? 'text-bg-success' : 'text-bg-danger' }}">
                                    {{ ucfirst($history->prediction) }}
                                </span>
                            </td>
                            <td class="text-nowrap">
                                {{ $history->created_at->timezone('Asia/Jakarta')->format('d/m/Y') }}
                                <div class="small text-secondary">
                                    {{ $history->created_at->timezone('Asia/Jakarta')->format('H:i:s') }}
                                    WIB
                                </div>
                            </td>
                            <td>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('history.show', $history) }}"
                                        class="btn btn-sm
                                    btn-outline-primary"
                                        title="Lihat detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <form method="POST"
                                        action="{{ route('history.destroy', $history) }}"
                                        onsubmit="return confirm(
                                        'Hapus riwayat prediksi ini?'
                                    )">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="btn btn-sm
                                        btn-outline-danger"
                                            title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="bi bi-clock-history
                                fs-1 text-secondary"></i>
                                <h6 class="mt-3">
                                    Belum ada riwayat yang sesuai
                                </h6>
                                <p class="small text-secondary">
                                    Lakukan analisis sentimen
                                    atau ubah filter pencarian.
                                </p>
                                <a href="{{ route('sentiment') }}" class="btn btn-teal">
                                    Analisis Sentimen
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-wrap
        justify-content-between
        align-items-center gap-3 mt-3">
            <small class="text-secondary">
                Menampilkan
                {{ $histories->firstItem() ?? 0 }}
                -
                {{ $histories->lastItem() ?? 0 }}
                dari {{ $histories->total() }} hasil prediksi.
            </small>
            {{ $histories->links() }}
        </div>
    </div>
@endsection
