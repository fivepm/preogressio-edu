<?php

namespace Tests\Feature\BankSoal;

use App\Models\Operator;
use App\Models\Question;
use App\Models\User;
use App\Services\QuestionExcelImportService;
use Database\Seeders\SubMaterialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class OperatorQuestionImportTest extends TestCase
{
    use RefreshDatabase;

    private string $operatorPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SubMaterialSeeder::class);
        $this->operatorPath = (string) config('progressio.operator.path', 'operator');
    }

    public function test_non_operator_cannot_access_excel_import_or_template(): void
    {
        $user = User::factory()->create();

        $this->get("/{$this->operatorPath}/soal/import")
            ->assertRedirect(route('operator.login'));

        $this->actingAs($user, 'web')
            ->get("/{$this->operatorPath}/soal/import/template")
            ->assertRedirect(route('operator.login'));
    }

    public function test_operator_can_download_valid_excel_template(): void
    {
        $operator = Operator::factory()->create();

        $response = $this->actingAs($operator, 'operator')
            ->get("/{$this->operatorPath}/soal/import/template");

        $response->assertOk();
        $this->assertStringContainsString(
            'template-import-soal-progressio.xlsx',
            (string) $response->headers->get('content-disposition')
        );
    }

    public function test_preview_reports_row_errors_and_confirm_imports_only_valid_rows_as_draft(): void
    {
        $operator = Operator::factory()->create();

        $tempPath = $this->makeTempXlsx([
            QuestionExcelImportService::HEADERS,
            // Baris 2: Valid TWK
            [
                'twk',
                'Nasionalisme',
                'Soal impor TWK pertama',
                'Opsi A',
                'Opsi B',
                'Opsi C',
                'Opsi D',
                'Opsi E',
                'B',
                '',
                'Pembahasan TWK',
                'Key Master TWK',
            ],
            // Baris 3: Valid TKP
            [
                'tkp',
                'Pelayanan Publik',
                'Soal impor TKP pertama',
                'Opsi A',
                'Opsi B',
                'Opsi C',
                'Opsi D',
                'Opsi E',
                '',
                '5,4,3,2,1',
                'Pembahasan TKP',
                'Key Master TKP',
            ],
            // Baris 4: Error (sub materi tidak dikenal + kunci salah)
            [
                'twk',
                'Sub Materi Tidak Ada',
                'Soal error',
                'A',
                'B',
                'C',
                'D',
                'E',
                'Z',
                '',
                '',
                '',
            ],
            // Baris 5: Error (poin TKP duplikat)
            [
                'tkp',
                'TIK',
                'Soal TKP poin duplikat',
                'A',
                'B',
                'C',
                'D',
                'E',
                '',
                '5,5,3,2,1',
                '',
                '',
            ],
        ]);

        try {
            $upload = new UploadedFile(
                $tempPath,
                'import-uji.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $this->actingAs($operator, 'operator')
                ->post("/{$this->operatorPath}/soal/import/preview", [
                    'file' => $upload,
                ])
                ->assertRedirect(route('operator.questions.import.show'));

            // Halaman pratinjau menampilkan baris valid & pesan error per baris
            $this->actingAs($operator, 'operator')
                ->get("/{$this->operatorPath}/soal/import")
                ->assertOk()
                ->assertSee('Baris 2')
                ->assertSee('Baris 4')
                ->assertSee('Sub Materi Tidak Ada')
                ->assertSee('Kolom kunci harus salah satu dari A, B, C, D, atau E.')
                ->assertSee('Kolom poin_tkp wajib memakai angka 1 sampai 5 tepat satu kali.');

            // Belum ada soal tersimpan sebelum konfirmasi
            $this->assertSame(0, Question::query()->count());

            // Konfirmasi import hanya menyimpan 2 baris valid, semuanya status draft
            $this->actingAs($operator, 'operator')
                ->post("/{$this->operatorPath}/soal/import/confirm")
                ->assertRedirect(route('operator.questions.index', ['status' => 'draft']));

            $questions = Question::query()->with(['subMaterial', 'options'])->get();
            $this->assertCount(2, $questions);
            foreach ($questions as $q) {
                $this->assertSame(Question::STATUS_DRAFT, $q->status);
                $this->assertSame($operator->id, $q->created_by);
                $this->assertCount(5, $q->options);
            }

            $twk = $questions->firstWhere('subMaterial.subtest', 'twk');
            $this->assertSame('B', $twk->options->firstWhere('is_correct', true)?->label);

            $tkp = $questions->firstWhere('subMaterial.subtest', 'tkp');
            $this->assertSame([1, 2, 3, 4, 5], $tkp->options->pluck('tkp_point')->sort()->values()->all());
        } finally {
            @unlink($tempPath);
        }
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function makeTempXlsx(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Soal');
        $sheet->fromArray($rows, null, 'A1');

        $path = tempnam(sys_get_temp_dir(), 'prg_imp_').'.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($path);

        return $path;
    }
}
