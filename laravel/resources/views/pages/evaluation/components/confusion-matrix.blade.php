<div class="dashboard-card h-100">
    <h5 class="fw-bold mb-1">
        Confusion Matrix
    </h5>
    <p class="small text-secondary mb-4">
        Distribusi hasil klasifikasi data pengujian.
    </p>
    @if (!empty($result['confusion_matrix']))
        @php
            $cm = $result['confusion_matrix'];
            $tn = $cm[0][0];
            $fp = $cm[0][1];
            $fn = $cm[1][0];
            $tp = $cm[1][1];
            $total = $tn + $fp + $fn + $tp;
            $maximum = max($tn, $fp, $fn, $tp, 1);
            $color = $result['algorithm'] === 'CNB' ? '21, 128, 61' : '29, 78, 216';
            $cells = [
                ['value' => $tn, 'label' => 'True Negative'],
                ['value' => $fp, 'label' => 'False Positive'],
                ['value' => $fn, 'label' => 'False Negative'],
                ['value' => $tp, 'label' => 'True Positive'],
            ];
        @endphp
        <div class="cm-wrapper">
            <div class="cm-axis-title">
                Predicted Label
            </div>
            <div class="cm-grid">
                <div></div>
                <div class="cm-label">Negative</div>
                <div class="cm-label">Positive</div>
                @foreach ($cells as $cell)
                    @if ($loop->index === 0)
                        <div class="cm-label">
                            Negative
                        </div>
                    @elseif ($loop->index === 2)
                        <div class="cm-label">
                            Positive
                        </div>
                    @endif
                    @php
                        $intensity = $cell['value'] / $maximum;
                        $opacity = 0.08 + 0.92 * $intensity;
                    @endphp
                    <div class="cm-cell"
                        style="
                            background: rgba(
                                {{ $color }},
                                {{ $opacity }}
                            );
                            color: {{ $opacity > 0.55 ? '#ffffff' : '#0f172a' }};
                        ">
                        <div class="cm-value">
                            {{ $cell['value'] }}
                        </div>
                        <div class="cm-description">
                            {{ $cell['label'] }}
                        </div>
                        <div class="cm-percentage">
                            {{ number_format($total > 0 ? ($cell['value'] / $total) * 100 : 0, 2, ',', '.') }}%
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="cm-actual-title">
                Actual Label
            </div>
        </div>
        <div class="row g-3 mt-3">
            <div class="col-6">
                <div class="bg-success-subtle
                    rounded p-3 text-center">
                    <small>Prediksi Benar</small>
                    <h4 class="text-success fw-bold mb-0">
                        {{ $tn + $tp }}
                    </h4>
                </div>
            </div>
            <div class="col-6">
                <div class="bg-danger-subtle
                    rounded p-3 text-center">
                    <small>Prediksi Salah</small>
                    <h4 class="text-danger fw-bold mb-0">
                        {{ $fp + $fn }}
                    </h4>
                </div>
            </div>
        </div>
        <hr>
        <p class="small text-secondary mb-0">
            Dari {{ $total }} data pengujian,
            sebanyak {{ $fp }} data negatif
            diprediksi sebagai positif dan
            {{ $fn }} data positif diprediksi
            sebagai negatif.
        </p>
    @else
        <div class="text-center text-secondary py-5">
            Confusion matrix belum tersedia.
        </div>
    @endif
</div>
