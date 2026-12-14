<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Http\Controllers\Reporting;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reporting\ReportFilterRequest;
use App\Models\Company;
use App\Models\ReportRun;
use App\Models\TrainingSession;
use App\Services\Integration\ModuleClient;
use App\Services\Internship\RecordAccess;
use App\Services\Reporting\ReportingService;
use App\Services\Reporting\ReportWorkGuard;
use App\Validation\ValidationException;
use Illuminate\Pagination\LengthAwarePaginator;

class ReportController extends Controller
{
    public function index(ReportFilterRequest $request, ReportingService $service, ModuleClient $client)
    {
        if (\App\Services\Reporting\StaffReportCatalogue::types($request->user())) {
            return app(StaffReportController::class)->index($request, $client);
        }
        $filters = $request->validated();
        $guard = new ReportWorkGuard($request->user(), ($filters['download'] ?? '') === 'csv');
        $applicationPreview = ($filters['type'] ?? null) === 'applications' && empty($filters['download']);
        $applicationPage = $applicationPreview ? $service->applicationPage($request->user(), $filters) : null;
        $data = $applicationPage ? ['type' => 'applications', 'rows' => $applicationPage->items()] : $service->rows($request->user(), $filters);
        if (($filters['download'] ?? null) === 'csv') {
            ReportRun::create(['user_id' => $request->user()->id, 'type' => $data['type'], 'filters' => $filters, 'row_count' => count($data['rows'])]);

            return response()->streamDownload(function () use ($data, $service, $guard): void {
                $stream = fopen('php://output', 'w');
                try {
                    if ($data['rows']) {
                        fputcsv($stream, array_keys($data['rows'][0]), ',', '"', '');
                    }
                    foreach ($data['rows'] as $row) {
                        fputcsv($stream, array_map($service->safeCsvCell(...), $row), ',', '"', '');
                    }
                } finally {
                    fclose($stream);
                    $guard->release();
                }
            }, 'internship-'.$data['type'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private']);
        }
        $summaries = [];
        $pagination = $applicationPage ?? new LengthAwarePaginator(
            array_slice($data['rows'], (($filters['page'] ?? 1) - 1) * 50, 50), count($data['rows']), 50,
            $filters['page'] ?? 1, ['path' => $request->url(), 'query' => $request->except('page')]);
        $rowCount = $pagination->total();
        $data['rows'] = $pagination->items();
        foreach (['placements', 'progress', 'evaluations'] as $module) {
            if (in_array($module, ['progress', 'evaluations'], true) && $request->user()->role === UserRole::Company) {
                continue;
            }
            try {
                $summaries[$module] = $client->get('/api/v1/reporting/'.$module.'-summary', $request->user(), 'reporting');
                if (! collect($summaries[$module])->every(fn ($value) => is_int($value) && $value >= 0)) {
                    $summaries[$module] = null;
                }
            } catch (ValidationException) {
                $summaries[$module] = null;
            }
        }

        $labels = [
            'placements' => ['title' => 'Applications and placements', 'items' => ['applications' => 'Applications received', 'placements' => 'Total placement records', 'completed' => 'Completed internships']],
            'progress' => ['title' => 'Logbooks and reports', 'items' => ['submitted' => 'Awaiting review', 'approved' => 'Approved submissions', 'corrections' => 'Corrections requested']],
            'evaluations' => ['title' => 'Supervisor assessments', 'items' => ['requested' => 'Assessment forms created', 'submitted' => 'Assessments submitted', 'overdue' => 'Assessments overdue']],
        ];
        $activityCharts = [];
        foreach ($summaries as $module => $summary) {
            $maximum = $summary ? max(1, ...array_values($summary)) : 1;
            $items = $summary === null ? null : [];
            foreach ($summary ?? [] as $label => $value) {
                $items[] = ['label' => $labels[$module]['items'][$label] ?? ucfirst($label), 'count' => $value,
                    'width' => round($value / $maximum * 100, 2)];
            }
            $activityCharts[] = ['module' => $module, 'title' => $labels[$module]['title'], 'items' => $items];
        }

        $reportTypes = ['applications' => 'Applications', 'placements' => 'Placements', 'progress' => 'Progress', 'evaluations' => 'Assessment results', 'opportunities' => 'Opportunities'];
        if ($request->user()->role === UserRole::Company) {
            unset($reportTypes['progress'], $reportTypes['evaluations']);
        }
        $statuses = ReportFilterRequest::statusOptions();
        $sessions = TrainingSession::query();

        return view('reports.index', $data + ['filters' => $filters, 'activityCharts' => $activityCharts, 'pagination' => $pagination, 'rowCount' => $rowCount,
            'reportTypes' => $reportTypes, 'reportStatuses' => $statuses,
            'sessions' => $sessions->pluck('name', 'id'),
            'companies' => Company::when($request->user()->role !== UserRole::Admin,
                fn ($q) => $q->whereIn('id', app(RecordAccess::class)->placements($request->user())->select('company_id')))->pluck('name', 'id')]);
    }
}
