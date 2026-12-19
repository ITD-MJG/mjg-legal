<?php

namespace App\Services\DraftingReview;

class DraftingSort
{
    public static function parseDocNumberParts(?string $documentNumber): ?array
    {
        $raw = trim((string) $documentNumber);
        if ($raw === '' || strtoupper($raw) === 'N/A') {
            return null;
        }

        if (preg_match('/^\s*(\d+)(?:[.-](\d+))?(?:[.-](\d+))?/', $raw, $m)) {
            return [(int) $m[1], (int) ($m[2] ?? 0), (int) ($m[3] ?? 0)];
        }

        return null;
    }

    public static function buildTuple(array $row, array $docMapById = [], bool $pendingAtTop = true): array
    {
        $docNo = trim((string) ($row['document_number'] ?? ''));
        $parts = self::parseDocNumberParts($docNo);
        $id = (int) ($row['id'] ?? 0);

        if ($parts !== null) {
            return [0, $parts[0], $parts[1], $parts[2], 0, strtolower($docNo), $id];
        }

        $parentId = (int) ($row['parent_agreement_id'] ?? 0);
        if ($parentId > 0 && isset($docMapById[$parentId])) {
            $parentParts = self::parseDocNumberParts((string) ($docMapById[$parentId]['document_number'] ?? ''));
            if ($parentParts !== null) {
                return [0, $parentParts[0], $parentParts[1], $parentParts[2], 1, '', $id];
            }
        }

        if ($docNo !== '' && strtoupper($docNo) !== 'N/A') {
            return [1, 0, 0, 0, 0, strtolower($docNo), $id];
        }

        return [$pendingAtTop ? -1 : 2, 0, 0, 0, 0, '', -$id];
    }

    public static function compareRows(array $a, array $b, array $docMapById = [], bool $pendingAtTop = true): int
    {
        return self::buildTuple($a, $docMapById, $pendingAtTop) <=> self::buildTuple($b, $docMapById, $pendingAtTop);
    }

    public static function sortRows(array $rows, array $docMapById = [], bool $pendingAtTop = true): array
    {
        usort($rows, fn (array $a, array $b) => self::compareRows($a, $b, $docMapById, $pendingAtTop));

        return $rows;
    }
}
