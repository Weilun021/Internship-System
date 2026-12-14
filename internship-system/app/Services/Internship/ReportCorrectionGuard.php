<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Services\Internship;

use App\Core\Storage;
use App\Models\ProgressSubmission;
use App\Support\WorkflowRules;
use Illuminate\Support\Collection;

final class ReportCorrectionGuard
{
    public static function assertChanged(ProgressSubmission $submission, ?Collection $files = null): void
    {
        $version = $submission->versions()->latest('revision')->first();
        if (! $version || $version->reviews()->latest('id')->value('decision') !== 'changes_requested') {
            return;
        }

        if ($files !== null) {
            $previous = $version->attachments->map(fn ($file) => [$file->report_section, $file->document_path])->all();
            $current = $files->map(fn ($file) => [$file->report_section, $file->document_path])->all();
        } else {
            $previous = [[$submission->report_category, $version->document_path]];
            $current = [[$submission->report_category, $submission->document_path]];
        }

        WorkflowRules::check(self::fingerprints($previous) !== self::fingerprints($current),
            'Your report files have not changed. Update, add or remove a file before resubmitting. Renaming a file does not count as a correction.',
            'submission');
    }

    private static function fingerprints(array $files): array
    {
        $disk = Storage::disk('local');
        $fingerprints = [];
        foreach ($files as [$section, $path]) {
            WorkflowRules::check(is_string($path) && $disk->exists($path),
                'A report file needed to check your corrections is unavailable. Contact support.', 'submission');
            $hash = hash_file('sha256', $disk->path($path));
            WorkflowRules::check($hash !== false,
                'Your report files could not be checked. Try again or contact support.', 'submission');
            $fingerprints[] = $section.':'.$hash;
        }
        sort($fingerprints, SORT_STRING);

        return $fingerprints;
    }
}
