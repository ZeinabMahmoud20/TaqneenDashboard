<?php

namespace App\Services\Import;

use PhpOffice\PhpSpreadsheet\IOFactory;

/** يقرأ شيت «كل الأذونات» بالموضع. الصف 1 عناوين، والبيانات من الصف 2. */
class PaymentReader
{
    public const SHEET = 'كل الأذونات';

    public const HEADERS = [
        'م', 'رقم الطلب', 'الاسم', 'التليفون', 'تاريخ الإذن', 'المحافظة', 'المركز', 'نوع الرسوم',
        'المبلغ', 'تم الدفع', 'جهة الإصدار', 'الفرع', 'تاريخ الإصدار', 'رقم الوثيقة', 'جهة التفويض',
    ];

    /** @return array<int, array> مفتاح = رقم صف الإكسيل */
    public function read(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);

        if (! in_array(self::SHEET, $reader->listWorksheetNames($path), true)) {
            throw new ImportException('الملف لا يحتوي على شيت باسم «'.self::SHEET.'».');
        }

        $reader->setLoadSheetsOnly([self::SHEET]);
        $spreadsheet = $reader->load($path);
        // قيم خام: التواريخ تصل كأرقام إكسيل فلا تضيع أجزاء الثانية
        $rows = $spreadsheet->getSheetByName(self::SHEET)->toArray(null, false, false, false);
        $spreadsheet->disconnectWorksheets();

        $problems = [];
        foreach (self::HEADERS as $i => $expected) {
            $actual = trim((string) ($rows[0][$i] ?? ''));
            if ($actual !== $expected) {
                $problems[] = 'العمود رقم '.($i + 1)." المتوقع «{$expected}» والموجود «{$actual}».";
            }
        }
        if ($problems) {
            throw new ImportException('هيكل الملف لا يطابق المتوقع، لم يُكتب أي شيء.', $problems);
        }

        $data = [];
        foreach (array_slice($rows, 1, null, true) as $i => $cells) {
            $data[$i + 1] = $cells;
        }

        return $data;
    }
}
