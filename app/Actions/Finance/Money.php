<?php

namespace App\Actions\Finance;

class Money
{
    public const string PATTERN = '/^-?\d{1,9}(\.\d{1,2})?$/';

    public static function toMinor(string $value): int
    {
        [$whole, $fraction] = array_pad(explode('.', ltrim($value, '-'), 2), 2, '');
        $minor = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');

        return str_starts_with($value, '-') ? -$minor : $minor;
    }
}
