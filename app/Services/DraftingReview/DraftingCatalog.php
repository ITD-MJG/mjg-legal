<?php

namespace App\Services\DraftingReview;

use App\Models\Agreement;
use App\Models\DocumentType;

class DraftingCatalog
{
    public function parentOptions(?int $excludeId = null): array
    {
        $query = Agreement::where('doc_type', DocumentType::DRAFTING_REVIEW)
            ->whereNotNull('document_number')
            ->whereRaw("TRIM(document_number) != ''");

        if ($excludeId !== null && $excludeId > 0) {
            $query->where('id', '!=', $excludeId);
        }

        $rows = $query->get(['id', 'uuid', 'document_number', 'customer', 'product_description', 'department', 'form_of_agreement'])
            ->map->toArray()
            ->all();

        return DraftingSort::sortRows($rows, [], false);
    }

    public function docMapAndSuggestions(array $rows = []): array
    {
        $allDrafting = Agreement::where('doc_type', DocumentType::DRAFTING_REVIEW)
            ->get(['id', 'uuid', 'document_number', 'customer', 'product_description', 'department', 'form_of_agreement', 'parent_agreement_id'])
            ->map->toArray()
            ->all();

        $docMap = [];
        $allDocNos = [];
        foreach ($allDrafting as $item) {
            $docMap[(int) $item['id']] = $item;
            $docNo = trim((string) ($item['document_number'] ?? ''));
            if ($docNo !== '') {
                $allDocNos[] = $docNo;
            }
        }

        $suggestions = [];
        foreach ($rows as $row) {
            $rowId = (int) ($row['id'] ?? 0);
            $parentId = (int) ($row['parent_agreement_id'] ?? 0);
            if ($rowId > 0 && $parentId > 0 && isset($docMap[$parentId])) {
                $parentDocNo = trim((string) ($docMap[$parentId]['document_number'] ?? ''));
                if ($parentDocNo !== '') {
                    $suggestions[$rowId] = ChildDocNumberSuggester::suggest($parentDocNo, $allDocNos);
                }
            }
        }

        return [
            'doc_map' => $docMap,
            'all_doc_nos' => $allDocNos,
            'suggestions' => $suggestions,
        ];
    }

    public function resolveParentId(mixed $rawParentId, ?int $selfId = null): ?int
    {
        $parentId = (int) $rawParentId;
        if ($parentId <= 0 || ($selfId !== null && $parentId === $selfId)) {
            return null;
        }

        return Agreement::where('id', $parentId)
            ->where('doc_type', DocumentType::DRAFTING_REVIEW)
            ->exists() ? $parentId : null;
    }

    public function nextNumbers(): array
    {
        $maxCoop = (int) (Agreement::where('doc_type', DocumentType::COOPERATION)->orWhereNull('doc_type')->max('no_urut_dokumen') ?? 730);
        $maxCompany = (int) (Agreement::where('doc_type', DocumentType::COMPANY)->max('no_urut_dokumen') ?? 184);
        $maxPrincipal = (int) (Agreement::where('doc_type', DocumentType::PRINCIPAL)->max('no_urut_dokumen') ?? 0);
        $maxDrafting = (int) (Agreement::where('doc_type', DocumentType::DRAFTING_REVIEW)->max('no_urut_dokumen') ?? 0);

        $numbers = [
            DocumentType::COOPERATION => $maxCoop + 1,
            DocumentType::COMPANY => $maxCompany + 1,
            DocumentType::PRINCIPAL => $maxPrincipal + 1,
            DocumentType::DRAFTING_REVIEW => $maxDrafting + 1,
        ];

        $customCodes = DocumentType::active()
            ->whereNotIn('code', array_keys($numbers))
            ->orderBy('id')
            ->pluck('code')
            ->all();

        foreach ($customCodes as $code) {
            $max = (int) (Agreement::where('doc_type', $code)->max('no_urut_dokumen') ?? 0);
            $numbers[$code] = $max + 1;
        }

        return $numbers;
    }
}
