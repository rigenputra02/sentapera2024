<?php
namespace App\Http\Controllers;

use App\Services\FastApiService;
use Throwable;

class ApiTestController extends Controller
{
    public function index(FastApiService $api)
    {
        try {

            return response()->json([
                'success' => true,
                'message' => 'Laravel terhubung dengan FastAPI',
                'fastapi' => $api->health(),
            ]);

        } catch (Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal terhubung dengan FastAPI',
            ], 503);
        }
    }

    public function predict(FastApiService $api)
    {
        return response()->json(
            $api->predict(
                'Kebijakan Tapera sangat memberatkan masyarakat.',
                'cnb_ig',
                '9-1'
            )
        );
    }

    public function models(FastApiService $api)
    {
        return response()->json(
            $api->models()
        );
    }

    public function evaluation(FastApiService $api)
    {
        return response()->json(
            $api->evaluation()
        );
    }
}
