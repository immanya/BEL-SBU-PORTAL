<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\CsvImportExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function __construct(private readonly CsvImportExportService $csv) {}

    public function index(Request $request): View
    {
        $query = $this->scopedQuery($request);
        $eventTypes = AuditLog::query()
            ->when(! $request->user()->hasRole('super_admin'), fn ($q) => $q->where('sbu_id', $request->user()->sbu_id))
            ->distinct()->orderBy('event_type')->pluck('event_type');

        return view('audit-logs.index', [
            'logs' => $query->paginate(25)->withQueryString(),
            'eventTypes' => $eventTypes,
        ]);
    }

    public function apiIndex(Request $request): JsonResponse
    {
        return response()->json($this->scopedQuery($request)->paginate(25));
    }

    public function export(Request $request): StreamedResponse
    {
        $logs = $this->scopedQuery($request)->limit(5000)->get();

        return $this->csv->streamCsv(
            'bel-audit-logs.csv',
            ['ID', 'Timestamp', 'Actor Employee ID', 'Event Type', 'Description', 'IP Address'],
            $logs->map(fn (AuditLog $a) => [
                $a->id,
                $a->created_at?->toDateTimeString(),
                $a->actor?->employee_id ?? 'system',
                $a->event_type,
                $a->description,
                $a->ip_address,
            ])
        );
    }

    private function scopedQuery(Request $request): Builder
    {
        $user = $request->user();
        $query = AuditLog::with(['actor:id,employee_id,name', 'sbu:id,name'])->latest('created_at');

        // Strict SBU boundary: non-Super-Admins never see other SBUs' or global admin logs
        if (! $user->hasRole('super_admin')) {
            $query->where('sbu_id', $user->sbu_id);
        }
        if ($request->filled('event_type')) {
            $query->where('event_type', $request->string('event_type')->toString());
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->string('date_from')->toString());
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->string('date_to')->toString());
        }
        if ($request->filled('q')) {
            $q = $request->string('q')->trim()->toString();
            $query->where(fn (Builder $s) => $s
                ->where('description', 'like', "%{$q}%")
                ->orWhere('event_type', 'like', "%{$q}%")
                ->orWhere('ip_address', 'like', "%{$q}%"));
        }

        return $query;
    }
}
