<?php

return [
    'export' => [
        'max_payload_bytes' => (int) env('PDF_EXPORT_MAX_BYTES', 2 * 1024 * 1024),
        'max_concurrent_renders' => (int) env('PDF_EXPORT_MAX_CONCURRENT', 2),
        'lock_seconds' => (int) env('PDF_EXPORT_LOCK_SECONDS', 120),
        'temp_dir' => env('PDF_EXPORT_TEMP_DIR', storage_path('app/private/mpdf')),
    ],
];
