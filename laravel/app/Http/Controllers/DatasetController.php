<?php
namespace App\Http\Controllers;

use App\Models\ResearchDataset;
use Illuminate\Http\Request;

class DatasetController extends Controller
{
    private function filteredQuery(Request $request)
    {
        $query = ResearchDataset::query();

        if ($request->filled('search')) {

            $search = trim($request->input('search'));

            $query->where(function ($q) use ($search) {

                $q->where('text', 'like', "%{$search}%")
                    ->orWhere(
                        'processed_text',
                        'like',
                        "%{$search}%"
                    );

            });
        }

        if (in_array(
            $request->input('label'),
            ['positif', 'negatif'],
            true
        )) {

            $query->where(
                'label',
                $request->input('label')
            );

        }

        return $query->orderBy('id');
    }

    public function index(Request $request)
    {
        $request->validate([
            'search'   => 'nullable|string|max:200',
            'label'    => 'nullable|in:positif,negatif',
            'per_page' => 'nullable|in:10,25,50,100',
        ]);

        $perPage = (int) $request->input(
            'per_page', 10
        );

        $datasets = $this->filteredQuery($request)
            ->paginate($perPage)
            ->withQueryString();

        $statistics = [
            'total'    => ResearchDataset::count(),

            'positive' => ResearchDataset::where(
                'label', 'positif'
            )->count(),

            'negative' => ResearchDataset::where(
                'label', 'negatif'
            )->count(),
        ];

        return view('pages.dataset.index', compact(
            'datasets',
            'statistics'
        ));
    }

    public function export(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:200',
            'label'  => 'nullable|in:positif,negatif',
        ]);

        $query = $this->filteredQuery($request);

        $filename = 'dataset_sentapera_' .
        now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(
            function () use ($query) {

                $handle = fopen('php://output', 'w');

                // UTF-8 BOM untuk Microsoft Excel
                fwrite($handle, "\xEF\xBB\xBF");

                fputcsv($handle, [
                    'id',
                    'text',
                    'processed_text',
                    'label',
                ], ',', '"', '');

                // Mencegah CSV formula injection
                $safe = function ($value) {

                    $value = (string) $value;

                    if (preg_match(
                        '/^[\s]*[=+\-@]/u',
                        $value
                    )) {
                        return "'" . $value;
                    }

                    return $value;
                };

                foreach ($query->cursor() as $data) {

                    fputcsv($handle, [
                        $data->id,
                        $safe($data->text),
                        $safe($data->processed_text),
                        $data->label,
                    ], ',', '"', '');

                }

                fclose($handle);

            },
            $filename,
            [
                'Content-Type' =>
                'text/csv; charset=UTF-8',
            ]
        );
    }
}
