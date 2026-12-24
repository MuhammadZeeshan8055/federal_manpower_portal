<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class StaffPrivateFiles
{
    public static function disk(): string
    {
        return 'local';
    }

    public static function storeForUser(int $userId, string $name, UploadedFile|TemporaryUploadedFile $file): string
    {
        $photosOnly = $name === 'photo';
        ClientPrivateFiles::assertSafeContent($file, $photosOnly);

        $kind = ClientPrivateFiles::detectKind($file);
        $ext = match ($kind) {
            'jpeg' => 'jpg',
            'png' => 'png',
            'pdf' => 'pdf',
            default => 'bin',
        };

        $safeName = preg_replace('/[^a-z0-9_\-]/i', '', $name) ?: 'file';

        return $file->storeAs('staff/'.$userId, $safeName.'.'.$ext, self::disk());
    }

    public static function pathBelongsToUser(int $userId, ?string $path): bool
    {
        if ($path === null || $path === '') {
            return false;
        }

        $path = str_replace('\\', '/', $path);

        if (str_contains($path, '..') || str_starts_with($path, '/')) {
            return false;
        }

        return str_starts_with($path, 'staff/'.$userId.'/');
    }

    public static function exists(?string $path): bool
    {
        return $path !== null
            && $path !== ''
            && Storage::disk(self::disk())->exists($path);
    }

    public static function deletePath(int $userId, ?string $path): void
    {
        if (! self::pathBelongsToUser($userId, $path)) {
            return;
        }

        Storage::disk(self::disk())->delete($path);
    }

    public static function deleteUserFolder(int $userId): void
    {
        Storage::disk(self::disk())->deleteDirectory('staff/'.$userId);
    }
}
