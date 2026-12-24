<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\StaffPrivateFiles;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StaffFileController extends Controller
{
    public function photo(User $user): StreamedResponse|Response
    {
        return $this->show($user, $user->photo_path);
    }

    public function pcc(User $user): StreamedResponse|Response
    {
        return $this->show($user, $user->pcc_path);
    }

    private function show(User $user, ?string $path): StreamedResponse|Response
    {
        $auth = auth()->user();

        if (! $auth || ! $auth->canManageUsers()) {
            abort(403);
        }

        if (! $user->isOfficeUser()) {
            abort(404);
        }

        if (! StaffPrivateFiles::pathBelongsToUser($user->id, $path)) {
            abort(404);
        }

        if (! StaffPrivateFiles::exists($path)) {
            abort(404);
        }

        return Storage::disk(StaffPrivateFiles::disk())->response($path, basename($path));
    }
}
