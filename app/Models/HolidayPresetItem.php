<?php

declare(strict_types=1);

namespace App\Models;

use App\HolidayRuleType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HolidayPresetItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'preset_id', 'rule_type', 'month', 'day', 'weekday', 'occurrence', 'offset_days', 'year', 'title', 'category_color',
    ];

    protected function casts(): array
    {
        return [
            'rule_type' => HolidayRuleType::class,
            'month' => 'integer',
            'day' => 'integer',
            'weekday' => 'integer',
            'occurrence' => 'integer',
            'offset_days' => 'integer',
            'year' => 'integer',
        ];
    }

    public function preset(): BelongsTo
    {
        return $this->belongsTo(HolidayPreset::class, 'preset_id');
    }
}
