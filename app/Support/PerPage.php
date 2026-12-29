<?php

namespace App\Support;

final class PerPage
{
    public const OPTIONS = [5, 10, 25, 50, 0];

    public const DEFAULT = 10;

    public const ALL = 0;

    public static function normalize(int $value): int
    {
        return in_array($value, self::OPTIONS, true) ? $value : self::DEFAULT;
    }

    public static function size(int $perPage, int $total): int
    {
        return $perPage > 0 ? $perPage : max(1, $total);
    }
}
