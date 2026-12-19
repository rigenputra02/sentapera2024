@if (count($features) > 0)
    <div class="dashboard-card mb-4">
        <h5 class="fw-semibold mb-2">
            <i class="bi bi-calculator me-2"></i>
            Detail Perhitungan TF-IDF
        </h5>
        <p class="text-secondary small">
            Pilih term untuk melihat tahapan pembobotan
            menggunakan nilai aktual dari pipeline model.
        </p>
        <div class="row mb-4">
            <div class="col-lg-6">
                <label for="calculationTerm" class="form-label fw-semibold">
                    Pilih Term
                </label>
                <select id="calculationTerm" class="form-select">
                    @foreach ($features as $index => $feature)
                        <option value="{{ $index }}">
                            {{ $feature['term'] }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row g-3 mb-4">
            @foreach ([['Frekuensi', 'calcFrequency'], ['Sublinear TF', 'calcTF'], ['IDF', 'calcIDF'], ['Raw TF-IDF', 'calcRawWeight'], ['Faktor Normalisasi', 'calcNorm'], ['TF-IDF L2', 'calcFinalWeight']] as [$label, $id])
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="feature-value-card">
                        <small>{{ $label }}</small>
                        <strong id="{{ $id }}">-</strong>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="feature-formula-step">
            <span class="feature-formula-number">1</span>
            <div class="flex-grow-1">
                <h6 class="fw-semibold">
                    Term Frequency
                </h6>
                <p class="text-secondary small">
                    Menggunakan sublinear term frequency.
                </p>
                <div class="feature-formula">
                    TF = 1 + ln(f)
                </div>
                <div class="feature-formula-result" id="formulaTF"></div>
            </div>
        </div>
        <div class="feature-formula-step">
            <span class="feature-formula-number">2</span>
            <div class="flex-grow-1">
                <h6 class="fw-semibold">
                    Inverse Document Frequency
                </h6>
                <p class="text-secondary small">
                    IDF diperoleh dari vectorizer
                    hasil fitting data training.
                </p>
                <div class="feature-formula">
                    IDF = ln((1 + N) / (1 + DF)) + 1
                </div>
                <div class="feature-formula-result" id="formulaIDF"></div>
            </div>
        </div>
        <div class="feature-formula-step">
            <span class="feature-formula-number">3</span>
            <div class="flex-grow-1">
                <h6 class="fw-semibold">
                    Pembobotan TF-IDF
                </h6>
                <div class="feature-formula">
                    w = TF × IDF
                </div>
                <div class="feature-formula-result" id="formulaRawWeight"></div>
            </div>
        </div>
        <div class="feature-formula-step mb-0">
            <span class="feature-formula-number">4</span>
            <div class="flex-grow-1">
                <h6 class="fw-semibold">
                    Normalisasi L2
                </h6>
                <div class="feature-formula">
                    w' = w / √(Σ w²)
                </div>
                <div class="feature-formula-result" id="formulaNormalization"></div>
            </div>
        </div>
        <div class="alert alert-light border mt-4 mb-0 small">
            <i class="bi bi-info-circle me-2"></i>
            Nilai IDF tidak dihitung ulang dari teks pengguna.
            Faktor normalisasi dihitung berdasarkan seluruh
            bobot TF-IDF aktif pada dokumen.
        </div>
    </div>
@endif
