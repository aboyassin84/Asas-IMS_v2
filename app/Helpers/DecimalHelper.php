<?php
// app/Helpers/DecimalHelper.php

namespace App\Helpers;

class DecimalHelper
{
    const PRECISION = 3;

    /**
     * جمع قيمتين مع التقريب إلى 3 منازل
     */
    public static function add($a, $b): float
    {
        return round(floatval($a) + floatval($b), self::PRECISION);
    }

    /**
     * طرح قيمتين مع التقريب إلى 3 منازل
     */
    public static function subtract($a, $b): float
    {
        return round(floatval($a) - floatval($b), self::PRECISION);
    }

    /**
     * ضرب قيمتين مع التقريب إلى 3 منازل
     */
    public static function multiply($a, $b): float
    {
        return round(floatval($a) * floatval($b), self::PRECISION);
    }

    /**
     * قسمة قيمتين مع التقريب إلى 3 منازل
     */
    public static function divide($a, $b): float
    {
        if (floatval($b) == 0) {
            return 0.0;
        }
        return round(floatval($a) / floatval($b), self::PRECISION);
    }

    /**
     * التحقق من تساوي قيمتين مع مراعاة الدقة
     */
    public static function equals($a, $b): bool
    {
        return abs(floatval($a) - floatval($b)) < pow(10, -self::PRECISION);
    }

    /**
     * تنسيق القيمة لعرضها
     */
    public static function format($value): string
    {
        return number_format(floatval($value), self::PRECISION, '.', '');
    }

    /**
     * تحويل القيمة إلى float مع التأكد من الدقة
     */
    public static function toFloat($value): float
    {
        return round(floatval($value), self::PRECISION);
    }

    /**
     * حساب الإجمالي (الكمية × السعر)
     */
    public static function calculateTotal($quantity, $unitPrice): float
    {
        return self::multiply($quantity, $unitPrice);
    }
}