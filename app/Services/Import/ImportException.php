<?php

namespace App\Services\Import;

use RuntimeException;

/** خطأ متوقع في الملف (هيكل أو بيانات) يُعرض للمستخدم كما هو. */
class ImportException extends RuntimeException
{
    /** @param string[] $details */
    public function __construct(string $message, public readonly array $details = [])
    {
        parent::__construct($message);
    }
}
