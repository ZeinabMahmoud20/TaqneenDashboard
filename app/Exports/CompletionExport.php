<?php

namespace App\Exports;

use App\Services\StatsService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/** تصدير نسبة الإنجاز لكل مركز (مع صف الإجمالي وفلتر الفترة الاختياري). */
class CompletionExport implements FromCollection, WithCustomStartCell, WithStrictNullComparison, WithTitle, WithEvents
{
    private const HEADER = '5A8B7A', TOTAL = 'E4EEE9', WHITE = 'FFFFFF';

    private array $data;

    public function __construct(private ?string $from = null, private ?string $to = null)
    {
        $this->data = app(StatsService::class)->completionByCenter($from, $to);
    }

    public function title(): string
    {
        return 'نسبة الإنجاز';
    }

    public function startCell(): string
    {
        return 'A3';
    }

    public function collection(): Collection
    {
        $rows = collect($this->data['centers'])->map(fn ($r) => [
            $r['center_name'],
            $r['total'],
            $r['completed'],
            $r['remaining'],
            $r['ratio'],
        ]);

        $t = $this->data['total'];
        $rows->push([$t['center_name'], $t['total'], $t['completed'], $t['remaining'], $t['ratio']]);

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => fn (AfterSheet $event) => $this->format($event->sheet->getDelegate()),
        ];
    }

    private function format($sheet): void
    {
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Arial')->setSize(11);
        $sheet->setRightToLeft(true);

        $last = 3 + $this->data['centers']->count();
        $period = match (true) {
            $this->from && $this->to => "من {$this->from} إلى {$this->to}",
            (bool) $this->from => "من {$this->from}",
            (bool) $this->to => "حتى {$this->to}",
            default => 'كل الفترات',
        };

        $sheet->setCellValue('A1', 'نسبة الإنجاز لكل مركز — ' . $period . ' — بتاريخ ' . now()->format('d/m/Y'));
        $sheet->mergeCells('A1:E1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        foreach (['A2' => 'المركز', 'B2' => 'إجمالي الطلبات', 'C2' => 'المنجز', 'D2' => 'المتبقي', 'E2' => 'نسبة الإنجاز'] as $cell => $title) {
            $sheet->setCellValue($cell, $title);
        }

        $sheet->getStyle('A2:E2')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => self::WHITE]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::HEADER]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->getStyle("A2:E{$last}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("A3:A{$last}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E3:E{$last}")->getNumberFormat()->setFormatCode('0.0%');

        $sheet->getStyle("A{$last}:E{$last}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::TOTAL]],
        ]);

        foreach (['A' => 26, 'B' => 16, 'C' => 12, 'D' => 12, 'E' => 16] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }
        for ($i = 1; $i <= $last; $i++) {
            $sheet->getRowDimension($i)->setRowHeight(24);
        }
    }
}
