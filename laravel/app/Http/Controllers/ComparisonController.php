<?php
namespace App\Http\Controllers;

use App\Services\FastApiService;
use App\Services\PredictionHistoryService;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class ComparisonController extends Controller
{
    private const MODEL_NAMES = [
        'cnb_ig'    => 'CNB + Information Gain',
        'cnb_no_ig' => 'CNB tanpa Information Gain',
        'svm_ig'    => 'SVM + Information Gain',
        'svm_no_ig' => 'SVM tanpa Information Gain',
    ];
    public function index()
    {
        return view('pages.comparison.index', [
            'text'          => '',
            'ratio'         => '9-1',
            'results'       => [],
            'statistics'    => null,
            'processedText' => null,
        ]);
    }
    public function process(
        Request $request,
        FastApiService $api,
        PredictionHistoryService $history
    ) {
        $validated = $request->validate([
            'text'  => 'required|string|max:10000',
            'ratio' => 'required|in:6-4,7-3,8-2,9-1',
        ], [
            'text.required' => 'Teks tidak boleh kosong.',
            'text.max'      => 'Teks maksimal 10.000 karakter.',
        ]);
        $text  = $validated['text'];
        $ratio = $validated['ratio'];
        try {
            $response = $api->compare($text, $ratio);
            if (($response['success'] ?? false) !== true) {
                throw new RuntimeException(
                    'Perbandingan model gagal.'
                );
            }
            $results = $this->normalizeResults(
                $response['results'] ?? [],
                $ratio
            );
            $statistics = $this->calculateStatistics(
                $results
            );
            $processedText =
            $response['preprocessing']['processed_text'] ?? null;
            $historyBatchId = null;
            $historyWarning = null;

            try {

                $historyBatchId = $history->storeComparison(
                    $text,
                    $results,
                    $processedText
                );

            } catch (\Throwable $e) {

                report($e);

                $historyWarning =
                    'Perbandingan berhasil, tetapi riwayat gagal disimpan.';

            }

            return view(
                'pages.comparison.index',
                compact(
                    'text',
                    'ratio',
                    'results',
                    'statistics',
                    'processedText'
                )
            );
        } catch (Throwable $e) {
            report($e);
            return back()
                ->withInput()
                ->withErrors([
                    'api' =>
                    'Perbandingan model gagal. ' .
                    'Pastikan seluruh model tersedia ' .
                    'dan FastAPI berjalan dengan baik.',
                ]);
        }
    }
    private function normalizeResults(
        array $data,
        string $ratio
    ): array {
        $results = [];
        foreach ($data as $item) {
            $modelType = $item['model_type'] ?? '';
            if (! isset(self::MODEL_NAMES[$modelType])) {
                throw new RuntimeException(
                    'Model tidak dikenali.'
                );
            }
            if (isset($results[$modelType])) {
                throw new RuntimeException(
                    'Terdapat hasil model duplikat.'
                );
            }
            $prediction = match (
                strtolower(
                    trim((string) ($item['prediction'] ?? ''))
                )
            ) {
                'positive', 'positif' => 'positif',
                'negative', 'negatif' => 'negatif',
                default => throw new RuntimeException(
                    'Label prediksi tidak dikenali.'
                ),
            };
            $probabilities = [];
            foreach (
                ($item['probabilities'] ?? []) as $label => $value
            ) {
                $normalizedLabel = match (
                    strtolower((string) $label)
                ) {
                    'positive', 'positif' => 'positif',
                    'negative', 'negatif' => 'negatif',
                    default => null,
                };
                if (
                    $normalizedLabel !== null &&
                    is_numeric($value) &&
                    $value >= 0 &&
                    $value <= 1
                ) {
                    $probabilities[$normalizedLabel] =
                    (float) $value;
                }
            }
            $decisionScore =
            $item['decision_score'] ?? null;
            if (is_array($decisionScore)) {
                $decisionScore = count($decisionScore) === 1
                    ? reset($decisionScore)
                    : null;
            }
            $results[$modelType] = [
                'model_type'             => $modelType,
                'model_name'             =>
                self::MODEL_NAMES[$modelType],
                'algorithm'              =>
                str_starts_with($modelType, 'cnb')
                    ? 'CNB'
                    : 'SVM',
                'feature_selection'      =>
                str_ends_with($modelType, '_no_ig')
                    ? 'Tanpa IG'
                    : 'Information Gain',
                'model_file'             =>
                $modelType . '_' . $ratio . '.joblib',
                'ratio'                  =>
                str_replace('-', ':', $ratio),
                'prediction'             => $prediction,
                'probabilities'          => $probabilities,
                'prediction_probability' =>
                $probabilities[$prediction] ?? null,
                'decision_score'         =>
                is_numeric($decisionScore)
                    ? (float) $decisionScore
                    : null,
                'classes'                =>
                $item['classes'] ?? [],
            ];
        }
        if (count($results) !== 4) {
            throw new RuntimeException(
                'Hasil perbandingan tidak lengkap.'
            );
        }
        // Menjaga urutan CNB dan SVM.
        $orderedResults = [];
        foreach (self::MODEL_NAMES as $key => $name) {
            $orderedResults[] = $results[$key];
        }
        return $orderedResults;
    }

    private function calculateStatistics(
        array $results
    ): array {
        $total    = count($results);
        $positive = count(
            array_filter(
                $results,
                fn($item) =>
                $item['prediction'] === 'positif'
            )
        );
        $negative = count(
            array_filter(
                $results,
                fn($item) =>
                $item['prediction'] === 'negatif'
            )
        );
        $majority = match (true) {
            $positive > $negative => 'positif',
            $negative > $positive => 'negatif',
            default               => 'seimbang',
        };
        $agreement = $total > 0
            ? max($positive, $negative) / $total * 100
            : 0;
        return [
            'total_models'        => $total,
            'positive'            => $positive,
            'negative'            => $negative,
            'positive_percentage' =>
            $total > 0
                ? $positive / $total * 100
                : 0,
            'negative_percentage' =>
            $total > 0
                ? $negative / $total * 100
                : 0,
            'majority'            => $majority,
            'agreement'           => $agreement,
            'unanimous'           =>
            $total > 0 &&
            ($positive === $total ||
                $negative === $total),
            'cnb_ig_changed'      =>
            $results[0]['prediction'] !==
            $results[1]['prediction'],
            'svm_ig_changed'      =>
            $results[2]['prediction'] !==
            $results[3]['prediction'],
        ];
    }
}
