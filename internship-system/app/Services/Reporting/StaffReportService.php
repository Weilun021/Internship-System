<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Services\Reporting;

use App\Models\User;
use App\Support\WorkflowRules;

final class StaffReportService
{
    public function build(User $actor, array $filters): array
    {
        $type = $filters['type'] ?? array_key_first(StaffReportCatalogue::types($actor));
        abort_unless(isset(StaffReportCatalogue::types($actor)[$type]), 403);
        $data = new StaffReportData($actor, $filters);
        $admin = app(AdminReportBuilder::class);
        $supervisor = app(SupervisorReportBuilder::class);
        $report = match ($type) {
            'programme_overview' => $admin->overview($data), 'student_applications' => $admin->applications($data),
            'company_placements' => $admin->companies($data), 'student_supervision' => $admin->supervision($data),
            'programme_performance' => $admin->performance($data), 'assigned_students' => $supervisor->assigned($data),
            'weekly_submissions' => $supervisor->submissions($data), 'student_evaluations' => $supervisor->evaluations($data),
            'internship_completion' => $supervisor->completion($data),
        };
        $report += ['type' => $type, 'title' => StaffReportCatalogue::types($actor)[$type]];

        return $report;
    }

    public function export(array $report): array
    {
        $export = $this->prepareExport($report);

        return iterator_to_array($this->exportRows($report, $export['columns']), false);
    }

    public function prepareExport(array $report): array
    {
        $count = 0;
        $columns = [];
        $budget = new ReportBudget;
        foreach ($this->rawExportRows($report) as $row) {
            WorkflowRules::check(++$count <= ReportBudget::MAX_RECORDS,
                'Choose a cohort or narrow the filters to export at most 5,000 report rows.');
            $budget->acceptValues($row);
            $columns += array_fill_keys(array_keys($row), '');
        }

        return ['count' => $count, 'columns' => $columns];
    }

    public function exportRows(array $report, array $columns): \Generator
    {
        foreach ($this->rawExportRows($report) as $row) yield array_replace($columns, $row);
    }

    private function rawExportRows(array $report): \Generator
    {
        foreach ($report['metrics'] as $metric) {
            yield ['Section' => 'Summary', 'Metric' => $metric['label'], 'Value' => $metric['value'] ?? 'Not available', 'Definition' => $metric['hint']];
        }
        foreach ($report['charts'] as $chart) {
            foreach ($chart['items'] as $item) {
                yield ['Section' => $chart['title'], 'Metric' => $item['label'], 'Value' => $item['value'], 'Definition' => $chart['note']];
            }
        }
        foreach ($report['tables'] as $table) {
            foreach ($table['rows'] as $row) yield ['Section' => $table['title']] + $row;
        }
    }
}
