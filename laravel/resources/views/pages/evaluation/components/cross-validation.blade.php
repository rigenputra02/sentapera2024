@php
    $scores = $result['cv_fold_scores'] ?? [];
    $hasScores = count($scores) === 5;
@endphp
<div class="dashboard-card mb-4">
    <h5 class="fw-bold mb-1">
        Stratified 5-Fold Cross-Validation
    </h5>
    <p class="small text-secondary mb-4">
        Evaluasi performa model pada setiap fold
        menggunakan metrik Macro F1-score.
    </p>
    <!-- Ilustrasi pembagian fold -->
    <div class="table-responsive">
        <div class="fold-visualization">
            @for ($i = 0; $i < 5; $i++)
                <div class="fold-row">
                    <div class="fold-label">
                        Fold {{ $i + 1 }}
                    </div>
                    @for ($j = 0; $j < 5; $j++)
                        <div
                            class="fold-block
                            {{ $i === $j ? 'fold-validation' : 'fold-training' }}">
                            {{ $i === $j ? 'Validation' : 'Training' }}
                        </div>
                    @endfor
                    @if ($hasScores)
                        <div class="fold-score">
                            {{ number_format($scores[$i] * 100, 0) }}%
                        </div>
                    @endif
                </div>
            @endfor
        </div>
    </div>
    <div class="d-flex gap-3 mt-3 small">
        <span>
            <span class="fold-legend
                fold-training"></span>
            Training
        </span>
        <span>
            <span class="fold-legend
                fold-validation"></span>
            Validation
        </span>
    </div>
    <hr class="my-4">
    @if ($hasScores)
        <!-- Statistik -->
        <div class="row g-3 mb-4">
            @foreach ([
        'Mean CV Macro F1' => $result['cv_macro_f1'],
        'Fold Tertinggi' => max($scores),
        'Fold Terendah' => min($scores),
        'Rentang Skor Fold' => max($scores) - min($scores),
    ] as $label => $value)
                <div class="col-sm-6 col-xl-3">
                    <div class="border rounded p-3">
                        <div class="stat-label">
                            {{ $label }}
                        </div>
                        <div class="stat-value text-teal">
                            {{ number_format($value * 100, $label === 'Mean CV Macro F1' ? 2 : 0, ',', '.') }}{{ $label === 'Rentang Skor Fold' ? ' pp' : '%' }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <!-- Grafik -->
        <div class="evaluation-chart mb-4">
            <canvas id="foldDetailChart"></canvas>
        </div>
        <!-- Tabel -->
        <div class="table-responsive">
            <table class="table evaluation-table">
                <thead>
                    <tr>
                        <th>Fold</th>
                        <th>Macro F1</th>
                        <th>Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($scores as $score)
                        <tr>
                            <td>
                                Fold {{ $loop->iteration }}
                            </td>
                            <td>
                                {{ number_format($score, 2, '.', '') }}
                            </td>
                            <td>
                                {{ number_format($score * 100, 0) }}%
                            </td>
                        </tr>
                    @endforeach
                    <tr class="table-light fw-bold">
                        <td>Mean CV Macro F1</td>
                        <td>
                            {{ number_format($result['cv_macro_f1'], 6, '.', '') }}
                        </td>
                        <td>
                            {{ number_format($result['cv_macro_f1'] * 100, 2, ',', '.') }}%
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="alert alert-light border small mb-0">
            <i class="bi bi-info-circle me-2"></i>
            Nilai setiap fold diperoleh dari grafik
            hasil penelitian dengan presisi dua desimal.
            Mean CV Macro F1 menggunakan nilai asli
            dari ringkasan eksperimen.
        </div>
    @else
        <div class="text-secondary text-center py-4">
            Nilai individual fold belum tersedia.
        </div>
    @endif
</div>
@if ($hasScores)
    @push('scripts')
        <script>
            window.foldDetailData = {
                scores: {{ Illuminate\Support\Js::from($scores) }},
                mean: {{ Illuminate\Support\Js::from($result['cv_macro_f1']) }},
                algorithm: {{ Illuminate\Support\Js::from($result['algorithm']) }}
            };
        </script>
        <script src="{{ asset('assets/js/cross-validation.js') }}"></script>
    @endpush
@endif
