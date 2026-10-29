<?php

use App\Providers\AppServiceProvider;
use Laravel\Tinker\TinkerServiceProvider;
use Laravel\Sanctum\SanctumServiceProvider;

return [
    AppServiceProvider::class,
    TinkerServiceProvider::class,
    SanctumServiceProvider::class,
];
