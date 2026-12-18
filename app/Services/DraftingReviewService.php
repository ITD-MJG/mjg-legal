<?php

namespace App\Services;

use App\Models\Agreement;
use App\Models\AgreementHistory;
use Illuminate\Http\Request;

class DraftingReviewService
{
    public function logHistory(int $agreementId, int $userId, string $kodeSingkatan, string $tanggalInput, string $catatan, string $aksi): void
    {
        try {
            AgreementHistory::create([
                'agreement_id'   => $agreementId,
                'user_id'        => $userId,
                'kode_singkatan' => $kodeSingkatan,
                'tanggal_input'  => $tanggalInput,
                'catatan'        => $catatan,
                'aksi'           => $aksi,
            ]);
        } catch (\Throwable $e) {
            try {
                AgreementHistory::create([
                    'agreement_id'   => $agreementId,
                    'user_id'        => $userId,
                    'kode_singkatan' => $kodeSingkatan,
                    'tanggal_input'  => $tanggalInput,
                    'catatan'        => $catatan,
                    'aksi'           => 'EDIT',
                ]);
            } catch (\Throwable $e2) {
            }
        }
    }

    public function getDraftingDocMapAndSuggestions(array $rows = []): array
    {
        $allDr = Agreement::where('doc_type', 'DRAFTING_REVIEW')
            ->get(['id', 'document_number', 'customer', 'product_description', 'department', 'form_of_agreement', 'parent_agreement_id'])
            ->map->toArray()
            ->all();

        $docMap = [];
        $allDocNos = [];
        foreach ($allDr as $item) {
            $docMap[(int) $item['id']] = $item;
            $dNo = trim((string) ($item['document_number'] ?? ''));
            if ($dNo !== '') {
                $allDocNos[] = $dNo;
            }
        }

        $suggestions = [];
        foreach ($rows as $row) {
            $rId = (int) ($row['id'] ?? 0);
            $pId = (int) ($row['parent_agreement_id'] ?? 0);
            if ($rId > 0 && $pId > 0 && isset($docMap[$pId])) {
                $pDocNo = trim((string) ($docMap[$pId]['document_number'] ?? ''));
                if ($pDocNo !== '') {
                    $suggestions[$rId] = suggest_next_child_doc_number($pDocNo, $allDocNos);
                }
            }
        }

        return [
            'doc_map'     => $docMap,
            'all_doc_nos' => $allDocNos,
            'suggestions' => $suggestions,
        ];
    }

    public function getDraftingParentOptions(?int $excludeId = null): array
    {
        $query = Agreement::where('doc_type', 'DRAFTING_REVIEW')
            ->whereNotNull('document_number')
            ->whereRaw("TRIM(document_number) != ''");

        if ($excludeId !== null && $excludeId > 0) {
            $query->where('id', '!=', $excludeId);
        }

        $rows = $query->get(['id', 'document_number', 'customer', 'product_description', 'department', 'form_of_agreement'])
            ->map->toArray()
            ->all();

        usort($rows, fn ($a, $b) => compare_drafting_review_rows($a, $b, [], false));
        return $rows;
    }

    public function resolveValidatedParentId(Request $request, ?int $selfId = null): ?int
    {
        $rawParent = (int) $request->input('parent_agreement_id', 0);
        if ($rawParent <= 0 || ($selfId !== null && $rawParent === $selfId)) {
            return null;
        }
        $exists = Agreement::where('id', $rawParent)->where('doc_type', 'DRAFTING_REVIEW')->exists();
        return $exists ? $rawParent : null;
    }

    public function saveDocumentNumberFromSuperadmin(Agreement $agr, string $docNo, array $user): void
    {
        $uId   = (int) ($user['id'] ?? 0);
        $uCode = strtoupper((string) ($user['kode_singkatan'] ?? 'FJR'));
        $stamp = format_created_by_stamp($uCode, date('Y-m-d'));

        $logLama  = trim((string) $agr->created_by_log);
        $linesLog = array_map('trim', explode("\n", $logLama));
        $logFinal = in_array($stamp, $linesLog, true)
            ? $logLama
            : ($logLama !== '' ? ($logLama . "\n" . $stamp) : $stamp);

        $agr->update([
            'document_number' => $docNo,
            'created_by_log'  => $logFinal,
        ]);

        $this->logHistory(
            (int) $agr->id,
            $uId,
            $uCode,
            date('Y-m-d'),
            "Document Number diisi oleh Bu Fajar ({$uCode}): {$docNo}",
            'FILL_DOC_NO'
        );
    }

    public function extractDraftingReviewPayload(Request $request): array
    {
        $dateFields = [
            'requested_date'           => 'requested_date_na',
            'review_sent_1'            => 'review_sent_1_na',
            'review_received_1'        => 'review_received_1_na',
            'review_sent_2'            => 'review_sent_2_na',
            'review_received_2'        => 'review_received_2_na',
            'approval_print_date'      => 'approval_print_date_na',
            'approval_signed_mjg_date' => 'approval_signed_mjg_date_na',
            'approval_sent_date'       => 'approval_sent_date_na',
            'archived_lac_date'        => 'archived_lac_date_na',
        ];

        $data = [
            'form_of_agreement' => trim((string) $request->input('form_of_agreement', '')) ?: null,
        ];
        $invalid = false;

        foreach ($dateFields as $field => $naField) {
            if ($request->has($naField)) {
                $data[$field] = 'N/A';
                continue;
            }
            $rawVal = trim((string) $request->input($field, ''));
            if ($rawVal === '') {
                $data[$field] = null;
                continue;
            }
            if (strtoupper($rawVal) === 'N/A') {
                $data[$field] = 'N/A';
                continue;
            }
            $lines = preg_split('/\r\n|\r|\n/', $rawVal) ?: [];
            $parsedLines = [];
            foreach ($lines as $line) {
                $t = trim($line);
                if ($t === '') {
                    continue;
                }
                if (strtoupper($t) === 'N/A') {
                    $parsedLines[] = 'N/A';
                    continue;
                }
                $parsed = parse_date_medquest($t);
                if ($parsed === null) {
                    $invalid = true;
                } else {
                    $parsedLines[] = $parsed;
                }
            }
            $data[$field] = !empty($parsedLines) ? implode("\n", $parsedLines) : null;
        }

        return [
            'data'    => $data,
            'invalid' => $invalid,
        ];
    }
}
