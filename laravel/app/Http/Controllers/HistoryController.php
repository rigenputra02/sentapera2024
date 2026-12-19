<?php
namespace App\Http\Controllers;

use App\Models\PredictionHistory;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'search'            => 'nullable|string|max:200',
            'prediction'        => 'nullable|in:positif,negatif',
            'algorithm'         => 'nullable|in:CNB,SVM',
            'feature_selection' => 'nullable|in:ig,no_ig',
            'ratio'             => 'nullable|in:6:4,7:3,8:2,9:1',
            'source'            => 'nullable|in:single,comparison',
            'per_page'          => 'nullable|in:10,25,50,100',
        ]);
    }

    private function filteredQuery(array $filters)
    {
        $query = PredictionHistory::query();

        if (! empty($filters['search'])) {

            $search = $filters['search'];

            $query->where(function ($q) use ($search) {

                $q->where(
                    'original_text',
                    'like',
                    '%' . $search . '%'
                )->orWhere(
                    'processed_text',
                    'like',
                    '%' . $search . '%'
                );

            });

        }

        foreach ([
            'prediction',
            'algorithm',
            'feature_selection',
            'ratio',
            'source',
        ] as $field) {

            if (! empty($filters[$field])) {
                $query->where(
                    $field,
                    $filters[$field]
                );
            }

        }

        return $query->latest('id');
    }

    public function index(Request $request)
    {
        $filters = $this->validateFilters($request);

        $histories = $this->filteredQuery($filters)
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        $statistics = [
            'total'    => PredictionHistory::count(),

            'positive' => PredictionHistory::where(
                'prediction', 'positif'
            )->count(),

            'negative' => PredictionHistory::where(
                'prediction', 'negatif'
            )->count(),

            'models'   => PredictionHistory::distinct()
                ->count('model_file'),
        ];

        return view('pages.history.index', compact(
            'histories',
            'statistics',
            'filters'
        ));
    }

    public function show(PredictionHistory $history)
    {
        $relatedHistories = collect();

        if ($history->batch_id) {

            $relatedHistories = PredictionHistory::where(
                'batch_id',
                $history->batch_id
            )->orderBy('id')->get();

        }

        return view('pages.history.show', compact(
            'history',
            'relatedHistories'
        ));
    }

    public function destroy(PredictionHistory $history)
    {
        $history->delete();

        return redirect()
            ->route('history')
            ->with(
                'success',
                'Riwayat prediksi berhasil dihapus.'
            );
    }

    public function export(Request $request)
    {
        $filters = $this->validateFilters($request);

        $query = $this->filteredQuery($filters);

        $filename = 'sentapera_history_'
        . now()->format('Ymd_His')
            . '.csv';

        return response()->streamDownload(
            function () use ($query) {

                $file = fopen('php://output', 'w');

                fwrite($file, "\xEF\xBB\xBF");

                fputcsv($file, [
                    'ID',
                    'Original Text',
                    'Processed Text',
                    'Algorithm',
                    'Feature Selection',
                    'Model File',
                    'Ratio',
                    'Prediction',
                    'Probabilities',
                    'Decision Score',
                    'Classes',
                    'Source',
                    'Batch ID',
                    'Created At',
                ], ',', '"', '');

                $safe = function ($value) {

                    $value = (string) $value;

                    return preg_match(
                        '/^[\s]*[=+\-@]/u',
                        $value
                    )
                        ? "'" . $value
                        : $value;

                };

                foreach ($query->cursor() as $item) {

                    fputcsv($file, [

                        $item->id,
                        $safe($item->original_text),
                        $safe($item->processed_text),
                        $item->algorithm,
                        $item->feature_selection,
                        $item->model_file,
                        $item->ratio,
                        $item->prediction,
                        json_encode($item->probabilities),
                        json_encode($item->decision_score),
                        json_encode($item->classes),
                        $item->source,
                        $item->batch_id,
                        $item->created_at->toDateTimeString(),

                    ], ',', '"', '');

                }

                fclose($file);

            },
            $filename,
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }
}
