<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\VoltServiceProvider;
use Mews\Captcha\CaptchaServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    VoltServiceProvider::class,
    CaptchaServiceProvider::class,
];
