<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Login attempts per minute
    |--------------------------------------------------------------------------
    |
    | Brute-force protection for the password step (AUTH-23). The end-to-end
    | suite signs in several times within a minute against its own database
    | (tests/e2e/support/env.ts), so it raises this value; every other
    | environment keeps the default.
    |
    */

    'attempts_per_minute' => env('LOGIN_ATTEMPTS_PER_MINUTE', 5),

];
