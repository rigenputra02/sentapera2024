@extends('layouts.app')

@section('title', 'Dataset')

@section('content')

    <div class="mb-4">
        <h3 class="fw-bold mb-1">
            Dataset Penelitian
        </h3>
        <p class="text-secondary mb-0">
            Dataset analisis sentimen masyarakat terhadap
            kebijakan Tabungan Perumahan Rakyat.
        </p>
    </div>

    <!-- Statistics -->

    @php
        $cards = [
            [
                'label' => 'Total Dataset',
                'value' => $statistics['total'],
                'icon' => 'bi-database',
                'color' => 'primary',
            ],
            [
                'label' => 'Sentimen Positif',
                'value' => $statistics['positive'],
                'icon' => 'bi-emoji-smile',
                'color' => 'success',
            ],
            [
                'label' => 'Sentimen Negatif',
                'value' => $statistics['negative'],
                'icon' => 'bi-emoji-frown',
                'color' => 'danger',
            ],
        ];
    @endphp

    <div class="row g-3 mb-4">

        @foreach ($cards as $card)
            <div class="col-md-4">
                <div class="dashboard-card">
                    <div class="d-flex align-items-center gap-3">
                        <div
                            class="stat-icon
                        bg-{{ $card['color'] }}-subtle
                        text-{{ $card['color'] }}">

                            <i class="bi {{ $card['icon'] }}"></i>
                        </div>
                        <div>
                            <div class="stat-label">
                                {{ $card['label'] }}
                            </div>
                            <div class="fs-3 fw-bold">

                                {{ number_format($card['value'], 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

    </div>

    <!-- Dataset Table -->

    <div class="dashboard-card">
        <div class="d-flex flex-wrap
        justify-content-between align-items-center
        gap-3 mb-4">
            <div>
                <h5 class="fw-bold mb-1">
                    Daftar Dataset
                </h5>
                <small class="text-secondary">
                    Data hasil labeling penelitian
                </small>
            </div>
            <a href="{{ route('dataset.export', request()->only(['search', 'label'])) }}" class="btn btn-teal">

                <i class="bi bi-download me-2"></i>
                Ekspor CSV
            </a>
        </div>

        <!-- Validation Errors -->

        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <!-- Search and Filter -->

        <form method="GET" action="{{ route('dataset') }}" class="row g-3 mb-4">
            <div class="col-lg-5">
                <label class="form-label small fw-semibold">
                    Pencarian
                </label>
                <div class="input-group">
                    <span class="input-group-text bg-white">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" name="search" class="form-control" placeholder="Cari kata kunci..."
                        maxlength="200" value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <label class="form-label small fw-semibold">
                    Sentimen
                </label>
                <select name="label" class="form-select">
                    <option value="">
                        Semua Sentimen
                    </option>
                    <option value="positif" @selected(request('label') === 'positif')>
                        Positif
                    </option>
                    <option value="negatif" @selected(request('label') === 'negatif')>
                        Negatif
                    </option>
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label class="form-label small fw-semibold">
                    Jumlah Data
                </label>
                <select name="per_page" class="form-select">
                    @foreach ([10, 25, 50, 100] as $size)
                        <option value="{{ $size }}" @selected((int) request('per_page', 10) === $size)>
                            {{ $size }} Data
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-teal flex-grow-1">
                    Filter
                </button>
                <a href="{{ route('dataset') }}" class="btn btn-outline-secondary" title="Reset filter">
                    <i class="bi bi-arrow-clockwise"></i>
                </a>
            </div>
        </form>

        <!-- Table -->
        <div class="table-responsive">
            <table class="table table-hover dataset-table">
                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>Teks Asli</th>
                        <th>Hasil Preprocessing</th>
                        <th>Sentimen</th>
                    </tr>
                </thead>
                <tbody>

                    @forelse ($datasets as $data)
                        <tr>
                            <td>
                                {{ $datasets->firstItem() + $loop->index }}
                            </td>
                            <td class="dataset-text">
                                {{ $data->text }}
                            </td>
                            <td class="dataset-text text-secondary">
                                {{ $data->processed_text ?? 'Tidak tersedia' }}
                            </td>
                            <td>
                                <span
                                    class="badge rounded-pill
                                {{ $data->label === 'positif' ? 'text-bg-success' : 'text-bg-danger' }}">
                                    {{ ucfirst($data->label) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5">
                                <i class="bi bi-inbox
                                fs-1 text-secondary"></i>
                                <p class="text-secondary mt-2">
                                    Dataset tidak ditemukan.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->

        <div class="d-flex flex-wrap
        justify-content-between align-items-center
        gap-3 mt-3">
            <small class="text-secondary">
                Menampilkan

                {{ $datasets->firstItem() ?? 0 }}

                -

                {{ $datasets->lastItem() ?? 0 }}

                dari

                {{ number_format($datasets->total(), 0, ',', '.') }}

                data

            </small>
            <div>
                {{ $datasets->links() }}
            </div>
        </div>
    </div>
@endsection
