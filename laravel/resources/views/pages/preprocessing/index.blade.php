@extends('layouts.app')
@section('title', 'Preprocessing')
@section('content')

    <div class="mb-4">
        <h3 class="fw-bold mb-1">
            Text Preprocessing
        </h3>
        <p class="text-secondary mb-0">
            Visualisasi setiap tahapan pemrosesan teks
            sebelum proses ekstraksi fitur dan klasifikasi.
        </p>
    </div>

    <!-- Input Section -->

    <div class="dashboard-card mb-4">
        <div class="d-flex align-items-center gap-3 mb-3">
            <div class="stat-icon
            bg-primary-subtle text-primary">
                <i class="bi bi-pencil-square"></i>
            </div>
            <div>
                <h5 class="fw-bold mb-1">
                    Input Teks
                </h5>
                <small class="text-secondary">
                    Masukkan teks yang ingin diproses.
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

        <form method="POST" action="{{ route('preprocessing.process') }}" id="preprocessingForm">
            @csrf
            <textarea name="text" id="inputText" class="form-control" rows="6" maxlength="10000"
                placeholder="Masukkan teks di sini..." required>{{ old('text', $text) }}</textarea>
            <div class="d-flex justify-content-between
            mt-2 mb-3">
                <small class="text-secondary">
                    Maksimal 10.000 karakter
                </small>
                <small class="text-secondary" id="characterCounter">
                    0 / 10000
                </small>
            </div>

            <!-- Sample Text -->

            <div class="mb-4">
                <small class="fw-semibold d-block mb-2">
                    Contoh teks pengujian:
                </small>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-success sample-text"
                        data-text="Program TAPERA sangat membantu masyarakat untuk memiliki rumah sendiri.">
                        Contoh Positif
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger sample-text"
                        data-text="Kebijakan TAPERA sangat memberatkan masyarakat karena menambah potongan gaji.">
                        Contoh Negati
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary sample-text"
                        data-text="@user gw gk setuju sm kebijakan TAPERA!!! #Tapera https://example.com">
                        Contoh Teks Tidak Baku
                    </button>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-teal px-4" id="processButton">
                    <i class="bi bi-funnel me-2"></i>
                    Proses Teks
                </button>
                <a href="{{ route('preprocessing') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-clockwise me-2"></i>
                    Reset
                </a>
            </div>
        </form>
    </div>
    @if ($result !== null)

        <!-- Statistics -->

        <div class="row g-3 mb-4">
            @php
                $stats = [
                    [
                        'label' => 'Karakter Awal',
                        'value' => $statistics['original_characters'],
                        'icon' => 'bi-fonts',
                        'color' => 'primary',
                    ],
                    [
                        'label' => 'Token Awal',
                        'value' => $statistics['initial_tokens'],
                        'icon' => 'bi-list-ul',
                        'color' => 'info',
                    ],
                    [
                        'label' => 'Token Akhir',
                        'value' => $statistics['final_tokens'],
                        'icon' => 'bi-check2-circle',
                        'color' => 'success',
                    ],
                    [
                        'label' => 'Pengurangan Token',
                        'value' =>
                            $statistics['reduction_percentage'] !== null
                                ? $statistics['reduction_percentage'] . '%'
                                : null,
                        'icon' => 'bi-funnel',
                        'color' => 'warning',
                    ],
                ];

            @endphp
            @foreach ($stats as $stat)
                <div class="col-sm-6 col-xl-3">
                    <div class="dashboard-card">
                        <div class="d-flex
                    align-items-center gap-3">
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
                                    {{ $stat['value'] ?? '—' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Preprocessing Results -->

        <div class="dashboard-card mb-4">
            <h5 class="fw-bold mb-1">
                Hasil Text Preprocessing
            </h5>
            <p class="text-secondary small mb-4">
                Hasil aktual setiap tahapan pemrosesan
                yang dikembalikan oleh FastAPI.
            </p>
            @php
                $stages = [
                    [
                        'key' => 'original_text',
                        'title' => 'Original Text',
                        'description' => 'Teks asli sebelum preprocessing.',
                        'icon' => 'bi-file-text',
                    ],

                    [
                        'key' => 'cleansing',
                        'title' => 'Cleansing & Case Folding',
                        'description' =>
                            'Membersihkan elemen yang tidak diperlukan ' . 'dan mengubah huruf menjadi huruf kecil.',
                        'icon' => 'bi-brush',
                    ],

                    [
                        'key' => 'normalization',
                        'title' => 'Normalization',
                        'description' => 'Menormalisasi kata tidak baku ' . 'menggunakan kamus penelitian.',
                        'icon' => 'bi-translate',
                    ],

                    [
                        'key' => 'tokenization',
                        'title' => 'Tokenization',
                        'description' => 'Memecah teks menjadi sejumlah token.',
                        'icon' => 'bi-grid-3x3-gap',
                    ],

                    [
                        'key' => 'stopword_removal',
                        'title' => 'Stopword Removal',
                        'description' => 'Menghapus stopword dengan ' . 'mempertimbangkan penanganan negasi.',
                        'icon' => 'bi-funnel',
                    ],

                    [
                        'key' => 'stemming',
                        'title' => 'Stemming',
                        'description' => 'Mengubah kata menjadi bentuk dasar.',
                        'icon' => 'bi-diagram-3',
                    ],
                ];

            @endphp

            <div class="preprocessing-timeline">
                @foreach ($stages as $stage)
                    <div class="preprocessing-step">
                        <div class="step-number">
                            {{ $loop->iteration }}
                        </div>
                        <div class="step-content">
                            <div class="d-flex
                        align-items-center gap-2 mb-1">
                                <i class="bi {{ $stage['icon'] }}
                            text-secondary"></i>
                                <h6 class="fw-bold mb-0">
                                    {{ $stage['title'] }}
                                </h6>
                            </div>
                            <p class="text-secondary small mb-3">
                                {{ $stage['description'] }}
                            </p>
                            <div class="step-result">
                                @php
                                    $value = $result[$stage['key']] ?? null;
                                @endphp
                                @if (is_array($value))
                                    <div class="d-flex flex-wrap gap-2">
                                        @forelse ($value as $token)
                                            <span class="token-chip">
                                                {{ $token }}
                                            </span>
                                        @empty
                                            <span class="text-secondary">
                                                Tidak ada token tersisa.
                                            </span>
                                        @endforelse
                                    </div>
                                @elseif ($value === null)
                                    <span class="text-secondary">
                                        Tahapan tidak tersedia
                                        pada response API.
                                    </span>
                                @elseif ($value === '')
                                    <span class="text-secondary">
                                        Hasil teks kosong.
                                    </span>
                                @else
                                    {{ $value }}
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Final Result -->

        <div class="final-preprocessing-card mb-4">
            <div class="d-flex flex-wrap
        justify-content-between align-items-center
        gap-3 mb-3">
                <div>
                    <small class="text-white-50">
                        OUTPUT PREPROCESSING
                    </small>
                    <h5 class="fw-bold mt-1 mb-0">
                        Final Preprocessed Text
                    </h5>
                </div>
                <button type="button" class="btn btn-outline-light btn-sm" id="copyResultButton">
                    <i class="bi bi-copy me-2"></i>
                    Salin Hasil
                </button>
            </div>
            <div class="final-text" id="finalText">{{ $result['processed_text'] }}</div>
            @if (trim($result['processed_text']) === '')
                <div class="alert alert-warning mt-3 mb-0">
                    Tidak ada kata yang tersisa setelah preprocessing.
                    Gunakan teks lain sebelum melakukan klasifikasi.
                </div>
            @else
                <div class="mt-3">
                    <small class="text-white-50">
                        Teks ini siap ditransformasi
                        menggunakan TF-IDF.
                    </small>
                </div>
            @endif
        </div>
        <!-- Next Stage -->

        <div class="dashboard-card">
            <h6 class="fw-bold">
                Tahapan Selanjutnya
            </h6>
            <p class="text-secondary small">
                Setelah preprocessing, teks akan ditransformasi
                menggunakan TF-IDF, dilanjutkan dengan Information
                Gain jika model yang dipilih menggunakan seleksi
                fitur, kemudian diklasifikasikan menggunakan
                Complement Naive Bayes atau SVM.
            </p>
            <div class="d-flex flex-wrap
        align-items-center gap-2">
                <span class="badge text-bg-success">
                    Preprocessing
                </span>
                <i class="bi bi-arrow-right text-secondary"></i>
                <span class="badge text-bg-secondary">
                    TF-IDF
                </span>
                <i class="bi bi-arrow-right text-secondary"></i>
                <span class="badge text-bg-secondary">
                    Information Gain (Opsional)
                </span>
                <i class="bi bi-arrow-right text-secondary"></i>
                <span class="badge text-bg-secondary">
                    Classification
                </span>
            </div>

            @if (trim($result['processed_text']) !== '')
                {{-- <form method="POST" action="{{ route('sentiment.from-preprocessing') }}" class="mt-4">

                    @csrf
                    <input type="hidden" name="text" value="{{ $text }}">
                    <button type="submit" class="btn btn-teal">
                        Lanjut Analisis Sentimen
                        <i class="bi bi-arrow-right ms-2"></i>
                    </button>

                </form> --}}
                <form method="POST" action="{{ route('features.from-preprocessing') }}">
                    @csrf
                    <input type="hidden" name="text" value="{{ $text }}">
                    <button type="submit" class="btn btn-teal">
                        <i class="bi bi-layers me-2"></i>
                        Lanjutkan ke Ekstraksi Fitur
                        <i class="bi bi-arrow-right ms-2"></i>
                    </button>
                </form>
            @endif
        </div>
    @endif
@endsection
@push('scripts')
    <script src="{{ asset('assets/js/preprocessing.js') }}"></script>
@endpush
