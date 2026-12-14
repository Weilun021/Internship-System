<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Services\Internship;

use App\Core\Storage;
use App\Models\User;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

class ResumeService
{
    public function __construct(private PrivateDocumentService $documents) {}

    public function store(User $student, array $data): Collection
    {
        $uploads = $data['documents'] ?? [$data['document']];
        $stored = [];
        try {
            foreach ($uploads as $index => $file) {
                $field = isset($data['documents']) ? 'documents.'.$index : 'document';
                $stored[] = [
                    'document_path' => $this->documents->store($file, $student->id, strtolower($file->getClientOriginalExtension()), $field),
                    'original_name' => PrivateDocumentService::originalName($file, 'Resume'),
                ];
            }

            return DB::transaction(fn () => $student->resumes()->createMany($stored));
        } catch (Throwable $error) {
            Storage::disk('local')->delete(array_column($stored, 'document_path'));

            throw $error;
        }
    }
}
