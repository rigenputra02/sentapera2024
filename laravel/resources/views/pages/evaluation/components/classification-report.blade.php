<div class="dashboard-card h-100">
    <h5 class="fw-bold mb-1">
        Classification Report
    </h5>
    <p class="small text-secondary mb-4">
        Evaluasi performa klasifikasi setiap kelas.
    </p>
    @php
        $report = $result['classification_report'];
    @endphp
    @if (!empty($report))
        <div class="table-responsive">
            <table class="table evaluation-table
                align-middle">
                <thead>
                    <tr>
                        <th>Kelas</th>
                        <th>Precision</th>
                        <th>Recall</th>
                        <th>F1-score</th>
                        <th>Support</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (['negative', 'positive', 'macro avg', 'weighted avg'] as $label)
                        @if (isset($report[$label]))
                            @php
                                $item = $report[$label];
                            @endphp
                            <tr>
                                <td class="fw-semibold">
                                    {{ match ($label) {
                                        'negative' => 'Negatif',
                                        'positive' => 'Positif',
                                        default => ucfirst($label),
                                    } }}
                                </td>
                                @foreach (['precision', 'recall', 'f1-score'] as $metric)
                                    <td>
                                        {{ number_format($item[$metric], 4, '.', '') }}
                                    </td>
                                @endforeach
                                <td>
                                    {{ (int) $item['support'] }}
                                </td>
                            </tr>
                        @endif
                    @endforeach
                    <tr class="table-light fw-semibold">
                        <td>Accuracy</td>
                        <td colspan="2"></td>
                        <td>
                            {{ number_format($report['accuracy'], 4, '.', '') }}
                        </td>
                        <td>
                            {{ $result['testing_size'] }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <hr>
        <h6 class="fw-bold mb-4">
            Performa Setiap Kelas
        </h6>
        @foreach ([
        'precision' => 'Precision',
        'recall' => 'Recall',
        'f1-score' => 'F1-score',
    ] as $metric => $label)
            <div class="mb-4">
                <div class="fw-semibold small mb-2">
                    {{ $label }}
                </div>
                @foreach ([
        'negative' => 'Negatif',
        'positive' => 'Positif',
    ] as $class => $name)
                    @php
                        $value = $report[$class][$metric] * 100;
                    @endphp
                    <div class="d-flex align-items-center
                        gap-2 mb-2">
                        <small class="metric-class-label">
                            {{ $name }}
                        </small>
                        <div class="progress flex-grow-1" style="height: 14px">
                            <div class="progress-bar
                                {{ $class === 'negative' ? 'bg-danger' : 'bg-success' }}"
                                style="width: {{ $value }}%">
                            </div>
                        </div>
                        <small class="metric-percentage">
                            {{ number_format($value, 2, ',', '.') }}%
                        </small>
                    </div>
                @endforeach
            </div>
        @endforeach
    @else
        <div class="text-center text-secondary py-5">
            Classification report belum tersedia.
        </div>
    @endif
</div>
