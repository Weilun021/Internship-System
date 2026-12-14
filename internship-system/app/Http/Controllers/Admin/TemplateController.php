<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Http\Controllers\Admin;

use App\Enums\Faculty;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Admin\StoreResourceRequest;
use App\Models\StudentResource;
use App\Models\StudentResourceFile;
use App\Models\TrainingSession;
use App\Services\Internship\ResourceService;
use App\Validation\Rule;

class TemplateController extends Controller
{
    public function index(Request $request, ResourceService $resources)
    {
        abort_unless($request->user()->role === UserRole::Admin, 403);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', Rule::in(array_keys(StudentResource::CATEGORIES))],
            'faculty' => ['nullable', Rule::enum(Faculty::class)],
        ]);
        $query = $resources->visible($request->user())->with('files');
        foreach (['category', 'faculty'] as $field) {
            $query->when($filters[$field] ?? null, fn ($rows, $value) => $rows->where($field, $value));
        }
        $query->when($filters['q'] ?? null, function ($rows, $value): void {
            $term = '%'.addcslashes($value, '%_\\').'%';
            $rows->where(fn ($search) => $search->where('title', 'like', $term)->orWhere('original_name', 'like', $term)
                ->orWhereHas('files', fn ($files) => $files->where('original_name', 'like', $term)));
        });

        return view('admin.templates.index', [
            'resources' => $query->latest('id')->paginate(15)->appends($filters),
            'sessions' => TrainingSession::where('status', '!=', 'archived')->pluck('name', 'id'),
            'filters' => $filters,
        ]);
    }

    public function store(StoreResourceRequest $request, ResourceService $resources)
    {
        $resources->store($request->user(), $request->validated());

        return back()->with('status', 'Resource uploaded.');
    }

    public function studentIndex(Request $request, ResourceService $resources)
    {
        return view('internship.resources.index', ['resources' => $resources->visible($request->user())->with('files')->latest('id')->paginate(20)]);
    }

    public function preview(Request $request, StudentResource $resource, ResourceService $resources, ?StudentResourceFile $file = null)
    {
        return $resources->preview($request->user(), $resource, $file);
    }

    public function download(Request $request, StudentResource $resource, ResourceService $resources, ?StudentResourceFile $file = null)
    {
        return $resources->download($request->user(), $resource, $request->boolean('preview'), $file);
    }
}
