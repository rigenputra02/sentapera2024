<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
class FastApiService
{
    protected function client()
    {
        return Http::baseUrl(
            config('services.fastapi.url')
        )
            ->timeout(
                (int) config('services.fastapi.timeout', 120)
            )
            ->connectTimeout(10)
            ->acceptJson();
    }
    public function health()
    {
        return $this->client()
            ->get('/health')
            ->throw()
            ->json();
    }
    public function models()
    {
        return $this->client()
            ->get('/models')
            ->throw()
            ->json();
    }
    public function preprocess(string $text)
    {
        return $this->client()
            ->post('/preprocess', [
                'text' => $text,
            ])
            ->throw()
            ->json();
    }
    public function predict(
        string $text,
        string $modelType = 'cnb_ig',
        string $ratio = '9-1'
    ) {
        return $this->client()
            ->post('/predict', [
                'text'       => $text,
                'model_type' => $modelType,
                'ratio'      => $ratio,
            ])
            ->throw()
            ->json();
    }
    public function compare(
        string $text,
        string $ratio = '9-1'
    ) {
        return $this->client()
            ->post('/compare', [
                'text'  => $text,
                'ratio' => $ratio,
            ])
            ->throw()
            ->json();
    }
    public function batchPredict(
        array $texts,
        string $modelType = 'cnb_ig',
        string $ratio = '9-1'
    ) {
        return $this->client()
            ->post('/predict/batch', [
                'texts'      => $texts,
                'model_type' => $modelType,
                'ratio'      => $ratio,
            ])
            ->throw()
            ->json();
    }
    public function evaluation()
    {
        return $this->client()
            ->get('/evaluation')
            ->throw()
            ->json();
    }
    public function analyzeFeatures(
        string $text,
        string $modelType = 'cnb_ig',
        string $ratio = '9-1',
        int $topK = 30
    ): array {
        return \Illuminate\Support\Facades\Http::baseUrl(
            config('services.fastapi.url')
        )
            ->timeout(
                (int) config('services.fastapi.timeout', 120)
            )
            ->connectTimeout(10)
            ->acceptJson()
            ->post('/features/analyze', [
                'text'       => $text,
                'model_type' => $modelType,
                'ratio'      => $ratio,
                'top_k'      => $topK,
            ])
            ->throw()
            ->json();
    }
}
