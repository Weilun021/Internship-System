<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Controllers;

use App\Core\Gate;
use App\Core\Storage;
use App\Http\JsonResponse;
use App\Http\RedirectResponse;
use App\Http\Request;
use App\Http\Requests\UpdateProfilePhotoRequest;
use App\Services\Auth\ProfilePhotoService;
use Symfony\Component\HttpFoundation\Response as StreamedResponse;

class ProfilePhotoController extends Controller
{
    public function store(UpdateProfilePhotoRequest $request, ProfilePhotoService $photos): RedirectResponse|JsonResponse
    {
        $photos->replace($request->user(), $request->file('photo'));

        if ($request->expectsJson()) {
            $request->session()->flash('status', 'Profile photo saved.');

            return response()->json(['message' => 'Your profile photo has been updated.']);
        }

        return redirect()->route('profile.edit')->with('status', 'Profile photo saved.');
    }

    public function show(Request $request, ProfilePhotoService $photos): StreamedResponse
    {
        Gate::authorize('update', $request->user());
        $path = $photos->pathFor($request->user());
        abort_unless($path, 404);

        $disk = Storage::disk('local');
        $mime = $disk->mimeType($path);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return $disk->response($path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
