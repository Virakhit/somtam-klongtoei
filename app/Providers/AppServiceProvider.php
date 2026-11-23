<?php

namespace App\Providers;

use App\Enums\BackOfficeRole;
use App\Models\ShopSetting;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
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
        Gate::define('access-shop', fn (User $user) => $user->back_office_role === BackOfficeRole::Shop);
        Gate::define('access-admin', fn (User $user) => $user->back_office_role === BackOfficeRole::Admin);
        Gate::define('access-employee', fn (User $user) => $user->back_office_role === BackOfficeRole::Employee);
        Gate::define('manage-shop-settings', fn (User $user) => $user->canAny(['access-shop', 'access-admin']));

        View::composer([
            'back-office.change-password',
            'back-office.login',
            'back-office.settings.index',
            'back-office.tables.qr-dialog',
            'components.back-office-layout',
            'components.back-office-workspace',
            'components.payment-qr',
            'ordering.payments.show',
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
