<?php
namespace App\Http\Controllers;

use App\Services\FastApiService;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class PreprocessingController extends Controller
{
    public function index()
    {
        return view('pages.preprocessing.index', [
            'text'       => '',
            'result'     => null,
            'statistics' => null,
        ]);
    }

    public function process(
        Request $request,
        FastApiService $api
    ) {
        $validated = $request->validate([
            'text' => [
                'required',
                'string',
                'max:10000',
            ],
        ], [
            'text.required' =>
            'Teks tidak boleh kosong.',

            'text.max'      =>
            'Teks maksimal 10.000 karakter.',
        ]);

        $text = $validated['text'];

        try {

            $response = $api->preprocess($text);

            if (($response['success'] ?? true) === false) {
                throw new RuntimeException(
                    'Preprocessing gagal.'
                );
            }

            $data = $response['data'] ?? $response;

            $result = $this->normalizeResponse(
                $data,
                $text
            );

            $statistics = $this->calculateStatistics(
                $result
            );

            return view(
                'pages.preprocessing.index',
                compact(
                    'text',
                    'result',
                    'statistics'
                )
            );

        } catch (Throwable $e) {

            report($e);

            return back()
                ->withInput()
                ->withErrors([
                    'api' =>
                    'Preprocessing gagal. ' .
                    'Pastikan FastAPI berjalan ' .
                    'dan format response sesuai.',
                ]);

        }
    }

    private function normalizeResponse(
        array $data,
        string $text
    ): array {

        $result = [

            'original_text'    => $text,

            'cleansing'        =>
            $data['cleansing'] ?? $data['cleaned_text'] ?? $data['casefolding'] ?? $data['case_folding'] ?? null,

            'normalization'    =>
            $data['normalization'] ?? $data['normalized_text'] ?? $data['translasi'] ?? null,

            'tokenization'     =>
            $data['tokenization'] ?? $data['tokens'] ?? $data['token'] ?? null,

            'stopword_removal' =>
            $data['stopword_removal'] ?? $data['stopword_result'] ?? $data['stopword'] ?? $data['filtered_tokens'] ?? null,

            'stemming'         =>
            $data['stemming'] ?? $data['stemmed_text'] ?? null,

            'processed_text'   =>
            $data['processed_text'] ?? $data['final_text'] ?? null,

        ];

        if (! is_string($result['processed_text'])) {

            throw new RuntimeException(
                'Key processed_text tidak ditemukan ' .
                'atau bukan string.'
            );

        }

        return $result;
    }

    private function countTokens($value): ?int
    {
        if (is_array($value)) {
            return count($value);
        }

        if (! is_string($value)) {
            return null;
        }

        if (trim($value) === '') {
            return 0;
        }

        return count(
            preg_split(
                '/\s+/u',
                trim($value),
                -1,
                PREG_SPLIT_NO_EMPTY
            )
        );
    }

    private function calculateStatistics(
        array $result
    ): array {

        $originalCharacters = mb_strlen(
            $result['original_text']
        );

        $finalCharacters = mb_strlen(
            $result['processed_text']
        );

        $initialTokens = $this->countTokens(
            $result['tokenization']
        );

        $filteredTokens = $this->countTokens(
            $result['stopword_removal']
        );

        $finalTokens = $this->countTokens(
            $result['processed_text']
        );

        $removedTokens =
        $initialTokens !== null &&
        $filteredTokens !== null
            ? $initialTokens - $filteredTokens
            : null;

        $reductionPercentage =
        $initialTokens > 0 &&
        $removedTokens !== null
            ? round(
            $removedTokens /
            $initialTokens * 100,
            2
        )
            : null;

        return [

            'original_characters'  =>
            $originalCharacters,

            'final_characters'     =>
            $finalCharacters,

            'initial_tokens'       =>
            $initialTokens,

            'filtered_tokens'      =>
            $filteredTokens,

            'final_tokens'         =>
            $finalTokens,

            'removed_tokens'       =>
            $removedTokens,

            'reduction_percentage' =>
            $reductionPercentage,

        ];
    }
}
