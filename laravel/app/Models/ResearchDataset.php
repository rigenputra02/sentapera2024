<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResearchDataset extends Model
{
    protected $table = 'research_datasets';

    protected $fillable = [
        'text',
        'processed_text',
        'label',
    ];
}
