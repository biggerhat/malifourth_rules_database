<?php

return [
    /*
     * When true the Content-Security-Policy header is enforced; otherwise it is sent as
     * Content-Security-Policy-Report-Only (violations show in the browser console but nothing breaks).
     * Flip this in .env after a clean run: CSP_ENFORCE=true, then `php artisan config:cache`.
     */
    'csp_enforce' => (bool) env('CSP_ENFORCE', false),
];
