<?php

declare(strict_types=1);

namespace App\Contracts;

use Illuminate\Http\Response;

interface PlannerPdfService
{
    /**
     * Render a validated planner payload directly to a downloadable response.
     *
     * @param  array<string, mixed>  $payload
     */
    public function download(array $payload): Response;
}
