<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('holiday_preset_items', function (Blueprint $table): void {
            $table->unsignedTinyInteger('month')->nullable()->change();
            $table->unsignedTinyInteger('day')->nullable()->change();
            $table->string('rule_type', 32)->default('fixed')->after('preset_id');
            $table->unsignedTinyInteger('weekday')->nullable()->after('day');
            $table->smallInteger('occurrence')->nullable()->after('weekday');
            $table->smallInteger('offset_days')->nullable()->after('occurrence');
            $table->index(['preset_id', 'rule_type', 'year'], 'holiday_items_resolution_index');
        });
    }

    public function down(): void
    {
        if (DB::table('holiday_preset_items')->where('rule_type', '!=', 'fixed')->exists()) {
            throw new RuntimeException('Cannot roll back holiday rule metadata while non-fixed holiday rules exist.');
        }

        Schema::table('holiday_preset_items', function (Blueprint $table): void {
            $table->dropIndex('holiday_items_resolution_index');
            $table->dropColumn(['rule_type', 'weekday', 'occurrence', 'offset_days']);
            $table->unsignedTinyInteger('month')->nullable(false)->change();
            $table->unsignedTinyInteger('day')->nullable(false)->change();
        });
    }
};
