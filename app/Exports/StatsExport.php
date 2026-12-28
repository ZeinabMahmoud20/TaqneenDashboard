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
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

/**
 * تصدير جدول المراكز بنفس تنسيق شيت «قانون 168».
 * ترتيب StatsService::COLUMNS لازم يطابق أعمدة الشيت من B إلى T (19 عمود).
 */
class StatsExport implements FromCollection, WithCustomStartCell, WithStrictNullComparison, WithTitle, WithEvents
{
    private const BLUE = '9DC3E6', BLUE_L = 'BDD7EE', GREEN = 'C6E0B4', GREEN_M = 'A9D08E',
        GREEN_D = '70AD47', RED = 'FF653B', PEACH = 'F8CBAD', YELLOW = 'FFFF00',
        GOLD = 'FFC000', GOLD_L = 'FFD966', WHITE = 'FFFFFF';

    private Collection $rows;

    public function title(): string
    {
        return 'قانون 168';
    }

    // البيانات تبدأ بعد العنوان وصفّي رؤوس الأعمدة
    public function startCell(): string
    {
        return 'A4';
    }

    public function collection(): Collection
    {
        $columns = $this->columns();

        if (count($columns) !== 19) {
            throw new \LogicException('المتوقع 19 عمود (B إلى T)، الموجود: ' . count($columns));
        }

        $this->rows = collect(app(StatsService::class)->centerRows())
            ->sortBy(fn ($r) => [$r['center_id'] === null, -$r['progress_ratio']])
            ->values();

        return $this->rows->map(function ($r) use ($columns) {
            $row = [$r['center_name']];
            foreach (array_keys($columns) as $k) {
                $row[] = (int) $r[$k];
            }
            $row[] = (float) $r['progress_ratio'];

            return $row;
        });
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

        $this->header($sheet);

        $line = 4;
        foreach ($this->rows as $r) {
            $this->styleRow($sheet, $line++, $r['center_id'] === null);
        }
        $last = $line - 1;

        $sheet->getStyle("A2:U{$last}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sheet->getStyle('T2:T3')->getAlignment()->setTextRotation(90);

        $widths = [
            'A' => 16, 'B' => 16.25, 'C' => 9.88, 'D' => 11.13, 'E' => 10.38, 'F' => 9.13, 'G' => 9.13,
            'H' => 11, 'I' => 8.25, 'J' => 8.25, 'K' => 8.13, 'L' => 8.13, 'M' => 8.5, 'N' => 7.63,
            'O' => 8.25, 'P' => 9.75, 'Q' => 8.88, 'R' => 20, 'S' => 9, 'T' => 8.13, 'U' => 12.25,
        ];
        foreach ($widths as $c => $w) {
            $sheet->getColumnDimension($c)->setWidth($w);
        }
        for ($i = 1; $i <= $last; $i++) {
            $sheet->getRowDimension($i)->setRowHeight(30);
        }

        // الطباعة: A4 بالعرض في صفحة واحدة عرضًا
        $setup = $sheet->getPageSetup();
        $setup->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setHorizontalCentered(true);
        $margins = $sheet->getPageMargins();
        $margins->setTop(0.2)->setBottom(0.2)->setLeft(0.2)->setRight(0.2);
    }

    private function header($sheet): void
    {
        $sheet->setCellValue('A1', 'بيان موقف التقنين عن محافظة كفر الشيخ قانون 168 لسنه 2025م حتى تاريخ '
            . now()->format('d/m/Y') . 'م');
        $sheet->mergeCells('A1:U1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // أعمدة مدمجة رأسيًا (صف 2 و3)
        $single = [
            'A' => 'المركز / المدينة / الحى', 'B' => 'إجمالي الطلبات المقدمة', 'C' => 'تم الفحص',
            'D' => 'منتظر سداد رسوم المعاينة', 'E' => 'منتظر المعاينة بالمنظومة',
            'F' => 'منتظر المعاينة بالمراكز', 'G' => 'منتظر الرفع المساحي',
            'H' => 'مرسل للمساحة العسكرية', 'P' => 'منتظر الاسترداد', 'Q' => 'تم الاسترداد',
            'R' => 'مقابل ما عاد من نفع محصل', 'S' => 'مغلق', 'T' => 'متبقي دراسته', 'U' => 'نسبة الإنجاز',
        ];
        foreach ($single as $c => $text) {
            $sheet->setCellValue("{$c}2", $text);
            $sheet->mergeCells("{$c}2:{$c}3");
        }

        // مجموعات العناوين
        foreach (['I2:K2' => 'البت', 'L2:M2' => 'منتهي بالبت', 'N2:O2' => 'مرحلة التعاقد'] as $range => $text) {
            $sheet->setCellValue(explode(':', $range)[0], $text);
            $sheet->mergeCells($range);
        }
        $sub = ['I' => 'ارجاء بالمراكز', 'J' => 'متغيرات', 'K' => 'تحت البت', 'L' => 'مستوفي',
            'M' => 'غير مستوفي', 'N' => 'جاري', 'O' => 'تم التعاقد'];
        foreach ($sub as $c => $text) {
            $sheet->setCellValue("{$c}3", $text);
        }

        $sheet->getStyle('A2:U3')->getFont()->setBold(true);
        $sheet->getStyle('D2')->getFont()->setSize(12);
        $sheet->getStyle('U2')->getFont()->setSize(12);

        $fills = [
            'A2:B3' => self::BLUE, 'C2:C3' => self::BLUE_L, 'E2:E3' => self::BLUE_L,
            'G2:H3' => self::GREEN, 'I2:N2' => self::GREEN, 'N3' => self::GREEN, 'O3' => self::GREEN_M,
            'P2:P3' => self::YELLOW, 'Q2:S3' => self::GREEN, 'T2:T3' => self::GOLD, 'U2:U3' => self::GREEN_D,
        ];
        foreach ($fills as $range => $color) {
            $this->fill($sheet, $range, $color);
        }
    }

    private function styleRow($sheet, int $line, bool $isTotal): void
    {
        $plain = $isTotal ? self::GREEN : self::WHITE;

        $fills = [
            'A' => $plain, 'B' => $plain, 'C' => self::BLUE_L, 'D' => self::RED, 'E' => self::BLUE_L,
            'F' => self::RED, 'G' => $plain, 'H' => self::PEACH, 'I' => self::RED, 'J' => self::RED,
            'K' => self::RED, 'L' => self::RED, 'M' => self::RED, 'N' => $plain, 'O' => self::GREEN_M,
            'P' => self::YELLOW, 'Q' => $plain, 'R' => $plain, 'S' => $plain,
            'T' => $isTotal ? self::GOLD_L : self::RED, 'U' => self::WHITE,
        ];
        foreach ($fills as $c => $color) {
            $this->fill($sheet, $c . $line, $color);
        }

        $sheet->getStyle("A{$line}:U{$line}")->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle("A{$line}")->getFont()->setSize(14);
        $sheet->getStyle("C{$line}:U{$line}")->getFont()->setName('Times New Roman');
        $sheet->getStyle("U{$line}")->getNumberFormat()->setFormatCode('0.00%');
    }

    private function fill($sheet, string $range, string $color): void
    {
        $sheet->getStyle($range)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB($color);
    }
    private function columns(): array
{
    return array_filter(
        StatsService::COLUMNS,
        fn ($title) => ! str_contains($title, 'منتظر البت')
    );
}

}