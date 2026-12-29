<?php

namespace App\Services;

use App\Models\Operator;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\SubMaterial;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuestionService
{
    public function __construct(
        private readonly QuestionHtmlSanitizer $sanitizer,
        private readonly QuestionMediaService $mediaService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|null>  $files
     */
    public function create(array $data, array $files, Operator $operator): Question
    {
        $subMaterial = SubMaterial::query()->findOrFail((int) $data['sub_material_id']);
        $prepared = $this->preparePayload($subMaterial, $data, $files);

        $this->assertReadyRulesIfNeeded($subMaterial, $prepared);

        $storedPaths = [];

        try {
            return DB::transaction(function () use ($subMaterial, $prepared, $files, $operator, &$storedPaths): Question {
                $bodyImage = isset($files['image']) ? $this->mediaService->store($files['image'], 'questions') : null;
                if ($bodyImage) {
                    $storedPaths[] = $bodyImage;
                }

                $explanationImage = isset($files['explanation_image'])
                    ? $this->mediaService->store($files['explanation_image'], 'explanations')
                    : null;
                if ($explanationImage) {
                    $storedPaths[] = $explanationImage;
                }

                $question = Question::query()->create([
                    'sub_material_id' => $subMaterial->id,
                    'body' => $prepared['body'],
                    'image' => $bodyImage,
                    'explanation' => $prepared['explanation'],
                    'key_master' => $prepared['key_master'],
                    'explanation_image' => $explanationImage,
                    'status' => $prepared['status'],
                    'created_by' => $operator->id,
                    'updated_by' => $operator->id,
                ]);

                foreach (QuestionOption::LABELS as $label) {
                    $optionFile = $files["option_image_{$label}"] ?? null;
                    $optionImage = $optionFile ? $this->mediaService->store($optionFile, 'options') : null;
                    if ($optionImage) {
                        $storedPaths[] = $optionImage;
                    }

                    $opt = $prepared['options'][$label];
                    QuestionOption::query()->create([
                        'question_id' => $question->id,
                        'label' => $label,
                        'body' => $opt['body'],
                        'image' => $optionImage,
                        'is_correct' => $opt['is_correct'],
                        'tkp_point' => $opt['tkp_point'],
                    ]);
                }

                return $question->load(['subMaterial', 'options']);
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $path) {
                $this->mediaService->delete($path);
            }
            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|null>  $files
     */
    public function update(Question $question, array $data, array $files, Operator $operator): Question
    {
        if (! $question->canBeEdited()) {
            throw ValidationException::withMessages([
                'status' => 'Soal ini sedang dipakai pada paket terbit. Kembalikan paket ke draft terlebih dahulu sebelum mengubah soal.',
            ]);
        }

        $subMaterial = SubMaterial::query()->findOrFail((int) $data['sub_material_id']);
        $question->load('options');

        $prepared = $this->preparePayload($subMaterial, $data, $files, $question);

        if ($prepared['status'] === Question::STATUS_ARCHIVED && ! $question->canBeArchived()) {
            throw ValidationException::withMessages([
                'status' => 'Soal yang masuk paket terbit tidak dapat diarsipkan.',
            ]);
        }

        $this->assertReadyRulesIfNeeded($subMaterial, $prepared);

        $newStoredPaths = [];
        $pathsToDeleteAfterCommit = [];

        try {
            $updated = DB::transaction(function () use (
                $question,
                $subMaterial,
                $prepared,
                $files,
                $operator,
                &$newStoredPaths,
                &$pathsToDeleteAfterCommit
            ): Question {
                $bodyImage = $question->image;
                if (! empty($prepared['remove_image']) && $bodyImage) {
                    $pathsToDeleteAfterCommit[] = $bodyImage;
                    $bodyImage = null;
                }
                if (isset($files['image'])) {
                    if ($bodyImage) {
                        $pathsToDeleteAfterCommit[] = $bodyImage;
                    }
                    $bodyImage = $this->mediaService->store($files['image'], 'questions');
                    $newStoredPaths[] = $bodyImage;
                }

                $explanationImage = $question->explanation_image;
                if (! empty($prepared['remove_explanation_image']) && $explanationImage) {
                    $pathsToDeleteAfterCommit[] = $explanationImage;
                    $explanationImage = null;
                }
                if (isset($files['explanation_image'])) {
                    if ($explanationImage) {
                        $pathsToDeleteAfterCommit[] = $explanationImage;
                    }
                    $explanationImage = $this->mediaService->store($files['explanation_image'], 'explanations');
                    $newStoredPaths[] = $explanationImage;
                }

                $question->update([
                    'sub_material_id' => $subMaterial->id,
                    'body' => $prepared['body'],
                    'image' => $bodyImage,
                    'explanation' => $prepared['explanation'],
                    'key_master' => $prepared['key_master'],
                    'explanation_image' => $explanationImage,
                    'status' => $prepared['status'],
                    'updated_by' => $operator->id,
                ]);

                $existingOptions = $question->options->keyBy('label');

                foreach (QuestionOption::LABELS as $label) {
                    $existing = $existingOptions->get($label);
                    $opt = $prepared['options'][$label];

                    $optionImage = $existing?->image;
                    if (! empty($opt['remove_image']) && $optionImage) {
                        $pathsToDeleteAfterCommit[] = $optionImage;
                        $optionImage = null;
                    }
                    $optionFile = $files["option_image_{$label}"] ?? null;
                    if ($optionFile) {
                        if ($optionImage) {
                            $pathsToDeleteAfterCommit[] = $optionImage;
                        }
                        $optionImage = $this->mediaService->store($optionFile, 'options');
                        $newStoredPaths[] = $optionImage;
                    }

                    QuestionOption::query()->updateOrCreate(
                        [
                            'question_id' => $question->id,
                            'label' => $label,
                        ],
                        [
                            'body' => $opt['body'],
                            'image' => $optionImage,
                            'is_correct' => $opt['is_correct'],
                            'tkp_point' => $opt['tkp_point'],
                        ]
                    );
                }

                return $question->fresh(['subMaterial', 'options']);
            });
        } catch (\Throwable $e) {
            foreach ($newStoredPaths as $path) {
                $this->mediaService->delete($path);
            }
            throw $e;
        }

        foreach ($pathsToDeleteAfterCommit as $path) {
            $this->mediaService->delete($path);
        }

        return $updated;
    }

    public function markReady(Question $question, Operator $operator): Question
    {
        if (! $question->canBeEdited()) {
            throw ValidationException::withMessages([
                'status' => 'Soal ini sedang dipakai pada paket terbit sehingga statusnya tidak dapat diubah.',
            ]);
        }

        $question->load(['subMaterial', 'options']);
        $subMaterial = $question->subMaterial;
        if (! $subMaterial) {
            throw ValidationException::withMessages([
                'sub_material_id' => 'Sub materi soal tidak valid.',
            ]);
        }

        $isTkp = $subMaterial->subtest === SubMaterial::SUBTEST_TKP;
        $existingOptions = $question->options->keyBy('label');
        $options = [];
        $correctOption = '';

        foreach (QuestionOption::LABELS as $label) {
            $opt = $existingOptions->get($label);
            if (! $isTkp && $opt?->is_correct) {
                $correctOption = $label;
            }
            $options[$label] = [
                'body' => $opt?->body !== null && trim((string) $opt->body) !== '' ? $opt->body : null,
                'has_image' => $opt?->image !== null,
                'is_correct' => (bool) ($opt?->is_correct ?? false),
                'tkp_point' => $isTkp ? $opt?->tkp_point : null,
            ];
        }

        $prepared = [
            'status' => Question::STATUS_READY,
            'body' => $question->body !== null && trim((string) $question->body) !== '' ? $question->body : null,
            'explanation' => $question->explanation !== null && trim((string) $question->explanation) !== '' ? $question->explanation : null,
            'key_master' => $question->key_master !== null && trim((string) $question->key_master) !== '' ? $question->key_master : null,
            'has_body_image' => $question->image !== null,
            'has_explanation_image' => $question->explanation_image !== null,
            'correct_option' => $correctOption,
            'options' => $options,
        ];

        $this->assertReadyRulesIfNeeded($subMaterial, $prepared);

        $question->update([
            'status' => Question::STATUS_READY,
            'updated_by' => $operator->id,
        ]);

        return $question;
    }

    /**
     * Ubah banyak soal (Draft / Diarsipkan) menjadi Siap Dipakai.
     * Soal yang belum memenuhi syarat kelengkapan atau terkunci paket terbit akan dilewati.
     *
     * @param  iterable<Question>  $questions
     * @return array{updated: int, skipped: int, skipped_ids: list<int>}
     */
    public function bulkMarkReady(iterable $questions, Operator $operator): array
    {
        $updated = 0;
        $skipped = 0;
        $skippedIds = [];

        foreach ($questions as $question) {
            if ($question->status === Question::STATUS_READY) {
                continue;
            }

            try {
                $this->markReady($question, $operator);
                $updated++;
            } catch (ValidationException) {
                $skipped++;
                $skippedIds[] = $question->id;
            }
        }

        return [
            'updated' => $updated,
            'skipped' => $skipped,
            'skipped_ids' => $skippedIds,
        ];
    }

    public function archive(Question $question, Operator $operator): Question
    {
        if (! $question->canBeArchived()) {
            throw ValidationException::withMessages([
                'status' => 'Soal yang masuk paket terbit tidak dapat diarsipkan sebelum paket dikembalikan ke draft.',
            ]);
        }

        $question->update([
            'status' => Question::STATUS_ARCHIVED,
            'updated_by' => $operator->id,
        ]);

        return $question;
    }

    public function delete(Question $question): void
    {
        if (! $question->canBeDeleted()) {
            throw ValidationException::withMessages([
                'question' => 'Soal yang sudah masuk paket tidak dapat dihapus. Gunakan fitur arsipkan.',
            ]);
        }

        $question->load('options');
        $paths = array_filter([
            $question->image,
            $question->explanation_image,
            ...$question->options->pluck('image')->all(),
        ]);

        DB::transaction(function () use ($question): void {
            $question->delete();
        });

        foreach ($paths as $path) {
            $this->mediaService->delete($path);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|null>  $files
     * @return array<string, mixed>
     */
    private function preparePayload(
        SubMaterial $subMaterial,
        array $data,
        array $files,
        ?Question $existing = null
    ): array {
        $isTkp = $subMaterial->subtest === SubMaterial::SUBTEST_TKP;
        $status = (string) ($data['status'] ?? Question::STATUS_DRAFT);
        if (! in_array($status, Question::STATUSES, true)) {
            $status = Question::STATUS_DRAFT;
        }

        $removeBodyImage = filter_var($data['remove_image'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $removeExplanationImage = filter_var($data['remove_explanation_image'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $willHaveBodyImage = isset($files['image']) || ($existing?->image !== null && ! $removeBodyImage);
        $willHaveExplanationImage = isset($files['explanation_image'])
            || ($existing?->explanation_image !== null && ! $removeExplanationImage);

        $correctOption = strtoupper(trim((string) ($data['correct_option'] ?? '')));
        if (! in_array($correctOption, QuestionOption::LABELS, true)) {
            $correctOption = '';
        }

        $existingOptions = $existing ? $existing->options->keyBy('label') : collect();
        $rawOptions = is_array($data['options'] ?? null) ? $data['options'] : [];
        $options = [];

        foreach (QuestionOption::LABELS as $label) {
            $optData = is_array($rawOptions[$label] ?? null) ? $rawOptions[$label] : [];
            $removeOptImage = filter_var($optData['remove_image'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $existingOpt = $existingOptions->get($label);
            $willHaveOptImage = isset($files["option_image_{$label}"])
                || ($existingOpt?->image !== null && ! $removeOptImage);

            $rawPoint = $optData['tkp_point'] ?? null;
            $tkpPoint = null;
            if ($isTkp && $rawPoint !== null && $rawPoint !== '') {
                $tkpPoint = (int) $rawPoint;
            }

            $options[$label] = [
                'body' => $this->sanitizer->sanitize(isset($optData['body']) ? (string) $optData['body'] : null),
                'remove_image' => $removeOptImage,
                'has_image' => $willHaveOptImage,
                'is_correct' => ! $isTkp && $correctOption === $label,
                'tkp_point' => $isTkp ? $tkpPoint : null,
            ];
        }

        return [
            'status' => $status,
            'body' => $this->sanitizer->sanitize(isset($data['body']) ? (string) $data['body'] : null),
            'explanation' => $this->sanitizer->sanitize(isset($data['explanation']) ? (string) $data['explanation'] : null),
            'key_master' => $this->sanitizer->sanitize(isset($data['key_master']) ? (string) $data['key_master'] : null),
            'remove_image' => $removeBodyImage,
            'remove_explanation_image' => $removeExplanationImage,
            'has_body_image' => $willHaveBodyImage,
            'has_explanation_image' => $willHaveExplanationImage,
            'correct_option' => $correctOption,
            'options' => $options,
        ];
    }

    /**
     * @param  array<string, mixed>  $prepared
     */
    private function assertReadyRulesIfNeeded(SubMaterial $subMaterial, array $prepared): void
    {
        if ($prepared['status'] !== Question::STATUS_READY) {
            return;
        }

        $errors = [];

        if ($prepared['body'] === null && ! $prepared['has_body_image']) {
            $errors['body'] = 'Teks soal atau gambar soal wajib diisi agar status bisa diset Siap Dipakai.';
        }

        foreach (QuestionOption::LABELS as $label) {
            $opt = $prepared['options'][$label];
            if ($opt['body'] === null && ! $opt['has_image']) {
                $errors["options.{$label}.body"] = "Opsi {$label} wajib memiliki teks atau gambar untuk status Siap Dipakai.";
            }
        }

        if ($subMaterial->subtest === SubMaterial::SUBTEST_TKP) {
            $points = [];
            foreach (QuestionOption::LABELS as $label) {
                $point = $prepared['options'][$label]['tkp_point'];
                if ($point === null || $point < 1 || $point > 5) {
                    $errors["options.{$label}.tkp_point"] = "Poin TKP opsi {$label} wajib diisi antara 1 sampai 5.";
                } else {
                    $points[] = $point;
                }
            }

            if (count($points) === 5) {
                $sorted = $points;
                sort($sorted);
                if ($sorted !== [1, 2, 3, 4, 5]) {
                    $errors['options'] = 'Soal TKP wajib memakai poin 1 sampai 5 tepat satu kali pada kelima opsi.';
                }
            }
        } else {
            if ($prepared['correct_option'] === '') {
                $errors['correct_option'] = 'Pilih tepat satu kunci jawaban (A sampai E) untuk soal TWK/TIU.';
            }
        }

        if ($prepared['explanation'] === null && ! $prepared['has_explanation_image']) {
            $errors['explanation'] = 'Pembahasan (teks atau gambar) wajib diisi untuk status Siap Dipakai.';
        }

        if ($prepared['key_master'] === null) {
            $errors['key_master'] = 'KEY MASTER wajib diisi untuk status Siap Dipakai.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
