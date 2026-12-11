<?php

namespace App\Providers;

use App\Models\EppOperacion;
use App\Models\NotificationUserSetting;
use App\Modules\Epps\Policies\EppOperationPolicy;
use App\Modules\Notificaciones\Services\NotificationInboxService;
use App\Support\Rbac\PermissionMatrix;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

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
        Gate::policy(EppOperacion::class, EppOperationPolicy::class);

        Blade::if('allowed', function (string $module, string $action = 'ver'): bool {
            return PermissionMatrix::allows(session('user.permissions', []), $module, $action);
        });

        Blade::if('allowedDirect', function (string $module, string $action = 'ver'): bool {
            return PermissionMatrix::allowsDirect(session('user.permissions', []), $module, $action);
        });

        if (app()->runningInConsole()) {
            return;
        }

        View::composer('partials.header', function ($view): void {
            $userId = (string) session('user.id', '');
            $schemaReady = Schema::hasTable('notification_recipients') && Schema::hasTable('notification_events');
            $notificationsAllowed = $this->notificationsAllowedForUser($userId);

            if ($userId === '' || ! $schemaReady || ! $notificationsAllowed) {
                $view->with('notificationsEnabled', false);
                $view->with('headerUnreadCount', 0);
                $view->with('headerNotifications', collect());

                return;
            }

            try {
                $inbox = app(NotificationInboxService::class);
                $snapshot = $inbox->headerSnapshot($userId, 20);
                $view->with('notificationsEnabled', true);
                $view->with('headerUnreadCount', $snapshot['count']);
                $view->with('headerNotifications', $snapshot['items']);
            } catch (Throwable) {
                $view->with('notificationsEnabled', true);
                $view->with('headerUnreadCount', 0);
                $view->with('headerNotifications', collect());
            }
        });
    }

    private function notificationsAllowedForUser(string $userId): bool
    {
        if ($userId === '' || ! PermissionMatrix::allowsDirect(session('user.permissions', []), 'notificaciones', 'ver')) {
            return false;
        }

        if (! Schema::hasTable('notification_user_settings')) {
            return PermissionMatrix::allows(session('user.permissions', []), 'notificaciones', 'ver');
        }

        try {
            $setting = NotificationUserSetting::query()
                ->where('usuario_id', $userId)
                ->first();
        } catch (Throwable) {
            return PermissionMatrix::allows(session('user.permissions', []), 'notificaciones', 'ver');
        }

        if (! $setting) {
            return PermissionMatrix::allows(session('user.permissions', []), 'notificaciones', 'ver');
        }

        return (bool) $setting->in_app_enabled
            && (! $setting->muted_until || now()->gte($setting->muted_until));
    }
}
