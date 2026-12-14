<?php
// Read-only presentation snapshot. This helper never starts a browser session.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$mode = $argv[1] ?? '';
$recordId = $argv[2] ?? '';
if (! in_array($mode, ['evaluation', 'confirmation'], true) || ! ctype_digit($recordId) || (int) $recordId < 1) {
    fwrite(STDERR, "Usage: php inspect_demo_record.php evaluation|confirmation RECORD_ID [APP_FOLDER]\n"); exit(1);
}
$root = realpath($argv[3] ?? dirname(__DIR__, 2).'/internship-system');
if (! $root || ! is_file($root.'/bootstrap/app.php')) { fwrite(STDERR, "Application folder missing.\n"); exit(1); }
try {
    require $root.'/bootstrap/app.php';
    if (! app()->environment(['local', 'testing'])) throw new RuntimeException('A local/testing environment is required.');
    if ($mode === 'evaluation') {
        $row = App\Models\InternshipEvaluation::findOrFail((int) $recordId);
        $student = $row->placement->student;
        if (! str_ends_with(strtolower($student->email), '@example.test')) throw new RuntimeException('Use a synthetic @example.test Student record.');
        $output = ['evaluation_id' => $row->id, 'status' => $row->status,
            'scores' => $row->scores, 'feedback' => $row->feedback,
            'criterion_comments' => $row->criterion_comments,
            'revision_count' => $row->revisions()->count()];
    } else {
        $row = App\Models\InternshipApplication::findOrFail((int) $recordId);
        if (! str_ends_with(strtolower($row->student->email), '@example.test')) throw new RuntimeException('Use a synthetic @example.test Student record.');
        $output = ['application_id' => $row->id, 'student_id' => $row->student_id,
            'placement_count_for_application' => App\Models\InternshipPlacement::where('internship_application_id', $row->id)->count(),
            'confirmation_event_count' => App\Models\WorkflowEvent::where('internship_application_id', $row->id)->where('action', 'placement_confirmed')->count(),
            'student_placements' => App\Models\InternshipPlacement::where('student_id', $row->student_id)
                ->get(['id', 'internship_application_id', 'training_session_id', 'starts_on', 'ends_on', 'lifecycle_status'])->toArray()];
    }
    echo json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Snapshot unavailable. Check the local database, synthetic record ID and application folder.\n"); exit(1);
}
