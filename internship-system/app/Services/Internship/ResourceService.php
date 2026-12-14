<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Services\Internship;

use App\Core\Storage;
use App\Enums\UserRole;
use App\Http\UploadedFile;
use App\Models\StudentResource;
use App\Models\StudentResourceFile;
use App\Models\SupervisorAssignment;
use App\Models\TrainingSession;
use App\Models\User;
use App\Support\WorkflowRules;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Throwable;

class ResourceService
{
    public function visible(User $user): Builder
    {
        abort_unless(in_array($user->role, [UserRole::Admin, UserRole::Student, UserRole::Supervisor], true), 403);
        $query = StudentResource::with('session');
        if ($user->role === UserRole::Admin) {
            return $query;
        }

        $sessionIds = $user->role === UserRole::Student && $user->training_session_id
            ? [$user->training_session_id]
            : SupervisorAssignment::where($user->role === UserRole::Student ? 'student_id' : 'supervisor_id', $user->id)
                ->pluck('training_session_id')->all();

        return $query->where(fn ($query) => $query->whereNull('faculty')->orWhere('faculty', $user->faculty?->value))
            ->where(fn ($query) => $query->whereNull('training_session_id')->orWhereIn('training_session_id', $sessionIds));
    }

    public function store(User $admin, array $data): void
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        WorkflowRules::check(array_key_exists($data['category'] ?? '', StudentResource::CATEGORIES),
            'Choose one of the seven resource categories.', 'category');
        if ($data['training_session_id'] ?? null) {
            WorkflowRules::writable(TrainingSession::findOrFail($data['training_session_id']));
        }
        $uploads = $data['documents'] ?? [$data['document']];
        $stored = [];
        try {
            foreach ($uploads as $index => $file) {
                $stored[] = $this->storeFile($file, isset($data['documents']) ? 'documents.'.$index : 'document');
            }

            DB::transaction(function () use ($admin, $data, $stored): void {
                if (isset($data['training_session_id'])) {
                    WorkflowRules::writable(TrainingSession::findOrFail($data['training_session_id']));
                }
                $resource = StudentResource::create(collect($data)->only(['title', 'description', 'category', 'faculty', 'training_session_id'])->all()
                    + ['uploaded_by' => $admin->id] + $stored[0]);
                $resource->files()->createMany(array_slice($stored, 1));
            });
        } catch (Throwable $error) {
            foreach ($stored as $file) {
                Storage::disk('local')->delete($file['document_path']);
            }
            throw $error;
        }
    }

    private function storeFile(UploadedFile $file, string $field): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $valid = $extension === 'pdf' && $file->getMimeType() === 'application/pdf'
            && file_get_contents($file->getRealPath(), false, null, 0, 5) === '%PDF-';
        if ($extension === 'docx') {
            $valid = PrivateDocumentService::isValidWordDocument($file);
        }
        WorkflowRules::check($valid && $file->getSize() <= 10 * 1024 * 1024, 'Upload a PDF or standard DOCX up to 10 MB.', $field);
        $path = $file->storeAs('student-resources', Str::uuid().'.'.$extension, 'local');
        WorkflowRules::check(is_string($path) && $path !== '', 'The resource could not be saved.', $field);

        return [
            'document_path' => $path, 'extension' => $extension,
            'original_name' => PrivateDocumentService::originalName($file, 'Resource'),
        ];
    }

    public function preview(User $user, StudentResource $resource, ?StudentResourceFile $file = null)
    {
        [, $extension, $fileName] = $this->authorizedFile($user, $resource, $file);
        abort_unless($extension === 'pdf', 404);

        $downloadRoute = $file
            ? route('resources.files.download', [$resource, $file])
            : route('resources.download', $resource);

        return PrivateDocumentService::viewer(
            $fileName,
            $downloadRoute,
            route($user->role === UserRole::Admin ? 'templates.index' : 'resources.index')
        );
    }

    public function download(User $user, StudentResource $resource, bool $preview = false, ?StudentResourceFile $file = null)
    {
        [$path, $extension, $fileName] = $this->authorizedFile($user, $resource, $file);

        if ($preview && $extension === 'pdf') {
            return PrivateDocumentService::inlinePdf($path, $fileName);
        }

        $downloadName = PrivateDocumentService::downloadName($fileName, 'resource-'.$resource->id.'.'.$extension);

        return Storage::disk('local')->download($path, $downloadName, [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "sandbox; default-src 'none'",
        ]);
    }

    private function authorizedFile(User $user, StudentResource $resource, ?StudentResourceFile $file): array
    {
        abort_unless($this->visible($user)->whereKey($resource->id)->exists(), 403);
        abort_if($file && $file->student_resource_id !== $resource->id, 404);
        $path = $file?->document_path ?? $resource->document_path;
        $extension = $file?->extension ?? $resource->extension;
        abort_unless(in_array($extension, ['pdf', 'docx'], true)
            && preg_match('#\Astudent-resources/[a-f0-9-]{36}\.'.preg_quote($extension, '#').'\z#', $path)
            && Storage::disk('local')->exists($path), 404);
        $fileName = $file?->original_name ?? $resource->original_name ?? $resource->title.'.'.$extension;

        return [$path, $extension, $fileName];
    }
}
