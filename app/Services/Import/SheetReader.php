<?php

namespace App\Services\Import;

use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * يقرأ شيت «الإجمالي» بالموضع (وليس بالاسم) لأن عنوان «الموقف» مكرر في العمودين Q وY.
 * الصف 1 عناوين المجموعات، الصف 2 عناوين الأعمدة، البيانات من الصف 3.
 */
class SheetReader
{
    public const SHEET = 'الإجمالي';
    public const COLUMNS = 37;

    /** @return array<int, array> مفتاح = رقم صف الإكسيل، القيمة = الخلايا (فهرس رقمي من 0) */
    public function read(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);

        if (! in_array(self::SHEET, $reader->listWorksheetNames($path), true)) {
            throw new ImportException('الملف لا يحتوي على شيت باسم «'.self::SHEET.'».');
        }

        $reader->setLoadSheetsOnly([self::SHEET]);
        $spreadsheet = $reader->load($path);
        $rows = $spreadsheet->getSheetByName(self::SHEET)->toArray(null, false, false, false);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        $this->validateHeader($rows[1] ?? []);

        $data = [];
        foreach (array_slice($rows, 2, null, true) as $i => $cells) {
            $data[$i + 1] = $cells; // رقم الصف في الإكسيل
        }

        return $data;
    }

    private function validateHeader(array $header): void
    {
        $h = fn (int $i) => trim((string) ($header[$i] ?? ''));

        $problems = [];
        if (count($header) < self::COLUMNS) {
            $problems[] = 'عدد الأعمدة '.count($header).' بدل '.self::COLUMNS.'.';
        }
        foreach ([0 => 'رقم الطلب', 16 => 'الموقف', 24 => 'الموقف'] as $i => $expected) {
            if ($h($i) !== $expected) {
                $problems[] = 'عنوان العمود '.$this->letter($i)." المتوقع «{$expected}» والموجود «{$h($i)}».";
            }
        }

        if ($problems) {
            throw new ImportException('هيكل الملف لا يطابق المتوقع، لم يُكتب أي شيء.', $problems);
        }
    }

    private function letter(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26).$s;
        }
        return $s;
    }
}
