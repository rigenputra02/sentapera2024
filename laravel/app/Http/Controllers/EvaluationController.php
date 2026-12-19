<?php
namespace App\Http\Controllers;

use App\Services\FastApiService;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class EvaluationController extends Controller
{
    private const MODELS = [
        'CNB + IG'     => 'cnb_ig',
        'CNB tanpa IG' => 'cnb_no_ig',
        'SVM + IG'     => 'svm_ig',
        'SVM tanpa IG' => 'svm_no_ig',
    ];
    private const RATIOS = [
        '6:4', '7:3', '8:2', '9:1',
    ];
    private function getEvaluationData(
        FastApiService $api
    ): array {
        $response = $api->evaluation();
        if (
            ($response['success'] ?? false) !== true ||
            ! is_array($response['data'] ?? null)
        ) {
            throw new RuntimeException(
                'Data evaluasi tidak valid.'
            );
        }
        $results = [];
        foreach ($response['data'] as $item) {
            $model = $item['Model'];
            $ratio = $item['Rasio train:test'];
            if (
                ! isset(self::MODELS[$model]) ||
                ! in_array($ratio, self::RATIOS, true)
            ) {
                throw new RuntimeException(
                    'Konfigurasi model tidak dikenali.'
                );
            }
            $modelType = self::MODELS[$model];
            $results[] = [
                'model'                    => $model,
                'model_type'               => $modelType,
                'algorithm'                =>
                str_starts_with($modelType, 'cnb')
                    ? 'CNB' : 'SVM',
                'feature_selection'        =>
                str_ends_with($modelType, '_no_ig')
                    ? 'no_ig' : 'ig',
                'ratio'                    => $ratio,
                'ratio_slug'               =>
                str_replace(':', '-', $ratio),
                'cv_macro_f1'              =>
                (float) $item['CV macro F1'],
                'accuracy'                 =>
                (float) $item['Test accuracy'],
                'macro_f1'                 =>
                (float) $item['Test macro F1'],
                'weighted_f1'              =>
                (float) $item['Test weighted F1'],
                'process_time'             =>
                (float) $item['Waktu proses (detik)'],
                'best_parameters'          =>
                $item['Best parameters'] ?? [],

                'confusion_matrix'         =>
                $item['Confusion matrix'] ?? null,

                'confusion_matrix_labels'  =>
                $item['Confusion matrix labels'] ?? [],

                'classification_report'    =>
                $item['Classification report'] ?? [],

                'training_size'            =>
                $item['Training size'] ?? null,

                'testing_size'             =>
                $item['Testing size'] ?? null,

                'tfidf_features'           =>
                $item['TF-IDF features'] ?? null,

                'selected_features'        =>
                $item['Selected features'] ?? null,

                'cv_fold_scores'           =>
                $item['CV fold scores'] ?? [],

                'cv_fold_scores_precision' =>
                $item['CV fold scores precision'] ?? null,

                'cv_fold_scores_source'    =>
                $item['CV fold scores source'] ?? null,

            ];
        }
        return $results;
    }
    public function index(
        Request $request,
        FastApiService $api
    ) {
        $filters = $request->validate([
            'algorithm'         => 'nullable|in:CNB,SVM',
            'feature_selection' => 'nullable|in:ig,no_ig',
            'ratio'             => 'nullable|in:6:4,7:3,8:2,9:1',
        ]);
        $results    = [];
        $igAnalysis = [];
        $statistics = null;
        $error      = null;
        try {
            $allResults = $this->getEvaluationData($api);
            $results    = collect($allResults)
                ->filter(function ($item) use ($filters) {
                    foreach ($filters as $key => $value) {
                        if (
                            $value !== null &&
                            $value !== '' &&
                            $item[$key] !== $value
                        ) {
                            return false;
                        }
                    }
                    return true;
                })
                ->values()
                ->all();
            $statistics =
            $this->calculateStatistics($results);
            $igAnalysis =
            $this->calculateIGAnalysis($allResults);
            // Filter pasangan IG berdasarkan algoritma dan rasio.
            $igAnalysis = array_values(array_filter(
                $igAnalysis,
                function ($item) use ($filters) {
                    return
                        (
                        empty($filters['algorithm']) ||
                        $item['algorithm'] ===
                        $filters['algorithm']
                    ) &&
                        (
                        empty($filters['ratio']) ||
                        $item['ratio'] ===
                        $filters['ratio']
                    );
                }
            ));
        } catch (Throwable $e) {
            report($e);
            $error = 'Data evaluasi gagal dimuat. '
                . 'Periksa FastAPI dan metrics.json.';
        }
        return view(
            'pages.evaluation.index',
            compact(
                'results',
                'statistics',
                'igAnalysis',
                'filters',
                'error'
            )
        );
    }
    private function calculateStatistics(
        array $results
    ): array {
        $collection = collect($results);
        return [
            'total'         => $collection->count(),
            'best_accuracy' => $collection
                ->sortByDesc('accuracy')
                ->first(),
            'best_macro_f1' => $collection
                ->sortByDesc('macro_f1')
                ->first(),
            'best_cv'       => $collection
                ->sortByDesc('cv_macro_f1')
                ->first(),
        ];
    }
    private function calculateIGAnalysis(
        array $results
    ): array {
        $analysis   = [];
        $collection = collect($results);
        foreach (['CNB', 'SVM'] as $algorithm) {
            foreach (self::RATIOS as $ratio) {
                $group = $collection
                    ->where('algorithm', $algorithm)
                    ->where('ratio', $ratio);
                $withIG = $group
                    ->firstWhere('feature_selection', 'ig');
                $withoutIG = $group
                    ->firstWhere('feature_selection', 'no_ig');
                if (! $withIG || ! $withoutIG) {
                    continue;
                }
                $analysis[] = [
                    'algorithm'      => $algorithm,
                    'ratio'          => $ratio,
                    'accuracy_ig'    => $withIG['accuracy'],
                    'accuracy_no_ig' =>
                    $withoutIG['accuracy'],
                    'delta_accuracy' =>
                    ($withIG['accuracy'] -
                        $withoutIG['accuracy']) * 100,
                    'delta_macro_f1' =>
                    ($withIG['macro_f1'] -
                        $withoutIG['macro_f1']) * 100,
                    'time_ig'        => $withIG['process_time'],
                    'time_no_ig'     =>
                    $withoutIG['process_time'],
                    'time_ratio'     =>
                    $withoutIG['process_time'] > 0
                        ? $withIG['process_time'] /
                    $withoutIG['process_time']
                        : null,
                ];
            }
        }
        return $analysis;
    }
    public function show(
        string $model,
        string $ratio,
        FastApiService $api
    ) {
        abort_unless(
            in_array($model, self::MODELS, true) &&
            in_array(
                str_replace('-', ':', $ratio),
                self::RATIOS,
                true
            ),
            404
        );
        try {
            $results = $this->getEvaluationData($api);
        } catch (Throwable $e) {
            report($e);
            abort(503, 'Data evaluasi tidak tersedia.');
        }
        $result = collect($results)
            ->first(
                fn($item) =>
                $item['model_type'] === $model &&
                $item['ratio_slug'] === $ratio
            );
        abort_if($result === null, 404);
        return view(
            'pages.evaluation.show',
            compact('result')
        );
    }
}
