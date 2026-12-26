<?php

namespace App\Services\Agreements;

class DateFormatter
{
    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    private const INDONESIAN_MONTHS = ['mei' => 'May', 'agu' => 'Aug', 'okt' => 'Oct', 'des' => 'Dec'];

    /** Display form with Indonesian month names, e.g. "21 Des 2026". */
    public static function human(int $timestamp): string
    {
        return date('d ', $timestamp).self::MONTHS[(int) date('n', $timestamp) - 1].date(' Y', $timestamp);
    }

    public function parse(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || $value === '0000-00-00' || strtoupper($value) === 'N/A') {
            return null;
        }

        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $value, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return $value;
        }

        $timestamp = strtotime((string) preg_replace_callback(
            '/\b(mei|agu|okt|des)\b/i',
            fn (array $m): string => self::INDONESIAN_MONTHS[strtolower($m[1])],
            $value
        ));

        return $timestamp === false ? null : date('Y-m-d', $timestamp);
    }

    public function formatInput(?string $value, string $fallback = ''): string
    {
        $parsed = $this->parse($value);

        return $parsed === null ? $fallback : date('d/m/Y', strtotime($parsed));
    }

    public function format(?string $date, bool $isNa = false): string
    {
        if ($isNa || $date === null || trim($date) === '' || trim($date) === '0000-00-00') {
            return 'N/A';
        }

        $normalized = $this->parse($date) ?? $date;
        $timestamp = strtotime($normalized);

        return $timestamp === false ? 'N/A' : self::human($timestamp);
    }

    public function isNa(?string $value): bool
    {
        return strtoupper(trim((string) $value)) === 'N/A';
    }

    public function formatOptionalInput(?string $value): string
    {
        $raw = trim((string) $value);

        if ($raw === '' || $this->isNa($raw)) {
            return '';
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $out = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if ($this->isNa($line)) {
                $out[] = 'N/A';

                continue;
            }
            $formatted = $this->formatInput($line, '');
            if ($formatted !== '') {
                $out[] = $formatted;
            }
        }

        return implode("\n", $out);
    }

    public function formatOptional(?string $value, string $emptyText = '-'): string
    {
        $raw = trim((string) $value);

        if ($raw === '') {
            return $emptyText;
        }
        if ($this->isNa($raw)) {
            return 'N/A';
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $out = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if ($this->isNa($line)) {
                $out[] = 'N/A';

                continue;
            }
            $parsed = $this->parse($line);
            $out[] = $parsed !== null ? $this->format($parsed) : strtoupper($line);
        }

        return $out === [] ? $emptyText : implode("\n", $out);
    }

    public function createdByStamp(string $code, ?string $date = null): string
    {
        $code = strtoupper(trim($code));
        $normalized = $date ? ($this->parse($date) ?? $date) : null;
        $timestamp = $normalized ? (strtotime($normalized) ?: time()) : time();

        return $code.', '.self::human($timestamp);
    }
}
