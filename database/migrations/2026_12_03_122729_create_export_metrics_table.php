<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('export_metrics', function (Blueprint $table): void {
            $table->id();
            $table->string('theme_slug', 80);
            $table->string('layout_type', 40);
            $table->string('paper_size', 16);
            $table->date('exported_date');
            $table->unsignedBigInteger('export_count')->default(0);
            $table->timestamps();
            $table->unique(['theme_slug', 'layout_type', 'paper_size', 'exported_date'], 'export_metrics_daily_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_metrics');
    }
};
