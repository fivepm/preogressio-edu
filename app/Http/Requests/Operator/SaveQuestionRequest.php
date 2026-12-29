<?php

namespace App\Http\Requests\Operator;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Services\QuestionMediaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class SaveQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('operator') !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = QuestionMediaService::MAX_KB;
        $mimes = implode(',', QuestionMediaService::ALLOWED_EXTENSIONS);

        $rules = [
            'sub_material_id' => ['required', 'integer', 'exists:sub_materials,id'],
            'body' => ['nullable', 'string', 'max:65000'],
            'image' => ['nullable', 'file', 'image', "mimes:{$mimes}", "max:{$maxKb}"],
            'remove_image' => ['nullable', 'boolean'],
            'explanation' => ['nullable', 'string', 'max:65000'],
            'explanation_image' => ['nullable', 'file', 'image', "mimes:{$mimes}", "max:{$maxKb}"],
            'remove_explanation_image' => ['nullable', 'boolean'],
            'key_master' => ['nullable', 'string', 'max:65000'],
            'status' => ['required', Rule::in(Question::STATUSES)],
            'correct_option' => ['nullable', Rule::in(QuestionOption::LABELS)],
            'options' => ['nullable', 'array'],
        ];

        foreach (QuestionOption::LABELS as $label) {
            $rules["options.{$label}.body"] = ['nullable', 'string', 'max:20000'];
            $rules["options.{$label}.image"] = ['nullable', 'file', 'image', "mimes:{$mimes}", "max:{$maxKb}"];
            $rules["options.{$label}.remove_image"] = ['nullable', 'boolean'];
            $rules["options.{$label}.tkp_point"] = ['nullable', 'integer', 'between:1,5'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [
            'sub_material_id.required' => 'Sub materi wajib dipilih.',
            'sub_material_id.exists' => 'Sub materi tidak ditemukan.',
            'status.required' => 'Status soal wajib dipilih.',
            'status.in' => 'Status soal tidak valid.',
            'correct_option.in' => 'Kunci jawaban harus salah satu dari A sampai E.',
            'image.image' => 'Gambar soal harus berupa file gambar yang valid.',
            'image.mimes' => 'Gambar soal hanya mendukung format JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar soal maksimal 2 MB.',
            'explanation_image.image' => 'Gambar pembahasan harus berupa file gambar yang valid.',
            'explanation_image.mimes' => 'Gambar pembahasan hanya mendukung format JPG, PNG, atau WEBP.',
            'explanation_image.max' => 'Ukuran gambar pembahasan maksimal 2 MB.',
        ];

        foreach (QuestionOption::LABELS as $label) {
            $messages["options.{$label}.image.image"] = "Gambar opsi {$label} harus berupa file gambar yang valid.";
            $messages["options.{$label}.image.mimes"] = "Gambar opsi {$label} hanya mendukung format JPG, PNG, atau WEBP.";
            $messages["options.{$label}.image.max"] = "Ukuran gambar opsi {$label} maksimal 2 MB.";
            $messages["options.{$label}.tkp_point.integer"] = "Poin TKP opsi {$label} harus berupa angka 1 sampai 5.";
            $messages["options.{$label}.tkp_point.between"] = "Poin TKP opsi {$label} harus di antara 1 sampai 5.";
        }

        return $messages;
    }

    /**
     * @return array<string, UploadedFile|null>
     */
    public function mediaFiles(): array
    {
        $files = [
            'image' => $this->file('image'),
            'explanation_image' => $this->file('explanation_image'),
        ];

        foreach (QuestionOption::LABELS as $label) {
            $files["option_image_{$label}"] = $this->file("options.{$label}.image");
        }

        return $files;
    }
}
