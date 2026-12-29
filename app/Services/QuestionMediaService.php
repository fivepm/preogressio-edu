<?php

namespace App\Services;

use App\Models\AttemptMediaReference;
use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class QuestionMediaService
{
    public const DISK = 'local';

    public const BASE_DIR = 'question-media';

    public const INLINE_FOLDER = 'inline';

    public const INLINE_URL_PREFIX = '/media/soal/inline/';

    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public const MAX_KB = 2048;

    /**
     * Mengekstrak path storage privat untuk gambar inline yang disisipkan di dalam HTML soal.
     *
     * @return list<string>
     */
    public static function extractInlinePaths(?string $html): array
    {
        if (! is_string($html) || $html === '') {
            return [];
        }

        if (! preg_match_all('#/media/soal/inline/([A-Za-z0-9\-]+\.(?:jpg|png|webp))#', $html, $matches)) {
            return [];
        }

        $paths = array_map(
            static fn (string $filename): string => self::BASE_DIR.'/'.self::INLINE_FOLDER.'/'.$filename,
            $matches[1]
        );

        return array_values(array_unique($paths));
    }

    public static function inlinePathForFilename(string $filename): string
    {
        return self::BASE_DIR.'/'.self::INLINE_FOLDER.'/'.basename($filename);
    }

    public static function inlineUrlForPath(string $path): string
    {
        return self::INLINE_URL_PREFIX.basename($path);
    }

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

        if ($this->isReferencedByAttempts($path)) {
            return;
        }

        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function deleteIfUnreferenced(?string $path): void
    {
        if (! $path) {
            return;
        }

        if ($this->isReferencedByAttempts($path) || $this->isReferencedByQuestions($path)) {
            return;
        }

        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function isReferencedByAttempts(string $path): bool
    {
        return AttemptMediaReference::query()
            ->where('path', $path)
            ->exists();
    }

    public function isReferencedByQuestions(string $path): bool
    {
        $inlinePrefix = self::BASE_DIR.'/'.self::INLINE_FOLDER.'/';
        if (str_starts_with($path, $inlinePrefix)) {
            $needle = '%'.self::inlineUrlForPath($path).'%';

            $inInlineQuestion = Question::query()
                ->where('body', 'like', $needle)
                ->orWhere('explanation', 'like', $needle)
                ->orWhere('key_master', 'like', $needle)
                ->exists();

            if ($inInlineQuestion) {
                return true;
            }

            return QuestionOption::query()
                ->where('body', 'like', $needle)
                ->exists();
        }

        $inQuestions = Question::query()
            ->where('image', $path)
            ->orWhere('explanation_image', $path)
            ->exists();

        if ($inQuestions) {
            return true;
        }

        return QuestionOption::query()
            ->where('image', $path)
            ->exists();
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
