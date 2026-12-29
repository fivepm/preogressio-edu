<?php

namespace App\Services;

use App\Models\Operator;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\SubMaterial;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class QuestionExcelImportService
{
    /**
     * @var list<string>
     */
    public const HEADERS = [
        'subtes',
        'sub_materi',
        'soal',
        'opsi_a',
        'opsi_b',
        'opsi_c',
        'opsi_d',
        'opsi_e',
        'kunci',
        'poin_tkp',
        'pembahasan',
        'key_master',
    ];

    public function __construct(
        private readonly QuestionHtmlSanitizer $sanitizer,
    ) {}

    public function buildTemplateSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Soal');

        foreach (self::HEADERS as $index => $header) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue("{$col}1", $header);
            $sheet->getColumnDimension($col)->setWidth(in_array($header, ['soal', 'pembahasan', 'key_master'], true) ? 34 : 20);
        }

        $sheet->getStyle('A1:L1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '003461'],
            ],
        ]);

        // Baris contoh TWK & TKP
        $sheet->fromArray([
            [
                'twk',
                'Nasionalisme',
                'Makna Bhinneka Tunggal Ika sebagai semboyan bangsa Indonesia adalah...',
                'Keseragaman budaya di seluruh nusantara',
                'Persatuan dalam keberagaman suku, agama, ras, dan budaya',
                'Penghapusan adat daerah demi persatuan',
                'Dominasi satu kebudayaan nasional',
                'Kebebasan tanpa batas bagi setiap golongan',
                'B',
                '',
                'Bhinneka Tunggal Ika menegaskan bahwa meskipun beragam, bangsa Indonesia tetap satu.',
                'Beragam tetap satu = Persatuan dalam keberagaman.',
            ],
            [
                'tkp',
                'Pelayanan Publik',
                'Saat antrean layanan sedang panjang dan ada warga lansia datang, sikap Anda adalah...',
                'Menyediakan loket prioritas dan membantu prosesnya dengan ramah',
                'Meminta warga lansia tetap antre seperti biasa',
                'Menyuruh rekan lain yang mengurus',
                'Menunda layanan sampai antrean sepi',
                'Mengabaikan karena bukan tugas khusus',
                '',
                '5,3,4,2,1',
                'Pelayanan publik mengutamakan empati, aksesibilitas, dan prioritas kelompok rentan.',
                'Cari opsi paling solutif, ramah, dan memberi layanan prioritas lansia.',
            ],
        ], null, 'A2');

        // Sheet 2: Panduan & Daftar Sub Materi
        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Panduan');
        $guide->setCellValue('A1', 'Panduan Pengisian Template Import Soal Progressio');
        $guide->getStyle('A1')->getFont()->setBold(true);

        $notes = [
            ['1. Semua hasil import otomatis disimpan dengan status DRAFT.'],
            ['2. Gambar soal, opsi, dan pembahasan ditambahkan secara manual lewat Editor Soal.'],
            ['3. Untuk TWK dan TIU: isi kolom "kunci" (A-E) dan kosongkan kolom "poin_tkp".'],
            ['4. Untuk TKP: kosongkan kolom "kunci" dan isi kolom "poin_tkp" dengan 5 angka 1-5 dipisah koma (contoh: 5,4,3,2,1 untuk urutan A-E).'],
            ['5. Rumus matematika mendukung sintaks KaTeX, misalnya $\\frac{1}{2} + \\frac{1}{4}$.'],
        ];
        $guide->fromArray($notes, null, 'A3');

        $guide->setCellValue('A10', 'Subtes');
        $guide->setCellValue('B10', 'Nama Sub Materi Valid');
        $guide->getStyle('A10:B10')->getFont()->setBold(true);

        $subMaterials = SubMaterial::query()
            ->orderByRaw("CASE subtest WHEN 'twk' THEN 1 WHEN 'tiu' THEN 2 WHEN 'tkp' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        $rowNum = 11;
        foreach ($subMaterials as $sm) {
            $guide->setCellValue("A{$rowNum}", $sm->subtest);
            $guide->setCellValue("B{$rowNum}", $sm->name);
            $rowNum++;
        }

        $guide->getColumnDimension('A')->setWidth(18);
        $guide->getColumnDimension('B')->setWidth(42);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public function writeTemplateToTempFile(): string
    {
        $spreadsheet = $this->buildTemplateSpreadsheet();
        $tempPath = tempnam(sys_get_temp_dir(), 'prg_tpl_');
        if ($tempPath === false) {
            throw new \RuntimeException('Gagal membuat file sementara untuk template Excel.');
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    /**
     * @return array{
     *     file_error: string|null,
     *     rows: list<array<string, mixed>>,
     *     valid_count: int,
     *     error_count: int,
     *     total_count: int
     * }
     */
    public function parseFile(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getSheetByName('Soal') ?? $spreadsheet->getActiveSheet();
        $rawRows = $sheet->toArray(null, true, false, false);

        if ($rawRows === []) {
            return $this->fileErrorResult('File Excel kosong.');
        }

        $headerRow = array_map(
            static fn ($cell) => strtolower(trim((string) $cell)),
            $rawRows[0] ?? []
        );

        $columnMap = [];
        foreach (self::HEADERS as $requiredHeader) {
            $idx = array_search($requiredHeader, $headerRow, true);
            if ($idx === false) {
                return $this->fileErrorResult("Kolom wajib \"{$requiredHeader}\" tidak ditemukan pada baris header (baris 1). Gunakan template resmi.");
            }
            $columnMap[$requiredHeader] = $idx;
        }

        $subMaterialIndex = [];
        foreach (SubMaterial::query()->get() as $sm) {
            $key = strtolower($sm->subtest).'|'.strtolower(trim($sm->name));
            $subMaterialIndex[$key] = $sm;
        }

        $parsedRows = [];
        $validCount = 0;
        $errorCount = 0;

        for ($i = 1; $i < count($rawRows); $i++) {
            $raw = $rawRows[$i];
            $excelRowNumber = $i + 1;

            $values = [];
            $allEmpty = true;
            foreach (self::HEADERS as $header) {
                $val = trim((string) ($raw[$columnMap[$header]] ?? ''));
                $values[$header] = $val;
                if ($val !== '') {
                    $allEmpty = false;
                }
            }

            if ($allEmpty) {
                continue;
            }

            $errors = [];
            $subtest = strtolower($values['subtes']);
            $subMaterialName = $values['sub_materi'];
            $subMaterial = null;

            if (! in_array($subtest, SubMaterial::SUBTESTS, true)) {
                $errors[] = 'Subtes harus salah satu dari: twk, tiu, atau tkp.';
            } else {
                $lookupKey = $subtest.'|'.strtolower($subMaterialName);
                $subMaterial = $subMaterialIndex[$lookupKey] ?? null;
                if (! $subMaterial) {
                    $errors[] = "Sub materi \"{$subMaterialName}\" tidak dikenal untuk subtes ".strtoupper($subtest).'.';
                }
            }

            if ($values['soal'] === '') {
                $errors[] = 'Kolom soal wajib diisi.';
            }

            $correctOption = null;
            $tkpPoints = null;

            if ($subtest === SubMaterial::SUBTEST_TKP) {
                if ($values['kunci'] !== '') {
                    $errors[] = 'Soal TKP tidak memakai kolom kunci; isi kolom poin_tkp.';
                }
                if ($values['poin_tkp'] !== '') {
                    $parts = array_map('trim', explode(',', $values['poin_tkp']));
                    if (count($parts) !== 5 || array_filter($parts, fn ($p) => ! ctype_digit($p)) !== []) {
                        $errors[] = 'Format poin_tkp harus 5 angka 1-5 dipisah koma (contoh: 5,4,3,2,1).';
                    } else {
                        $nums = array_map('intval', $parts);
                        $sorted = $nums;
                        sort($sorted);
                        if ($sorted !== [1, 2, 3, 4, 5]) {
                            $errors[] = 'Kolom poin_tkp wajib memakai angka 1 sampai 5 tepat satu kali.';
                        } else {
                            $tkpPoints = array_combine(QuestionOption::LABELS, $nums);
                        }
                    }
                }
            } elseif (in_array($subtest, [SubMaterial::SUBTEST_TWK, SubMaterial::SUBTEST_TIU], true)) {
                if ($values['poin_tkp'] !== '') {
                    $errors[] = 'Soal TWK/TIU tidak memakai kolom poin_tkp; isi kolom kunci (A-E).';
                }
                if ($values['kunci'] !== '') {
                    $upperKey = strtoupper($values['kunci']);
                    if (! in_array($upperKey, QuestionOption::LABELS, true)) {
                        $errors[] = 'Kolom kunci harus salah satu dari A, B, C, D, atau E.';
                    } else {
                        $correctOption = $upperKey;
                    }
                }
            }

            $isValid = $errors === [];
            if ($isValid) {
                $validCount++;
            } else {
                $errorCount++;
            }

            $parsedRows[] = [
                'row_number' => $excelRowNumber,
                'valid' => $isValid,
                'errors' => $errors,
                'data' => [
                    'subtest' => $subtest,
                    'sub_material_id' => $subMaterial?->id,
                    'sub_material_name' => $subMaterial?->name ?? $subMaterialName,
                    'body' => $this->toSanitizedParagraph($values['soal']),
                    'body_preview' => mb_substr($values['soal'], 0, 120),
                    'options' => [
                        'A' => $this->toSanitizedParagraph($values['opsi_a']),
                        'B' => $this->toSanitizedParagraph($values['opsi_b']),
                        'C' => $this->toSanitizedParagraph($values['opsi_c']),
                        'D' => $this->toSanitizedParagraph($values['opsi_d']),
                        'E' => $this->toSanitizedParagraph($values['opsi_e']),
                    ],
                    'correct_option' => $correctOption,
                    'tkp_points' => $tkpPoints,
                    'explanation' => $this->toSanitizedParagraph($values['pembahasan']),
                    'key_master' => $this->toSanitizedParagraph($values['key_master']),
                ],
            ];
        }

        if ($parsedRows === []) {
            return $this->fileErrorResult('Tidak ada baris soal yang ditemukan di bawah baris header.');
        }

        return [
            'file_error' => null,
            'rows' => $parsedRows,
            'valid_count' => $validCount,
            'error_count' => $errorCount,
            'total_count' => count($parsedRows),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function importValidRowsAsDraft(array $rows, Operator $operator): int
    {
        $validRows = array_values(array_filter($rows, fn ($r) => ! empty($r['valid'])));
        if ($validRows === []) {
            return 0;
        }

        return DB::transaction(function () use ($validRows, $operator): int {
            $imported = 0;

            foreach ($validRows as $row) {
                $data = $row['data'];
                $isTkp = $data['subtest'] === SubMaterial::SUBTEST_TKP;

                $question = Question::query()->create([
                    'sub_material_id' => $data['sub_material_id'],
                    'body' => $data['body'],
                    'explanation' => $data['explanation'],
                    'key_master' => $data['key_master'],
                    'status' => Question::STATUS_DRAFT,
                    'created_by' => $operator->id,
                    'updated_by' => $operator->id,
                ]);

                foreach (QuestionOption::LABELS as $label) {
                    QuestionOption::query()->create([
                        'question_id' => $question->id,
                        'label' => $label,
                        'body' => $data['options'][$label] ?? null,
                        'is_correct' => ! $isTkp && ($data['correct_option'] === $label),
                        'tkp_point' => $isTkp ? ($data['tkp_points'][$label] ?? null) : null,
                    ]);
                }

                $imported++;
            }

            return $imported;
        });
    }

    private function toSanitizedParagraph(string $text): ?string
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return null;
        }

        $escaped = nl2br(e($trimmed), false);

        return $this->sanitizer->sanitize("<p>{$escaped}</p>");
    }

    /**
     * @return array{file_error: string, rows: list<array<string, mixed>>, valid_count: int, error_count: int, total_count: int}
     */
    private function fileErrorResult(string $message): array
    {
        return [
            'file_error' => $message,
            'rows' => [],
            'valid_count' => 0,
            'error_count' => 0,
            'total_count' => 0,
        ];
    }
}
