<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Helper aritmatika presisi tinggi (tanpa float) untuk uang (2 desimal) dan berat (3 desimal).
 */
class Money
{
    public static function decimal(string|int $value): BigDecimal
    {
        return BigDecimal::of((string) $value);
    }

    /**
     * Pembulatan rupiah standar: ROUND_HALF_UP 2 desimal.
     */
    public static function roundRupiah(string|int|BigDecimal $value): string
    {
        $dec = $value instanceof BigDecimal ? $value : self::decimal($value);

        return (string) $dec->toScale(2, RoundingMode::HALF_UP);
    }

    /**
     * Format berat tepat 3 desimal.
     */
    public static function formatWeight(string|int|BigDecimal $value): string
    {
        $dec = $value instanceof BigDecimal ? $value : self::decimal($value);

        return (string) $dec->toScale(3, RoundingMode::HALF_UP);
    }

    public static function add(string|int $a, string|int $b, int $scale = 2): string
    {
        return (string) self::decimal($a)->plus(self::decimal($b))->toScale($scale, RoundingMode::HALF_UP);
    }

    public static function sub(string|int $a, string|int $b, int $scale = 2): string
    {
        return (string) self::decimal($a)->minus(self::decimal($b))->toScale($scale, RoundingMode::HALF_UP);
    }

    public static function mul(string|int $a, string|int $b, int $scale = 2): string
    {
        return (string) self::decimal($a)->multipliedBy(self::decimal($b))->toScale($scale, RoundingMode::HALF_UP);
    }

    public static function compare(string|int $a, string|int $b): int
    {
        return self::decimal($a)->compareTo(self::decimal($b));
    }
}
