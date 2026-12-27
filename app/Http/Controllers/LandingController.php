<?php

namespace App\Http\Controllers;

use App\Models\Sbu;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class LandingController extends Controller
{
    public function index(): View
    {
        // Pull live SBUs from DB once migrated, else gracefully fall back to config/bel.php
        $sbus = collect(config('bel.default_sbus', []));
        try {
            if (Schema::hasTable('sbus')) {
                $dbSbus = Sbu::query()
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->get(['code', 'name', 'description', 'is_name_editable']);
                if ($dbSbus->isNotEmpty()) {
                    $sbus = $dbSbus->map(fn (Sbu $s) => [
                        'code' => $s->code,
                        'name' => $s->name,
                        'description' => $s->description,
                        'is_name_editable' => $s->is_name_editable,
                    ]);
                }
            }
        } catch (Throwable) {
            // Safe fallback before migrations run
        }

        return view('landing.index', ['sbus' => $sbus]);
    }
}
