<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holiday_preset_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('preset_id')->constrained('holiday_presets')->cascadeOnDelete();
            $table->unsignedTinyInteger('month');
            $table->unsignedTinyInteger('day');
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('title', 160);
            $table->string('category_color', 7)->default('#e46d52');
            $table->timestamps();
            $table->index(['preset_id', 'month', 'day', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holiday_preset_items');
    }
};
