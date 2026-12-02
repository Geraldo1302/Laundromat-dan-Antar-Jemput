<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\User;
use App\Policies\OrderPolicy;
use App\Policies\UserPolicy;
use App\Services\SettingService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // MODUL III: pengaturan sistem dibaca sekali per request.
        $this->app->singleton(SettingService::class);
    }

    public function boot(): void
    {
        // MODUL II: deteksi N+1 query & atribut tak dikenal saat pengembangan.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventAccessingMissingAttributes(! $this->app->isProduction());

        // MODUL VI: paksa HTTPS di production (di belakang proxy/load balancer).
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Aturan password default untuk seluruh aplikasi.
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(8)->letters()->mixedCase()->numbers()->uncompromised()
            : Password::min(8)->letters()->numbers());

        // MODUL I: direktif Blade @rupiah($angka) -> "Rp 12.500"
        Blade::directive('rupiah', fn (string $expression) => "<?php echo 'Rp '.number_format((int) ({$expression}), 0, ',', '.'); ?>");

        // MODUL VI: otorisasi.
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::define('access-admin', fn (User $u) => $u->isAdmin());
        Gate::define('access-staff', fn (User $u) => $u->isStaff() || $u->isAdmin());
        Gate::define('access-courier', fn (User $u) => $u->isCourier());

        // MODUL VI: rate limiting (anti brute-force & scraping).
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()));
        RateLimiter::for('register', fn (Request $r) => Limit::perHour(10)->by($r->ip()));
        RateLimiter::for('track', fn (Request $r) => Limit::perMinute(20)->by($r->ip()));
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));
    }
}
