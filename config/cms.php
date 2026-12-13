<?php

return [
    /*
    | Requests per minute. The public API limit is per client IP; set it higher when the
    | public site renders on a server that calls the API from a single address.
    | The admin API limit is per signed-in user.
    */
    'rate_limits' => [
        'public_api' => (int) env('PUBLIC_API_RATE_LIMIT', 600),
        'admin_api' => (int) env('ADMIN_API_RATE_LIMIT', 300),
        // View counter: per client IP and application.
        'application_views' => (int) env('APPLICATION_VIEWS_RATE_LIMIT', 30),
    ],
];
