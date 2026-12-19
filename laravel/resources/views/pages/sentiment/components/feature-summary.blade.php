@if (!empty($featureSummary))
    @php
        $summaryIg = $featureSummary['information_gain'] ?? [];
        $summaryStats = $summaryIg['statistics'] ?? [];
        $summaryTfidf = $featureSummary['tfidf'] ?? [];
        $summaryTerms = $featureSummary['top_terms'] ?? [];
        $summaryIgEnabled = $summaryIg['enabled'] ?? false;
    @endphp
    <div class="dashboard-card mb-4">
        <div
            class="d-flex flex-wrap
                    justify-content-between
                    align-items-center gap-2 mb-3">
            <div>
                <h5 class="fw-semibold mb-1">
                    Ringkasan Ekstraksi & Seleksi Fitur
                </h5>
                <small class="text-secondary">
                    {{ $featureSummary['model_file'] ?? '-' }}
                </small>
            </div>
            <span
                class="badge
                {{ $summaryIgEnabled ? 'bg-success' : 'bg-secondary' }}">
                {{ $summaryIgEnabled ? 'Information Gain Aktif' : 'Tanpa Information Gain' }}
            </span>
        </div>
        <div class="row g-3 mb-4">
            @foreach ([['Vocabulary TF-IDF', $summaryStats['total_features'] ?? 0], ['Fitur Akhir', $summaryStats['selected_features'] ?? 0], ['Fitur Aktif Awal', $summaryStats['active_before'] ?? 0], ['Fitur Aktif Akhir', $summaryStats['active_after'] ?? 0]] as [$label, $value])
                <div class="col-xl-3 col-6">
                    <div class="border rounded
                                bg-light p-3 h-100">
                        <small class="text-secondary">
                            {{ $label }}
                        </small>
                        <h4 class="fw-bold mt-2 mb-0">
                            {{ number_format($value, 0, ',', '.') }}
                        </h4>
                    </div>
                </div>
            @endforeach
        </div>
        @php
            $total = $summaryStats['total_features'] ?? 0;
            $selected = $summaryStats['selected_features'] ?? 0;
            $retainedPercentage = $total > 0 ? ($selected / $total) * 100 : 0;
            $reduction = $summaryStats['reduction_percentage'] ?? 0;
        @endphp
        <div class="d-flex justify-content-between mb-2">
            <small class="fw-semibold">
                Reduksi Dimensi Vocabulary
            </small>
            <small class="fw-semibold text-success">
                {{ number_format($reduction, 2, ',', '.') }}%
            </small>
        </div>
        <div class="progress mb-2" style="height: 16px;">
            <div class="progress-bar bg-success" style="width: {{ $retainedPercentage }}%">
            </div>
            <div class="progress-bar bg-secondary" style="width: {{ $reduction }}%">
            </div>
        </div>
        <div class="d-flex flex-wrap gap-3
                    small text-secondary mb-4">
            <span>
                <i class="bi bi-square-fill
                          text-success me-1"></i>
                Dipertahankan
            </span>
            <span>
                <i class="bi bi-square-fill
                          text-secondary me-1"></i>
                Dieliminasi
            </span>
        </div>
        <h6 class="fw-semibold mb-3">
            Term dengan Bobot TF-IDF Tertinggi
        </h6>
        <div class="table-responsive">
            <table class="table table-sm
                          table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Term</th>
                        <th>TF-IDF</th>
                        @if ($summaryIgEnabled)
                            <th>IG Score (nats)</th>
                            <th>Status</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($summaryTerms as $term)
                        <tr>
                            <td>{{ $term['term'] }}</td>
                            <td>
                                {{ number_format($term['tfidf'], 6, '.', '') }}
                            </td>
                            @if ($summaryIgEnabled)
                                <td>
                                    {{ isset($term['ig_score']) ? number_format($term['ig_score'], 6, '.', '') : '-' }}
                                </td>
                                <td>
                                    @if ($term['selected'])
                                        <span class="badge bg-success">
                                            Terpilih
                                        </span>
                                    @else
                                        <span class="badge bg-danger">
                                            Eliminasi
                                        </span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $summaryIgEnabled ? 4 : 2 }}" class="text-center text-secondary">
                                Tidak ada fitur aktif.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <form method="POST" action="{{ route('features.process') }}">
            @csrf
            <input type="hidden" name="text" value="{{ $text }}">
            <input type="hidden" name="algorithm" value="{{ $algorithm }}">
            <input type="hidden" name="feature_selection" value="{{ $featureSelection }}">
            <input type="hidden" name="ratio" value="{{ $ratio }}">
            <input type="hidden" name="top_k" value="30">
            <button type="submit" class="btn btn-outline-success">
                <i class="bi bi-layers me-2"></i>
                Lihat Detail Ekstraksi Fitur
                <i class="bi bi-arrow-right ms-2"></i>
            </button>
        </form>
    </div>
@endif
