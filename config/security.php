<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Admin Login Security Alerts
    |--------------------------------------------------------------------------
    | Send an immediate email alert on every successful admin login and when
    | repeated failed login attempts target an admin account.
    */
    'admin_login_alerts' => (bool) env('SECURITY_ADMIN_LOGIN_ALERTS', true),
    'admin_alert_email' => env('SECURITY_ADMIN_ALERT_EMAIL'),
    'admin_failed_alert_thresholds' => [3, 10],

    /*
    |--------------------------------------------------------------------------
    | Content Security Policy (CSP)
    |--------------------------------------------------------------------------
    | Supported modes: "report-only", "enforce", "off".
    | Start with "report-only" to observe potential violations before enforcing.
    */
    'csp_mode' => env('SECURITY_CSP_MODE', 'report-only'),
    'csp_report_uri' => '/api/csp-report',
];
