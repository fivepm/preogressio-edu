<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use App\Services\QuestionExcelImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuestionImportController extends Controller
{
    private const SESSION_KEY = 'operator_question_import_preview';

    public function __construct(
        private readonly QuestionExcelImportService $importService,
    ) {}

    public function show(Request $request): View
    {
        return view('operator.questions.import', [
            'preview' => $request->session()->get(self::SESSION_KEY),
        ]);
    }

    public function downloadTemplate(): BinaryFileResponse
    {
        $tempPath = $this->importService->writeTemplateToTempFile();

        return response()
            ->download($tempPath, 'template-import-soal-progressio.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function preview(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:5120'],
        ], [
            'file.required' => 'Pilih file Excel (.xlsx) terlebih dahulu.',
            'file.mimes' => 'File import hanya mendukung format Excel (.xlsx).',
            'file.max' => 'Ukuran file Excel maksimal 5 MB.',
        ]);

        try {
            $result = $this->importService->parseFile($validated['file']->getRealPath());
        } catch (\Throwable) {
            return redirect()
                ->route('operator.questions.import.show')
                ->with('error', 'File Excel tidak dapat dibaca. Pastikan file memakai format .xlsx yang valid.');
        }

        if ($result['file_error'] !== null) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()
                ->route('operator.questions.import.show')
                ->with('error', $result['file_error']);
        }

        $request->session()->put(self::SESSION_KEY, $result);

        return redirect()
            ->route('operator.questions.import.show')
            ->with('status', "Pratinjau selesai: {$result['valid_count']} baris valid, {$result['error_count']} baris memiliki error.");
    }

    public function confirm(Request $request): RedirectResponse
    {
        $preview = $request->session()->get(self::SESSION_KEY);
        if (! is_array($preview) || empty($preview['rows'])) {
            return redirect()
                ->route('operator.questions.import.show')
                ->with('error', 'Tidak ada data pratinjau untuk diimpor. Unggah file Excel terlebih dahulu.');
        }

        /** @var Operator $operator */
        $operator = Auth::guard('operator')->user();
        $imported = $this->importService->importValidRowsAsDraft($preview['rows'], $operator);
        $request->session()->forget(self::SESSION_KEY);

        if ($imported === 0) {
            return redirect()
                ->route('operator.questions.import.show')
                ->with('error', 'Tidak ada baris valid yang dapat diimpor. Perbaiki error pada file Excel lalu unggah ulang.');
        }

        return redirect()
            ->route('operator.questions.index', ['status' => 'draft'])
            ->with('status', "{$imported} soal berhasil diimpor dengan status Draft. Tambahkan gambar secara manual melalui editor soal jika diperlukan.");
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()
            ->route('operator.questions.import.show')
            ->with('status', 'Pratinjau import dibatalkan.');
    }
}
