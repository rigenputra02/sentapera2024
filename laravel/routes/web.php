<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\ApiTestController;
use App\Http\Controllers\ComparisonController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\FeatureController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\PreprocessingController;
use App\Http\Controllers\SentimentController;
use Illuminate\Support\Facades\Route;

// Dashboard

Route::get('/', [
    DashboardController::class,
    'index',
])->name('dashboard');

// Dataset
Route::get('/dataset', [
    DatasetController::class,
    'index',
])->name('dataset');

Route::get('/dataset/export', [
    DatasetController::class,
    'export',
])->name('dataset.export');

// Preprocessing
Route::get('/preprocessing', [
    PreprocessingController::class,
    'index',
])->name('preprocessing');

Route::post('/preprocessing', [
    PreprocessingController::class,
    'process',
])->name('preprocessing.process');

// Analisis Sentimen
Route::get('/sentiment', [
    SentimentController::class,
    'index',
])->name('sentiment');

Route::post('/sentiment', [
    SentimentController::class,
    'process',
])->name('sentiment.process');

Route::post('/sentiment/from-preprocessing', [
    SentimentController::class,
    'fromPreprocessing',
])->name('sentiment.from-preprocessing');

// Feature Extraction and Selection

Route::get(
    '/features',
    [FeatureController::class, 'index']
)->name('features');

Route::post(
    '/features/analyze',
    [FeatureController::class, 'process']
)->name('features.process');

// Perbandingan Model
Route::get('/comparison', [
    ComparisonController::class,
    'index',
])->name('comparison');

Route::post('/comparison', [
    ComparisonController::class,
    'process',
])->name('comparison.process');

// Evaluasi Model
Route::get('/evaluation', [
    EvaluationController::class,
    'index',
])->name('evaluation');

Route::get('/evaluation/{model}/{ratio}', [
    EvaluationController::class,
    'show',
])->name('evaluation.show');

// Riwayat Prediksi
Route::get(
    '/history',
    [HistoryController::class, 'index']
)->name('history');

Route::get(
    '/history/export',
    [HistoryController::class, 'export']
)->name('history.export');

Route::get(
    '/history/{history}',
    [HistoryController::class, 'show']
)->whereNumber('history')->name('history.show');

Route::delete(
    '/history/{history}',
    [HistoryController::class, 'destroy']
)->whereNumber('history')->name('history.destroy');

// Tentang Penelitian
Route::get('/about', [
    AboutController::class,
    'index',
])->name('about');

Route::post(
    '/features/from-preprocessing',
    [FeatureController::class, 'fromPreprocessing']
)->name('features.from-preprocessing');

Route::post(
    '/sentiment/from-features',
    [SentimentController::class, 'fromFeatures']
)->name('sentiment.from-features');

// FastAPI Integration Testing
if (app()->environment('local')) {

    Route::prefix('test-api')->group(function () {

        Route::get('/', [
            ApiTestController::class,
            'index',
        ]);

        Route::get('/predict', [
            ApiTestController::class,
            'predict',
        ]);

        Route::get('/models', [
            ApiTestController::class,
            'models',
        ]);

        Route::get('/evaluation', [
            ApiTestController::class,
            'evaluation',
        ]);

    });

}
