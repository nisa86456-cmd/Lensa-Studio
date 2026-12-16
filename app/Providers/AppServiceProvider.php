<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Format Rupiah tanpa desimal, contoh: Rp 1.250.000.
        Blade::directive('money', function (string $expression): string {
            return "<?php echo 'Rp '.number_format((int) ({$expression}), 0, ',', '.'); ?>";
        });

        RateLimiter::for('password-reset', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->string('email').'|'.$request->ip());
        });
    }
}
