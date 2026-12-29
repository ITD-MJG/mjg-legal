<?php

namespace App\Services\Agreements;

use App\Enums\ProcessStatus;
use App\Models\Agreement;
use App\Models\Company;
use App\Models\DocumentType;
use Illuminate\Support\Carbon;

class AgreementPresenter
{
    private DateFormatter $dates;

    private ExpiryCalculator $expiry;

    public function __construct(?DateFormatter $dates = null, ?ExpiryCalculator $expiry = null)
    {
        $this->dates = $dates ?? new DateFormatter;
        $this->expiry = $expiry ?? new ExpiryCalculator;
    }

    public function presentRows(array $rows, array $docMap, array $suggestions, string $userCode): array
    {
        $uCode = strtoupper(trim($userCode));
        $typeTitles = DocumentType::query()->pluck('title', 'code')->all();

        // Companies without departments are identified by their own code.
        $companyCodes = Company::doesntHave('departments')->pluck('kode_company', 'nama_company')->all();

        $usedBy = Agreement::whereIn('drafting_review_id', array_column($rows, 'id'))
            ->get(['uuid', 'document_number', 'document_title', 'drafting_review_id'])
            ->keyBy('drafting_review_id');

        return array_map(function ($row) use ($companyCodes, $docMap, $suggestions, $uCode, $typeTitles, $usedBy) {
            $row = (array) $row;
            $isNa = ! empty($row['expiry_date_na']) || empty($row['expiry_date']);
            $expInfo = $this->expiry->expiryInfo($row['expiry_date'] ?? null, $isNa);

            $processCode = strtoupper(trim((string) ($row['status_proses'] ?? '')));
            if ($processCode === '') {
                $processCode = ProcessStatus::PENGAJUAN->value;
            }
            $process = ProcessStatus::tryFrom($processCode) ?? ProcessStatus::PENGAJUAN;
            $statusMeta = $process->meta();

            $typeCode = strtoupper(trim((string) ($row['doc_type'] ?? '')));
            if ($typeCode === '') {
                $typeCode = DocumentType::COOPERATION;
            }
            $typeLabel = $typeTitles[$typeCode] ?? $typeCode;

            $rowClass = $expInfo['row_class'] ?? 'row-active';

            $row['expiry_info'] = $expInfo;
            $row['status_meta'] = $statusMeta;
            $row['type_label'] = $typeLabel;
            $row['row_class'] = $rowClass;
            $row['org_code'] = $companyCodes[$row['company_name'] ?? ''] ?? $row['department'] ?? '';
            $createdAt = empty($row['created_at']) ? null : Carbon::parse($row['created_at']);
            $row['created_date'] = $createdAt ? DateFormatter::human($createdAt->getTimestamp()) : '';
            $row['requested_formatted'] = strtoupper($this->dates->formatOptional($row['requested_date'] ?? null, '-'));
            $row['effective_formatted'] = $this->dates->format(
                $row['effective_date'] ?? null,
                ! empty($row['effective_date_na'])
            );
            $row['expiry_formatted'] = $this->dates->format($row['expiry_date'] ?? null, $isNa);
            $row['status_label'] = $statusMeta['label'];
            $row['status_badge_class'] = $statusMeta['badge_class'] ?? '';
            $row['parent_doc'] = ! empty($row['parent_agreement_id'])
                ? ($docMap[(int) $row['parent_agreement_id']] ?? null)
                : null;
            $document = $usedBy->get($row['id'] ?? 0);
            $row['used_by'] = $document ? ['uuid' => $document->uuid, 'label' => $document->label()] : null;
            $row['suggested_child_doc_no'] = $suggestions[(int) ($row['id'] ?? 0)] ?? null;
            $row['is_canceled'] = $process === ProcessStatus::CANCELED;
            $row['updated_by_me'] = isset($row['created_by_code'])
                && strtoupper((string) $row['created_by_code']) === $uCode;

            return $row;
        }, $rows);
    }
}
