<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prediction_histories', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch_id')
                ->nullable()
                ->index();
            $table->longText('original_text');
            $table->longText('processed_text')
                ->nullable();
            $table->string('algorithm', 10)
                ->index();
            $table->string('feature_selection', 10)
                ->index();
            $table->string('model_type', 30)
                ->index();
            $table->string('model_name');
            $table->string('model_file');
            $table->string('ratio', 5)
                ->index();
            $table->enum('prediction', [
                'positif',
                'negatif',
            ])->index();
            $table->json('probabilities')
                ->nullable();
            $table->json('decision_score')
                ->nullable();
            $table->json('classes')
                ->nullable();
            $table->enum('source', [
                'single',
                'comparison',
            ])->default('single');
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('prediction_histories');
    }
};
