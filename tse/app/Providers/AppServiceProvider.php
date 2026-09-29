<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        Request::macro('integer', function (string $key, int $default = 0): int {
            return (int) $this->input($key, $default);
        });

        // forçar URL https em produção atrás de proxy
        if (app()->environment('production')) {
            \URL::forceScheme('https');
        }
    }
}
