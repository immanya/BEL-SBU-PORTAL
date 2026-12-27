# BEL SBU Project Management Portal — Module 15: Testing & Offline Deployment Manual (PHP 8.4 + Laravel 13)

## 1. Prerequisites
- **PHP 8.4** (minimum **PHP 8.3** — **PHP 8.2 is NOT supported by Laravel 13**)
- **Apache 2.4** + **MySQL / MariaDB** (e.g., Laragon with PHP 8.4, or XAMPP with PHP upgraded to 8.4)
- **Composer** linked to your PHP 8.4 `php.exe`
- PHP extensions enabled in `php.ini`: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `intl`, `zip`, `curl`

## 2. Scaffold Laravel 13 & Apply Project Overlay
```powershell
cd C:\Users\DELL\.gemini\antigravity\scratch\bel-module1-overlay
.\INSTALL_MODULE1.ps1 -TargetDir "C:\xampp\htdocs\bel-sbu-portal"
```
Create the database in MySQL/MariaDB:
```sql
CREATE DATABASE bel_sbu_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
Update `.env`:
```env
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=Asia/Kolkata
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bel_sbu_portal
DB_USERNAME=bel_app_user
DB_PASSWORD=CHANGE_ME_STRONG_PASSWORD
SESSION_DRIVER=database
SESSION_LIFETIME=30
SESSION_EXPIRE_ON_CLOSE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
```

## 3. Required Middleware Aliases (`bootstrap/app.php`)
```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'role' => \App\Http\Middleware\CheckRole::class,
        'account.active' => \App\Http\Middleware\EnsureAccountActive::class,
        'session.timeout' => \App\Http\Middleware\CheckSessionTimeout::class,
        'password.changed' => \App\Http\Middleware\EnsurePasswordChanged::class,
    ]);
})
```

## 4. Load Live `system_settings` Overrides (`app/Providers/AppServiceProvider.php`)
```php
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Schema;

public function boot(): void
{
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
}
```

## 5. Migrate, Seed & Run Automated Security Test Suite
```powershell
cd C:\xampp\htdocs\bel-sbu-portal
php artisan key:generate
php artisan migrate --seed
php artisan test --filter=BelSecurityTest
php artisan bel:notify-due-tasks
```
> Disable/remove `DemoAdminSeeder` before real intranet go-live and create production Super Admin accounts with unique strong passwords!

## 6. Apache LAN VirtualHost (`httpd-vhosts.conf`)
```apache
<VirtualHost *:80>
    ServerName bel-portal.local
    DocumentRoot "C:/xampp/htdocs/bel-sbu-portal/public"
    <Directory "C:/xampp/htdocs/bel-sbu-portal/public">
        AllowOverride All
        Require ip 10.0.0.0/8 192.168.0.0/16
    </Directory>
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set X-Content-Type-Options "nosniff"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"
</VirtualHost>
```
> Keep `.env` and `storage/app/private/bel_vault/` outside `DocumentRoot` (`public/`).

## 7. Database Least-Privilege Hardening (Production MySQL)
```sql
GRANT SELECT, INSERT, UPDATE, DELETE ON bel_sbu_portal.* TO 'bel_app_user'@'localhost';
REVOKE UPDATE, DELETE ON bel_sbu_portal.audit_logs FROM 'bel_app_user'@'localhost';
FLUSH PRIVILEGES;
```

## 8. Daily Backup, Restore & Windows Task Scheduler
```powershell
# Daily Backup
mysqldump -u root --single-transaction bel_sbu_portal > "C:\bel-backups\bel_portal_%DATE%.sql"

# Restore
mysql -u root bel_sbu_portal < "C:\bel-backups\bel_portal_YYYY-MM-DD.sql"

# Windows Task Scheduler daily command for due-in-2-days notifications:
php C:\xampp\htdocs\bel-sbu-portal\artisan bel:notify-due-tasks
```

## 9. Offline Asset Verification (Disconnected Test)
1. Disable Wi-Fi / unplug Ethernet.
2. Confirm `/health` returns `"vendor_assets_present": true` and `"polling_counts_as_activity": false`.
3. Open DevTools Network tab — verify zero failed external DNS/CDN requests.
4. Note: Restrict `/health` detailed version output before production LAN rollout.
