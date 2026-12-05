<?php

namespace Tests\Feature;

use App\Models\ImportBatch;
use App\Services\Import\ImportService;
use App\Services\StatsService;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/** اختبار قبول الاستيراد على ملف 2026-11-30 الحقيقي (قسم 14 في وثيقة التحليل). */
class ImportAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = base_path('tests/fixtures/requests_2026-11-30.xlsx');
        if (! is_file($this->file)) {
            $this->markTestSkipped('ضع ملف الإكسيل في tests/fixtures/requests_2026-11-30.xlsx');
        }
        $this->seed(ReferenceSeeder::class);
    }

    private function import(string $path, string $date = '2026-11-30'): ImportBatch
    {
        $batch = ImportBatch::create(['file_name' => basename($path), 'report_date' => $date, 'status' => 'queued']);
        app(ImportService::class)->run($batch, $path);

        return $batch->fresh();
    }

    public function test_full_import_matches_expected_numbers(): void
    {
        $b = $this->import($this->file);

        $this->assertSame('done', $b->status, (string) $b->error);
        $this->assertSame(2568, $b->rows_total);
        $this->assertSame(2568, $b->rows_inserted);
        $this->assertSame(0, $b->rows_missing);
        $this->assertSame(2568, DB::table('requests')->count());
        $this->assertSame(2568, DB::table('status_history')->count()); // أول ظهور
        $this->assertSame(0, DB::table('requests')->whereNull('center_id')->count());

        // توزيع المراحل (مشتق من الملف)
        $stages = DB::table('requests as r')->join('statuses as s', 's.id', '=', 'r.status_id')
            ->join('stages as g', 'g.id', '=', 's.stage_id')->groupBy('g.code')->pluck(DB::raw('COUNT(*)'), 'g.code')->all();
        $this->assertEquals([
            'fee' => 534, 'inspection' => 409, 'committee' => 167, 'military' => 147, 'audit' => 116,
            'review' => 270, 'post_decision' => 198, 'pricing' => 5, 'finished' => 722,
        ], $stages);
        $this->assertArrayNotHasKey('unclassified', $stages);

        // الإجمالي في لوحة المراكز
        $total = app(StatsService::class)->centerRows()->last();
        $this->assertSame(2568, $total['total_requests']);
        $this->assertSame(1846, $total['remaining']);
    }

    public function test_reimport_is_idempotent(): void
    {
        $this->import($this->file);
        $second = $this->import($this->file);

        $this->assertSame(0, $second->rows_inserted);
        $this->assertSame(0, $second->rows_updated);
        $this->assertSame(0, $second->rows_status_changed);
        $this->assertSame(2568, DB::table('requests')->count());
        $this->assertSame(2568, DB::table('status_history')->count()); // لا سجلات جديدة
    }

    public function test_status_change_is_recorded(): void
    {
        $this->import($this->file);

        // نسخة معدّلة: نغيّر موقف أول طلب (Q3) إلى موقف آخر موجود
        $book = IOFactory::load($this->file);
        $sheet = $book->getSheetByName('الإجمالي');
        $old = trim((string) $sheet->getCell('Q3')->getValue());
        $new = DB::table('statuses')->where('name', '!=', $old)->where('stage_id', '!=', DB::table('statuses')->where('name', $old)->value('stage_id'))->value('name');
        $sheet->setCellValue('Q3', $new);
        $tmp = tempnam(sys_get_temp_dir(), 'tq').'.xlsx';
        IOFactory::createWriter($book, 'Xlsx')->save($tmp);

        $b = $this->import($tmp, '2026-12-01');

        $this->assertSame('done', $b->status, (string) $b->error);
        $this->assertSame(1, $b->rows_updated);
        $this->assertSame(1, $b->rows_status_changed);
        $this->assertSame(2569, DB::table('status_history')->count());
        $this->assertSame(2, DB::table('daily_snapshots')->distinct()->count('snapshot_date'));
        @unlink($tmp);
    }

    public function test_bad_structure_is_rejected_before_any_write(): void
    {
        $book = IOFactory::load($this->file);
        $book->getSheetByName('الإجمالي')->setCellValue('A2', 'عمود مختلف');
        $tmp = tempnam(sys_get_temp_dir(), 'tq').'.xlsx';
        IOFactory::createWriter($book, 'Xlsx')->save($tmp);

        $b = $this->import($tmp);

        $this->assertSame('failed', $b->status);
        $this->assertSame(0, DB::table('requests')->count());
        @unlink($tmp);
    }
}
