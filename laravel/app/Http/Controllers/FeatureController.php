<?php
namespace App\Http\Controllers;

use App\Services\FastApiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class FeatureController extends Controller
{
    protected FastApiService $api;
    public function __construct(FastApiService $api)
    {
        $this->api = $api;
    }
    /**
     * Display feature analysis page.
     */
    public function index()
    {
        return view('pages.features.index', [
            'text'             => session('feature_text', ''),
            'algorithm'        => 'cnb',
            'featureSelection' => 'ig',
            'ratio'            => '9-1',
            'topK'             => 30,
            'result'           => null,
            'preprocessing'    => null,
        ]);
    }
    /**
     * Process TF-IDF and Information Gain analysis.
     */
    public function process(Request $request)
    {
        // 1. Validate request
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
            'top_k'             => [
                'required',
                'integer',
                'min:1',
                'max:200',
            ],
        ], [
            'text.required'        =>
            'Teks analisis wajib diisi.',
            'text.max'             =>
            'Teks maksimal 10.000 karakter.',
            'algorithm.in'         =>
            'Algoritma tidak valid.',
            'feature_selection.in' =>
            'Konfigurasi seleksi fitur tidak valid.',
            'ratio.in'             =>
            'Rasio pengujian tidak valid.',
            'top_k.min'            =>
            'Jumlah ranking minimal 1 fitur.',
            'top_k.max'            =>
            'Jumlah ranking maksimal 200 fitur.',
        ]);
        // 2. Prepare model configuration
        $text             = $validated['text'];
        $algorithm        = $validated['algorithm'];
        $featureSelection =
            $validated['feature_selection'];
        $ratio     = $validated['ratio'];
        $topK      = (int) $validated['top_k'];
        $modelType =
            $algorithm . '_' . $featureSelection;
        try {
            // 3. Request FastAPI
            $response = $this->api->analyzeFeatures(
                $text,
                $modelType,
                $ratio,
                $topK
            );
            // 4. Validate response
            if (
                ! ($response['success'] ?? false)
                || ! isset($response['data'])
                || ! is_array($response['data'])
            ) {
                throw new \RuntimeException(
                    'Invalid feature analysis response.'
                );
            }
            $result        = $response['data'];
            $preprocessing =
            $response['preprocessing'] ?? [];
            // 5. Return analysis page
            return view('pages.features.index', [
                'text'             => $text,
                'algorithm'        => $algorithm,
                'featureSelection' => $featureSelection,
                'ratio'            => $ratio,
                'topK'             => $topK,
                'result'           => $result,
                'preprocessing'    => $preprocessing,
            ]);
        } catch (ConnectionException $exception) {
            Log::warning(
                'Feature API connection failed.',
                [
                    'message' => $exception->getMessage(),
                ]
            );
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Tidak dapat terhubung ke layanan FastAPI.'
                );
        } catch (RequestException $exception) {
            $detail = $exception->response
                ->json('detail');
            Log::warning(
                'Feature API request failed.',
                [
                    'status'     => $exception->response->status(),
                    'model_type' => $modelType,
                    'ratio'      => $ratio,
                ]
            );
            $message = is_string($detail)
            && $exception->response->status() === 422
                ? $detail
                : 'Analisis fitur gagal diproses oleh FastAPI.';
            return back()
                ->withInput()
                ->with('error', $message);
        } catch (Throwable $exception) {
            Log::error(
                'Feature analysis failed.',
                [
                    'message'    => $exception->getMessage(),
                    'model_type' => $modelType,
                    'ratio'      => $ratio,
                ]
            );
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Terjadi kesalahan saat melakukan analisis fitur.'
                );
        }
    }
    public function fromPreprocessing(Request $request)
    {
        $validated = $request->validate([
            'text' => [
                'required',
                'string',
                'max:10000',
            ],
        ]);
        return redirect()
            ->route('features')
            ->with('feature_text', $validated['text']);
    }
}
