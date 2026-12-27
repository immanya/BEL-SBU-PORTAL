<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class FoundationController extends Controller
{
    /**
     * Module 1 temporary home / design system verification page.
     * Note: Module 2 replaces the `/` route with the full corporate Landing Page,
     * while `/design-system` remains available for UI reference.
     */
    public function designSystem(): View
    {
        $assets = $this->checkOfflineAssets();
        $dbConnected = $this->checkDatabase()['connected'];

        return view('foundation.index', [
            'assets' => $assets,
            'dbConnected' => $dbConnected,
            'phpVersion' => PHP_VERSION,
            'laravelVersion' => app()->version(),
        ]);
    }

    /**
     * Local environment & offline-asset readiness endpoint (JSON).
     */
    public function health(): JsonResponse
    {
        $db = $this->checkDatabase();
        $assets = $this->checkOfflineAssets();
        $allAssetsPresent = ! in_array(false, $assets, true);
        $minPhp = (string) config('bel.runtime.php_min_version', '8.3.0');
        $phpCompatible = version_compare(PHP_VERSION, $minPhp, '>=');

        $isPrivilegedViewer = in_array(request()->ip(), ['127.0.0.1', '::1'], true)
            || (bool) request()->user()?->hasRole('super_admin');

        if (! $isPrivilegedViewer) {
            return response()->json([
                'status' => ($db['connected'] && $allAssetsPresent && $phpCompatible) ? 'ok' : 'degraded',
                'portal' => config('bel.portal_name'),
                'offline_mode' => true,
                'database' => ['connected' => $db['connected']],
            ]);
        }

        return response()->json([
            'status' => ($db['connected'] && $allAssetsPresent && $phpCompatible) ? 'ok' : 'degraded',
            'portal' => config('bel.portal_name'),
            'offline_mode' => true,
            'php_version' => PHP_VERSION,
            'php_min_required' => $minPhp,
            'php_compatible' => $phpCompatible,
            'laravel_version' => app()->version(),
            'timezone' => config('app.timezone'),
            'session_lifetime_minutes' => config('session.lifetime'),
            'polling_counts_as_activity' => false,
            'polling_interval_seconds' => config('bel.polling.interval_seconds'),
            'task_timer_table' => config('bel.task_timer.table'),
            'task_timer_server_recorded' => config('bel.task_timer.server_recorded_only'),
            'database' => $db,
            'vendor_assets_present' => $allAssetsPresent,
            'vendor_assets' => $assets,
        ]);
    }

    private function checkDatabase(): array
    {
        try {
            DB::connection()->getPdo();

            return [
                'connected' => true,
                'driver' => config('database.default'),
            ];
        } catch (Throwable $e) {
            return [
                'connected' => false,
                'driver' => config('database.default'),
                'error' => 'Database connection failed. Check .env and ensure MySQL/SQLite is running.',
            ];
        }
    }

    private function checkOfflineAssets(): array
    {
        $results = [];
        foreach (config('bel.vendor_assets', []) as $relativePath) {
            $results[$relativePath] = is_file(public_path($relativePath));
        }

        return $results;
    }
}
