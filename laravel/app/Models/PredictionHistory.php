<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PredictionHistory extends Model
{
    protected $table = 'prediction_histories';

    protected $fillable = [
        'batch_id',
        'original_text',
        'processed_text',
        'algorithm',
        'feature_selection',
        'model_type',
        'model_name',
        'model_file',
        'ratio',
        'prediction',
        'probabilities',
        'decision_score',
        'classes',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'probabilities'  => 'array',
            'decision_score' => 'array',
            'classes'        => 'array',
        ];
    }
}
