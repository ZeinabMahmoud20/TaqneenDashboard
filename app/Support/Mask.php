<?php

namespace App\Support;

class Mask
{
    /** يُبقي آخر $keep رموز فقط: ••••••123 */
    public static function partial(?string $v, int $keep = 3): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        $len = mb_strlen($v);
        if ($len <= $keep) {
            return str_repeat('•', $len);
        }
        return str_repeat('•', $len - $keep).mb_substr($v, -$keep);
    }

    /** الاسم: أول حرف فقط */
    public static function name(?string $v): ?string
    {
        return ($v === null || $v === '') ? null : mb_substr($v, 0, 1).'••••••';
    }
}
