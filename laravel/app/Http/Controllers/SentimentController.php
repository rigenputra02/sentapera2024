<?php
namespace App\Http\Controllers;

use App\Services\FastApiService;
use App\Services\PredictionHistoryService;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class SentimentController extends Controller
{
    private const MODEL_NAMES = [
        'cnb_ig'    => 'Complement Naive Bayes + IG',
        'cnb_no_ig' => 'Complement Naive Bayes tanpa IG',
        'svm_ig'    => 'Support Vector Machine + IG',
        'svm_no_ig' => 'Support Vector Machine tanpa IG',
    ];
    public function index()
    {
        return view('pages.sentiment.index', [
            'text'              => session('sentiment_text', ''),
            'algorithm'         => session(
                'sentiment_algorithm',
                'cnb'
            ),
            'feature_selection' => session(
                'sentiment_feature_selection',
                'ig'
            ),
            'ratio'             => session(
                'sentiment_ratio',
                '9-1'
            ),
            'result'            => null,
        ]);
    }
    public function process(
        Request $request,
        FastApiService $api,
        PredictionHistoryService $history
    ) {
        $validated = $request->validate([
            'text'              => 'required|string|max:10000',
            'algorithm'         => 'required|in:cnb,svm',
            'feature_selection' => 'required|in:ig,no_ig',
            'ratio'             => 'required|in:6-4,7-3,8-2,9-1',
        ], [
            'text.required' => 'Teks tidak boleh kosong.',
            'text.max'      => 'Teks maksimal 10.000 karakter.',
        ]);
        $text              = $validated['text'];
        $algorithm         = $validated['algorithm'];
        $feature_selection =
            $validated['feature_selection'];
        $ratio     = $validated['ratio'];
        $modelType =
            $algorithm . '_' . $feature_selection;
        try {
            $response = $api->predict(
                $text,
                $modelType,
                $ratio
            );
            if (($response['success'] ?? false) !== true) {
                throw new RuntimeException(
                    'Prediksi gagal.'
                );
            }
            $result = $this->normalizeResponse(
                $response,
                $modelType,
                $ratio
            );
            try {
                $savedHistory = $history->store(
                    $text,
                    $result
                );
                $result['history_id'] = $savedHistory->id;
            } catch (\Throwable $e) {
                report($e);
                $result['history_warning'] =
                    'Prediksi berhasil, tetapi riwayat gagal disimpan.';
            }

            $featureSummary = null;
            try {
                $featureResponse = $this->api->analyzeFeatures(
                    $text,
                    $modelType,
                    $ratio,
                    5
                );
                if (
                    ($featureResponse['success'] ?? false)
                    && isset($featureResponse['data'])
                ) {
                    $featureData    = $featureResponse['data'];
                    $featureSummary = [
                        'model_file'       =>
                        $featureData['model_file'] ?? null,
                        'tfidf'            =>
                        $featureData['tfidf']['statistics'] ?? [],
                        'information_gain' =>
                        $featureData['information_gain'] ?? [],
                        'top_terms'        => array_slice(
                            $featureData['tfidf']['features'] ?? [],
                            0,

                            5
                        ),
                        'vectors'          => [
                            'before_shape' =>
                            $featureData['vectors']['before_shape'] ?? [],
                            'after_shape'  =>
                            $featureData['vectors']['after_shape'] ?? [],
                        ],
                    ];
                }
            } catch (\Throwable $exception) {
                \Illuminate\Support\Facades\Log::warning(
                    'Feature summary unavailable.',
                    [
                        'model_type' => $modelType,
                        'ratio'      => $ratio,
                        'message'    => $exception->getMessage(),
                    ]
                );
            }

            return view(
                'pages.sentiment.index',
                compact(
                    'text',
                    'algorithm',
                    'feature_selection',
                    'ratio',
                    'result'
                )
            );
        } catch (Throwable $e) {
            report($e);
            return back()
                ->withInput()
                ->withErrors([
                    'api' =>
                    'Analisis sentimen gagal. ' .
                    'Pastikan teks menghasilkan token ' .
                    'dan FastAPI berjalan dengan baik.',
                ]);
        }
    }
    private function normalizeResponse(
        array $response,
        string $modelType,
        string $ratio
    ): array {
        $data          = $response['result'] ?? [];
        $preprocessing =
        $response['preprocessing'] ?? [];
        $prediction = strtolower(
            trim((string) ($data['prediction'] ?? ''))
        );
        $prediction = match ($prediction) {
            'positive', 'positif' => 'positif',
            'negative', 'negatif' => 'negatif',
            default => throw new RuntimeException(
                'Label prediksi tidak dikenali.'
            ),
        };
        $probabilities = [];
        foreach (
            ($data['probabilities'] ?? []) as $label => $value
        ) {
            $label = match (strtolower((string) $label)) {
                'positive', 'positif' => 'positif',
                'negative', 'negatif' => 'negatif',
                default => null,
            };
            if (
                $label !== null &&
                is_numeric($value) &&
                $value >= 0 &&
                $value <= 1
            ) {
                $probabilities[$label] = (float) $value;
            }
        }
        return [
            'prediction'        => $prediction,
            'model_type'        => $modelType,
            'model_name'        =>
            self::MODEL_NAMES[$modelType],
            'model_file'        =>
            $modelType . '_' . $ratio . '.joblib',
            'ratio'             => str_replace('-', ':', $ratio),
            'algorithm'         =>
            str_starts_with($modelType, 'cnb')
                ? 'cnb'
                : 'svm',
            'feature_selection' =>
            str_ends_with($modelType, '_no_ig')
                ? 'Tanpa Information Gain'
                : 'Information Gain',
            'processed_text'    =>
            $preprocessing['processed_text'] ?? null,
            'probabilities'     => $probabilities,
            'decision_score'    =>
            $data['decision_score'] ?? null,
            'classes'           =>
            $data['classes'] ?? [],
        ];
    }
    public function fromPreprocessing(Request $request)
    {
        $validated = $request->validate([
            'text' => 'required|string|max:10000',
        ]);
        return redirect()
            ->route('sentiment')
            ->with(
                'sentiment_text',
                $validated['text']
            );
    }
    public function fromFeatures(Request $request)
    {
        $validated = $request->validate([
            'text'              => [
                'required',
                'string',
                'max:10000',
            ],
            'algorithm'         => [
                'required',
                'in:cnb,svm',
            ],
            'feature_selection' => [
                'required',
                'in:ig,no_ig',
            ],
            'ratio'             => [
                'required',
                'in:6-4,7-3,8-2,9-1',
            ],
        ]);
        return redirect()
            ->route('sentiment')
            ->with([
                'sentiment_text'              =>
                $validated['text'],
                'sentiment_algorithm'         =>
                $validated['algorithm'],
                'sentiment_feature_selection' =>
                $validated['feature_selection'],
                'sentiment_ratio'             =>
                $validated['ratio'],
            ]);
    }
}
