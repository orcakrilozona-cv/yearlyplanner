<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HolidayPreset extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'region', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(HolidayPresetItem::class, 'preset_id');
    }

    public function scopeActive($query): void
    {
        $query->where('is_active', true);
    }
}
