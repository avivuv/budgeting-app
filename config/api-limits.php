<?php

return [

    /*
    |--------------------------------------------------------------------------
    | REST API requests per minute
    |--------------------------------------------------------------------------
    |
    | Per token, or per user for the SPA session (docs/13-rest-api.md, ERR-07).
    | The end-to-end suite runs many SPA flows as the same user within a
    | minute against its own database (tests/e2e/support/env.ts), so it raises
    | this value; every other environment keeps the default.
    |
    */

    'requests_per_minute' => env('API_REQUESTS_PER_MINUTE', 60),

];
