<?php

namespace App\Providers;

use App\Enums\BackOfficeRole;
use App\Models\ShopSetting;
use App\Models\User;
use App\Services\GuestOrderOwnership;
use App\Services\Reviews\OrderClaim;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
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
        \Illuminate\Support\Facades\Schema::defaultStringLength(191);
        if ($this->app->environment('local', 'testing') && config('dev.hot_file')) {
            Vite::useHotFile(config('dev.hot_file'));
        }

        // A Quick Tunnel presents one origin IP for guests from different tables.
        foreach (['self-order-history' => 180, 'self-order-submit' => 30, 'pickup-submit' => 20, 'pickup-status' => 60] as $name => $perMinute) {
            RateLimiter::for($name, static fn (Request $request): array => [
                Limit::perMinute($perMinute)->by('session:'.hash('sha256', $request->session()->getId())),
                Limit::perMinute($perMinute * 10)->by('all'),
            ]);
        }

        // Logging in starts a new QR history, including on a shared device.
        Event::listen(Login::class, static function (): void {
            GuestOrderOwnership::forget();
            session()->forget(OrderClaim::SESSION_KEY);
        });

        Gate::define('access-customer-account', fn (User $user) => $user->back_office_role === null && ! $user->isBackOfficeSuspended());
        Gate::define('access-back-office', fn (User $user) => $user->back_office_role !== null);
        Gate::define('access-shop', fn (User $user) => $user->back_office_role === BackOfficeRole::Shop);
        Gate::define('access-admin', fn (User $user) => $user->back_office_role === BackOfficeRole::Admin);
        Gate::define('access-employee', fn (User $user) => $user->back_office_role === BackOfficeRole::Employee);
        Gate::define('manage-shop-settings', fn (User $user) => $user->canAny(['access-shop', 'access-admin']));
        Gate::define('view-system-alerts', fn (User $user) => $user->canAny(['access-shop', 'access-admin']));

        View::composer([
            'back-office.change-password',
            'back-office.login',
            'back-office.settings.index',
            'back-office.tables.qr-dialog',
            'components.back-office-layout',
            'components.back-office-workspace',
            'components.payment-qr',
            'components.customer-masthead',
            'ordering.self-order',
            'ordering.table-context',
            'orders.compose',
        ], function (\Illuminate\View\View $view): void {
            $attributes = $this->app['request']->attributes;
            if (! $attributes->has(ShopSetting::class)) {
                $attributes->set(ShopSetting::class, ShopSetting::query()->find(ShopSetting::PROFILE_ID) ?? new ShopSetting);
            }

            $view->with('shopProfile', $attributes->get(ShopSetting::class));
        });
    }
}
