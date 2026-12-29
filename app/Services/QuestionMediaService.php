<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class QuestionMediaService
{
    public const DISK = 'local';

    public const BASE_DIR = 'question-media';

    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public const MAX_KB = 2048;

    public function store(UploadedFile $file, string $folder): string
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'png');
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        if (! in_array($extension, ['jpg', 'png', 'webp'], true)) {
            $extension = 'png';
        }

        $filename = Str::uuid()->toString().'.'.$extension;
        $directory = self::BASE_DIR.'/'.trim($folder, '/');

        return (string) $file->storeAs($directory, $filename, ['disk' => self::DISK]);
    }

    public function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function exists(?string $path): bool
    {
        return (bool) $path && Storage::disk(self::DISK)->exists($path);
    }

    public function fullPath(string $path): string
    {
        return Storage::disk(self::DISK)->path($path);
    }
}
