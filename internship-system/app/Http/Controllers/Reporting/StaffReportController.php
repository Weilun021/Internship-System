<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Http\Controllers\Reporting;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reporting\ReportFilterRequest;
use App\Models\Company;
use App\Models\ReportRun;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\Integration\ModuleClient;
use App\Services\Internship\RecordAccess;
use App\Services\Reporting\ReportingService;
use App\Services\Reporting\StaffReportCatalogue;
use App\Services\Reporting\StaffReportService;
use App\Services\Reporting\ReportWorkGuard;
use App\Validation\ValidationException;
use Illuminate\Pagination\LengthAwarePaginator;

final class StaffReportController extends Controller
{
    public function index(ReportFilterRequest $request, ModuleClient $client)
    {
        $actor = $request->user();
        abort_unless(StaffReportCatalogue::types($actor), 403);
        $filters = $request->validated();
        $guard = new ReportWorkGuard($actor, ($filters['download'] ?? '') === 'csv');
        $report = app(StaffReportService::class)->build($actor, $filters);
        if (($filters['download'] ?? '') === 'csv') {
            $service = app(StaffReportService::class);
            $export = $service->prepareExport($report);
            ReportRun::create(['user_id' => $actor->id, 'type' => $report['type'], 'filters' => $filters, 'row_count' => $export['count']]);

            return response()->streamDownload(function () use ($report, $service, $export, $guard): void {
                $stream = fopen('php://output', 'w');
                try {
                    if ($export['count']) fputcsv($stream, array_keys($export['columns']), ',', '"', '');
                    foreach ($service->exportRows($report, $export['columns']) as $row) {
                        fputcsv($stream, array_map(app(ReportingService::class)->safeCsvCell(...), $row), ',', '"', '');
                    }
                } finally {
                    fclose($stream);
                    $guard->release();
                }
            }, 'internship-'.$report['type'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private']);
        }
        foreach ($report['tables'] as $index => &$table) {
            $pageName = $index === 0 ? 'page' : 'detail_page';
            $page = (int) ($filters[$pageName] ?? 1);
            $table['pagination'] = new LengthAwarePaginator(array_slice($table['rows'], ($page - 1) * 50, 50), count($table['rows']), 50, $page,
                ['path' => $request->url(), 'pageName' => $pageName, 'query' => $request->except($pageName, 'download')]);
            $table['rows'] = $table['pagination']->items();
        }
        unset($table);
        $sessions = TrainingSession::query();
        $companies = Company::query();
        if ($actor->role === UserRole::Supervisor) {
            $sessions->where(fn ($query) => $query->whereIn('id', $actor->supervisorAssignments()->select('training_session_id'))
                ->orWhereIn('id', $actor->supervisedPlacements()->select('training_session_id')));
            $companies->whereIn('id', app(RecordAccess::class)->placements($actor)->select('company_id'));
        }
        $activity = [];
        $expected = ['placements' => ['applications', 'placements', 'completed'], 'progress' => ['submitted', 'approved', 'corrections'],
            'evaluations' => ['requested', 'submitted', 'overdue']];
        foreach (['placements', 'progress', 'evaluations'] as $module) {
            try {
                $values = $client->get('/api/v1/reporting/'.$module.'-summary', $actor, 'reporting');
                $valid = ! array_diff($expected[$module], array_keys($values))
                    && collect($values)->every(fn ($value) => is_int($value) && $value >= 0);
                $activity[$module] = $valid ? array_intersect_key($values, array_flip($expected[$module])) : null;
            } catch (ValidationException) {
                $activity[$module] = null;
            }
        }

        return view('reports.staff', ['report' => $report, 'filters' => $filters, 'activity' => $activity,
            'reportTypes' => StaffReportCatalogue::types($actor), 'statuses' => StaffReportCatalogue::statuses($report['type']),
            'sessions' => $sessions->orderByDesc('starts_on')->pluck('name', 'id'), 'companies' => $companies->orderBy('name')->pluck('name', 'id'),
            'supervisors' => $actor->role === UserRole::Admin ? User::where('role', UserRole::Supervisor)->orderBy('name')->pluck('name', 'id') : collect()]);
    }
}
