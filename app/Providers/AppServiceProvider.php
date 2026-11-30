<?php

namespace App\Providers;

use App\Models\AppNotification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Policies\ShipmentExceptionPolicy;
use App\Policies\ShipmentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::policy(Shipment::class, ShipmentPolicy::class);
        Gate::policy(ShipmentException::class, ShipmentExceptionPolicy::class);

        View::composer('layouts.app', function ($view): void {
            $unreadCount = 0;
            $recentNotifications = collect();

            if (auth()->check()) {
                $unreadCount = AppNotification::query()
                    ->where('user_id', auth()->id())
                    ->whereNull('read_at')
                    ->count();

                $recentNotifications = AppNotification::query()
                    ->where('user_id', auth()->id())
                    ->latest()
                    ->limit(5)
                    ->get();
            }

            $view->with([
                'unreadNotificationCount' => $unreadCount,
                'recentNotifications' => $recentNotifications,
            ]);
        });
    }
}
