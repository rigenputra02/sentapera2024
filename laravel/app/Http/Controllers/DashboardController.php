<?php
namespace App\Http\Controllers;

use App\Models\PredictionHistory;
use App\Models\ResearchDataset;
use App\Services\FastApiService;
use Illuminate\Support\Facades\DB;
use Throwable;

class DashboardController extends Controller
{
    public function index(FastApiService $api)
    {
        $dataset = [
            'total'    => null,
            'positive' => null,
            'negative' => null,
        ];

        $apiStatus = [
            'status'           => 'offline',
            'available_models' => null,
            'expected_models'  => 16,
        ];

        $databaseStatus = false;

        $evaluation = [];

        // Database dan statistik dataset
        $historyStatistics = [
            'total'    => null,
            'positive' => null,
            'negative' => null,
        ];

        try {

            DB::select('SELECT 1');
            $databaseStatus = true;
            $dataset        = [
                'total'    => ResearchDataset::count(),

                'positive' => ResearchDataset::where(
                    'label', 'positif'
                )->count(),

                'negative' => ResearchDataset::where(
                    'label', 'negatif'
                )->count(),
            ];
            $historyStatistics = [

                'total'    => PredictionHistory::count(),

                'positive' => PredictionHistory::where(
                    'prediction',
                    'positif'
                )->count(),

                'negative' => PredictionHistory::where(
                    'prediction',
                    'negatif'
                )->count(),

            ];

        } catch (Throwable $e) {
            report($e);
        }

        // FastAPI health check

        try {
            $apiStatus = $api->health();
        } catch (Throwable $e) {
            report($e);
        }

        // Evaluasi model

        if ($apiStatus['status'] !== 'offline') {
            try {
                $response   = $api->evaluation();
                $evaluation = $response['data'] ?? [];
            } catch (Throwable $e) {
                report($e);
            }
        }

        return view('pages.dashboard.index', compact(
            'dataset',
            'apiStatus',
            'databaseStatus',
            'evaluation',
            'historyStatistics'
        ));
    }
}
