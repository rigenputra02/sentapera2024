<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_datasets', function (Blueprint $table) {

            $table->id();
            $table->longText('text');
            $table->longText('processed_text')->nullable();
            $table->enum('label', [
                'positif',
                'negatif',
            ])->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_datasets');
    }
};
