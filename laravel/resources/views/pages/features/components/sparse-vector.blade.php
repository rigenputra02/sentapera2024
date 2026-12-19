<div class="dashboard-card mb-4">
    <h5 class="fw-semibold mb-2">
        Representasi Sparse Feature Vector
    </h5>
    <p class="text-secondary small">
        Matriks TF-IDF disimpan dalam bentuk sparse matrix.
        Hanya indeks fitur dengan bobot nonzero yang
        ditampilkan pada tabel berikut.
    </p>
    <div class="row g-3">
        @foreach ([
        [
            'title' => 'Sebelum Seleksi',
            'key' => 'before',
            'shape' => 'before_shape',
        ],
        [
            'title' => 'Sesudah Seleksi',
            'key' => 'after',
            'shape' => 'after_shape',
        ],
    ] as $vector)
            <div class="col-xl-6">
                <div class="feature-vector-panel">
                    <h6 class="fw-semibold">
                        {{ $vector['title'] }}
                    </h6>
                    <div class="feature-vector-shape">
                        {{ implode(' × ', $vectors[$vector['shape']] ?? []) }}
                    </div>
                    <small class="text-secondary">
                        {{ count($vectors[$vector['key']] ?? []) }}
                        elemen nonzero
                    </small>
                    <div class="feature-vector-table mt-3">
                        <table
                            class="table table-sm
                                      table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Indeks</th>
                                    <th>Term</th>
                                    <th>Bobot</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($vectors[$vector['key']] ?? []
                                    as $item)
                                    <tr>
                                        <td>
                                            {{ $item['index'] }}
                                        </td>
                                        <td>
                                            {{ $item['term'] }}
                                        </td>
                                        <td>
                                            {{ number_format($item['weight'], 6, '.', '') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3"
                                            class="text-center
                                                   text-secondary py-3">
                                            Vektor kosong.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="alert alert-light border mt-3 mb-0 small">
        <i class="bi bi-info-circle me-2"></i>
        Indeks dimulai dari 0. Setelah seleksi fitur,
        indeks kolom dapat berubah karena pemetaan ulang
        dimensi vektor. Bobot fitur yang dipertahankan
        tetap sama dan tidak dinormalisasi ulang.
    </div>
</div>
