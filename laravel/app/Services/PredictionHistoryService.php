<?php
namespace App\Services;
use App\Models\PredictionHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
class PredictionHistoryService
{
    private const MODEL_NAMES = [
        'cnb_ig'    => 'Complement Naive Bayes + IG',
        'cnb_no_ig' => 'Complement Naive Bayes tanpa IG',
        'svm_ig'    => 'Support Vector Machine + IG',
        'svm_no_ig' => 'Support Vector Machine tanpa IG',
    ];
    public function store(
        string $text,
        array $result,
        string $source = 'single',
        ?string $batchId = null
    ): PredictionHistory {
        $modelType = $result['model_type'] ?? '';
        if (! isset(self::MODEL_NAMES[$modelType])) {
            throw new InvalidArgumentException(
                'Konfigurasi model tidak valid.'
            );
        }
        $ratio = str_replace(
            ':',
            '-',
            $result['ratio'] ?? ''
        );
        if (! in_array($ratio, [
            '6-4', '7-3', '8-2', '9-1',
        ], true)) {
            throw new InvalidArgumentException(
                'Rasio model tidak valid.'
            );
        }
        $prediction = match (
            strtolower(trim($result['prediction'] ?? ''))
        ) {
            'positive', 'positif' => 'positif',
            'negative', 'negatif' => 'negatif',
            default => throw new InvalidArgumentException(
                'Label prediksi tidak valid.'
            ),
        };
        $decisionScore =
        $result['decision_score'] ?? null;
        if (
            $decisionScore !== null &&
            ! is_array($decisionScore)
        ) {
            $decisionScore = [$decisionScore];
        }
        return PredictionHistory::create([
            'batch_id'          => $batchId,
            'original_text'     => $text,
            'processed_text'    =>
            $result['processed_text'] ?? null,
            'algorithm'         =>
            str_starts_with($modelType, 'cnb')
                ? 'CNB' : 'SVM',
            'feature_selection' =>
            str_ends_with($modelType, '_no_ig')
                ? 'no_ig' : 'ig',
            'model_type'        => $modelType,
            'model_name'        =>
            self::MODEL_NAMES[$modelType],
            'model_file'        =>
            $modelType . '_' . $ratio . '.joblib',
            'ratio'             => str_replace('-', ':', $ratio),
            'prediction'        => $prediction,
            'probabilities'     =>
            $result['probabilities'] ?? null,
            'decision_score'    => $decisionScore,
            'classes'           =>
            $result['classes'] ?? null,
            'source'            => $source,
        ]);
    }
    public function storeComparison(
        string $text,
        array $results,
        ?string $processedText = null
    ): string {
        if (count($results) !== 4) {
            throw new InvalidArgumentException(
                'Perbandingan harus berisi empat hasil model.'
            );
        }
        $types = array_column($results, 'model_type');
        if (
            count(array_unique($types)) !== 4 ||
            array_diff(array_keys(self::MODEL_NAMES), $types)
        ) {
            throw new InvalidArgumentException(
                'Konfigurasi perbandingan tidak lengkap.'
            );
        }
        $batchId = (string) Str::uuid();
        DB::transaction(function () use (
            $text,
            $results,
            $processedText,
            $batchId
        ) {
            foreach ($results as $result) {
                $result['processed_text'] =
                $result['processed_text'] ?? $processedText;
                $this->store(
                    $text,
                    $result,
                    'comparison',
                    $batchId
                );
            }
        });
        return $batchId;
    }
}
