<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Services\Auth;

use App\Core\Gate;
use App\Core\Log;
use App\Core\Storage;
use App\Http\UploadedFile;
use App\Models\User;
use App\Validation\ValidationException;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Support\Str;
use Throwable;

class ProfilePhotoService
{
    public function replace(User $user, UploadedFile $photo): void
    {
        Gate::forUser($user)->authorize('update', $user);
        $disk = Storage::disk('local');
        $filename = Str::uuid().'.'.$photo->extension();
        $path = $photo->storeAs('profile-photos/'.$user->id, $filename, 'local');

        if (! is_string($path)) {
            throw ValidationException::withMessages(['photo' => 'Your photo could not be saved. Please try again.']);
        }

        try {
            $previousPath = DB::transaction(function () use ($user, $path): ?string {
                $account = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $previousPath = $account->profile_photo_path;
                $account->forceFill(['profile_photo_path' => $path])->save();

                return $previousPath;
            });
        } catch (Throwable $error) {
            $disk->delete($path);

            throw $error;
        }

        $user->refresh();

        // Save the new photo reference before deleting the old file.
        if ($this->ownsPath($user, $previousPath) && ! $disk->delete($previousPath)) {
            Log::warning('A superseded profile photo could not be removed.');
        }
    }

    public function pathFor(User $user): ?string
    {
        $path = $user->profile_photo_path;

        return $this->ownsPath($user, $path) && Storage::disk('local')->exists($path) ? $path : null;
    }

    private function ownsPath(User $user, ?string $path): bool
    {
        return is_string($path)
            && dirname($path) === 'profile-photos/'.$user->id
            && preg_match('/\A[0-9a-f-]{36}\.(jpg|jpeg|png|webp)\z/', basename($path)) === 1;
    }
}
