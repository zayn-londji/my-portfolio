<?php

return [
    /*
    |--------------------------------------------------------------------------
    | PDF Export Driver
    |--------------------------------------------------------------------------
    |
    | Supported drivers: "mpdf" (default, 100% PHP & Coolify-ready), "auto",
    | "gotenberg", "chromium", "print".
    |
    */
    'pdf_driver' => env('CV_PDF_DRIVER', 'mpdf'),

    'mpdf_temp_dir' => env('CV_MPDF_TEMP_DIR', storage_path('app/private/mpdf-temp')),

    'gotenberg_url' => env('CV_GOTENBERG_URL', ''),

    'chrome_binary' => env('CV_PDF_CHROME_BINARY', ''),

    'pdf_timeout' => (int) env('CV_PDF_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Default Member Quota
    |--------------------------------------------------------------------------
    */
    'default_member_max_resumes' => (int) env('CV_DEFAULT_MEMBER_MAX_RESUMES', 5),
];
