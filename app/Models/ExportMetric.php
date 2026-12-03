<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExportMetric extends Model
{
    use HasFactory;

    protected $fillable = ['theme_slug', 'layout_type', 'paper_size', 'exported_date', 'export_count'];

    protected function casts(): array
    {
        return ['exported_date' => 'date', 'export_count' => 'integer'];
    }
}
