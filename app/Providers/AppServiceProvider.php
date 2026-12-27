<?php

namespace App\Providers;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Schema;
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
        try {
            if (Schema::hasTable('system_settings')) {
                config([
                    'bel.security.max_failed_login_attempts' => SystemSetting::getValue('max_failed_login_attempts', config('bel.security.max_failed_login_attempts')),
                    'bel.security.lockout_minutes' => SystemSetting::getValue('lockout_minutes', config('bel.security.lockout_minutes')),
                    'bel.security.session_timeout_minutes' => SystemSetting::getValue('session_timeout_minutes', config('bel.security.session_timeout_minutes')),
                    'bel.security.password_min_length' => SystemSetting::getValue('password_min_length', config('bel.security.password_min_length')),
                    'bel.uploads.max_size_kb' => SystemSetting::getValue('max_upload_kb', config('bel.uploads.max_size_kb')),
                    'bel.polling.interval_seconds' => SystemSetting::getValue('polling_interval_seconds', config('bel.polling.interval_seconds')),
                    'bel.task_timer.max_single_session_hours' => SystemSetting::getValue('max_single_timer_hours', config('bel.task_timer.max_single_session_hours')),
                ]);
            }
        } catch (\Throwable) {
            // Safe before migrations run
        }
    }
}
