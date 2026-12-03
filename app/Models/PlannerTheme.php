<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlannerTheme extends Model
{
    use HasFactory;

    protected $fillable = ['slug', 'name', 'description', 'preview_badge_color', 'css_variables', 'is_active'];

    protected function casts(): array
    {
        return ['css_variables' => 'array', 'is_active' => 'boolean'];
    }

    public function scopeActive($query): void
    {
        $query->where('is_active', true);
    }

    public function exportMetrics(): HasMany
    {
        return $this->hasMany(ExportMetric::class, 'theme_slug', 'slug');
    }
}
