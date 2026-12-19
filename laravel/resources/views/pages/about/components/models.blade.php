<div class="dashboard-card mb-4">
    <h5 class="fw-bold mb-4">
        Metode dan Skenario Penelitian
    </h5>
    <div class="row g-3 mb-4">
        @foreach ([
        [
            'Complement Naive Bayes',
            'Metode Utama',
            'Menggunakan statistik fitur dari komplemen
                kelas untuk melakukan klasifikasi teks.',
            'success',
        ],
        [
            'Support Vector Machine',
            'Metode Pembanding',
            'Menggunakan hyperplane linear untuk
                memisahkan kelas sentimen.',
            'primary',
        ],
        [
            'TF-IDF',
            'Pembobotan Fitur',
            'Memberikan bobot pada term berdasarkan
                frekuensi dan kepentingannya dalam korpus.',
            'info',
        ],
        [
            'Information Gain',
            'Seleksi Fitur',
            'Memilih fitur berdasarkan informasi yang
                diberikan terhadap kelas sentimen.',
            'warning',
        ],
    ] as [$name, $role, $description, $color])
            <div class="col-md-6">
                <div class="method-card">
                    <span class="badge
                        text-bg-{{ $color }} mb-3">
                        {{ $role }}
                    </span>
                    <h6 class="fw-bold">
                        {{ $name }}
                    </h6>
                    <p class="text-secondary small mb-0">
                        {{ $description }}
                    </p>
                </div>
            </div>
        @endforeach
    </div>
    <h6 class="fw-bold mb-3">
        Matriks Skenario Pengujian
    </h6>
    <div class="table-responsive">
        <table class="table table-bordered
            text-center align-middle scenario-table">
            <thead class="table-light">
                <tr>
                    <th>Konfigurasi Model</th>
                    @foreach (['6:4', '7:3', '8:2', '9:1'] as $ratio)
                        <th>{{ $ratio }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach (['CNB + IG', 'CNB tanpa IG', 'SVM + IG', 'SVM tanpa IG'] as $model)
                    <tr>
                        <th class="text-start">
                            {{ $model }}
                        </th>
                        @for ($i = 0; $i < 4; $i++)
                            <td>
                                <i class="bi bi-check-circle-fill
                                    text-success"></i>
                            </td>
                        @endfor
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="alert alert-light border mb-0">
        <strong>16 konfigurasi model</strong>
        diperoleh dari kombinasi dua algoritma,
        dua kondisi seleksi fitur, dan empat rasio
        pembagian dataset.
    </div>
</div>
