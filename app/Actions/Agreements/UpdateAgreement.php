<?php

namespace App\Actions\Agreements;

use App\Enums\NotificationMilestone;
use App\Enums\ProcessStatus;
use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\DocumentType;
use App\Models\EmailNotification;
use App\Models\User;
use App\Services\Agreements\StatusWorkflow;
use App\Services\Agreements\DateFormatter;
use App\Services\Agreements\ExpiryCalculator;
use App\Services\DraftingReview\DraftingCatalog;
use App\Services\DraftingReview\DraftingPayload;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateAgreement
{
    private const NOTIF_COLUMNS = [
        'notif_h90_sent_at',
        'notif_h60_sent_at',
        'notif_h30_sent_at',
        'notif_h14_sent_at',
        'notif_h7_sent_at',
        'notif_h3_sent_at',
        'notif_h1_sent_at',
        'notif_h0_sent_at',
    ];

    public function __construct(
        private readonly DateFormatter $dates,
        private readonly DraftingPayload $draftingPayload,
        private readonly DraftingCatalog $catalog,
        private readonly AgreementFileStore $files,
        private readonly NotificationDispatcher $notifications,
        private readonly ExpiryCalculator $expiry,
    ) {}

    public function execute(Agreement $agreement, array $input, User $user, ?UploadedFile $file = null): Agreement
    {
        if (! $user->can('update', $agreement)) {
            throw new AuthorizationException('Anda tidak berwenang melakukan tindakan ini.');
        }

        $data = $agreement->toArray();
        $userCode = strtoupper(trim((string) $user->kode_singkatan));
        $docType = strtoupper(trim((string) ($data['doc_type'] ?? DocumentType::COOPERATION)));

        $department = strtoupper(trim((string) (array_key_exists('department', $input) ? $input['department'] : ($data['department'] ?? ''))));
        $noUrutRaw = array_key_exists('no_urut_dokumen', $input) ? trim((string) ($input['no_urut_dokumen'] ?? '')) : '';
        $noUrut = $noUrutRaw !== '' ? (int) $noUrutRaw : ($data['no_urut_dokumen'] ?? null);

        $hasDocNumber = array_key_exists('document_number', $input);
        $rawDocNumber = $hasDocNumber ? trim((string) ($input['document_number'] ?? '')) : trim((string) ($data['document_number'] ?? ''));
        $documentNumber = $docType === DocumentType::DRAFTING_REVIEW
            ? ($user->isPrivileged() ? $rawDocNumber : (string) ($data['document_number'] ?? ''))
            : ($hasDocNumber ? ($rawDocNumber ?: 'N/A') : (string) ($data['document_number'] ?? 'N/A'));

        $documentTitle = trim((string) (array_key_exists('document_title', $input) ? $input['document_title'] : ($data['document_title'] ?? '')));
        $companyName = trim((string) (array_key_exists('company_name', $input) ? $input['company_name'] : ($data['company_name'] ?? '')));
        if ($companyName === 'OTHER') {
            $companyName = trim((string) ($input['custom_company'] ?? ''));
        }
        $issuedBy = trim((string) (array_key_exists('issued_by', $input) ? $input['issued_by'] : ($data['issued_by'] ?? '')));
        $principalName = trim((string) (array_key_exists('principal_name', $input) ? $input['principal_name'] : ($data['principal_name'] ?? '')));
        $customer = trim((string) (array_key_exists('customer', $input) ? $input['customer'] : ($data['customer'] ?? '')));
        $productDescription = trim((string) (array_key_exists('product_description', $input) ? $input['product_description'] : ($data['product_description'] ?? '')));
        $serialNumber = array_key_exists('serial_number', $input)
            ? (trim((string) ($input['serial_number'] ?? '')) ?: 'N/A')
            : (string) ($data['serial_number'] ?? 'N/A');

        $draftingPayload = [];
        if ($docType === DocumentType::COMPANY) {
            $customer = $issuedBy !== '' ? $issuedBy : 'Original Company Document';
            $productDescription = $documentTitle;
        } elseif ($docType === DocumentType::PRINCIPAL) {
            $customer = $principalName !== '' ? $principalName : $issuedBy;
            $productDescription = $documentTitle;
        } elseif ($docType === DocumentType::DRAFTING_REVIEW) {
            if ($customer === '' || $productDescription === '') {
                throw ValidationException::withMessages([
                    'drafting' => ['Untuk Log Permintaan Penyusunan atau Review, lengkapi Nama pelanggan dan Produk.'],
                ]);
            }
            $extracted = $this->draftingPayload->extract($input);
            if ($extracted['invalid']) {
                throw ValidationException::withMessages([
                    'doc_type' => ['Format tanggal Review / Persetujuan / Arsip tidak valid. Gunakan dd/mm/yyyy.'],
                ]);
            }
            $draftingPayload = $extracted['data'];
            $draftingPayload['parent_agreement_id'] = $this->catalog->resolveParentId($input['parent_agreement_id'] ?? null, $agreement->id);
        }

        if ($docType === DocumentType::DRAFTING_REVIEW) {
            $effectiveDateNa = 1;
            $effectiveDate = null;
            $expiryDateNa = 1;
            $expiryDate = null;
        } else {
            $hasEffective = array_key_exists('effective_date', $input) || array_key_exists('effective_date_na', $input);
            if (! $hasEffective) {
                $effectiveDate = $data['effective_date'] ?? null;
                $effectiveDateNa = ! empty($data['effective_date_na']) ? 1 : 0;
            } else {
                $effectiveDateNa = array_key_exists('effective_date_na', $input) && $input['effective_date_na'] !== null ? 1 : 0;
                if ($effectiveDateNa) {
                    $effectiveDate = null;
                } else {
                    $rawEffective = trim((string) (array_key_exists('effective_date', $input) ? $input['effective_date'] : ($data['effective_date'] ?? '')));
                    $effectiveDate = $this->dates->parse($rawEffective);
                    if ($rawEffective !== '' && $effectiveDate === null) {
                        throw ValidationException::withMessages([
                            'effective_date' => ['Format tanggal berlaku tidak valid. Gunakan dd/mm/yyyy.'],
                        ]);
                    }
                    if ($effectiveDate === null) {
                        $effectiveDateNa = 1;
                    }
                }
            }

            $hasExpiry = array_key_exists('expiry_date', $input) || array_key_exists('expiry_date_na', $input);
            if (! $hasExpiry) {
                $expiryDate = $data['expiry_date'] ?? null;
                $expiryDateNa = ! empty($data['expiry_date_na']) ? 1 : 0;
            } else {
                $expiryDateNa = array_key_exists('expiry_date_na', $input) && $input['expiry_date_na'] !== null ? 1 : 0;
                if ($expiryDateNa) {
                    $expiryDate = null;
                } else {
                    $rawExpiry = trim((string) (array_key_exists('expiry_date', $input) ? $input['expiry_date'] : ($data['expiry_date'] ?? '')));
                    $expiryDate = $this->dates->parse($rawExpiry);
                    if ($rawExpiry !== '' && $expiryDate === null) {
                        throw ValidationException::withMessages([
                            'expiry_date' => ['Format tanggal kedaluwarsa tidak valid. Gunakan dd/mm/yyyy.'],
                        ]);
                    }
                    if ($expiryDate === null) {
                        $expiryDateNa = 1;
                    }
                }
            }
        }

        $note = array_key_exists('note', $input)
            ? (trim((string) ($input['note'] ?? '')) ?: 'N/A')
            : ($data['note'] ?? null);
        $createdByLog = trim((string) (array_key_exists('created_by_log', $input) ? $input['created_by_log'] : ($data['created_by_log'] ?? '')));
        if ($this->hasFlag($input, 'append_my_stamp')) {
            $stamp = $this->dates->createdByStamp($userCode, date('Y-m-d'));
            $lines = array_map('trim', explode("\n", $createdByLog));
            if (! in_array($stamp, $lines, true)) {
                $createdByLog = $createdByLog !== '' ? $createdByLog."\n".$stamp : $stamp;
            }
        }

        $statusProses = strtoupper(trim((string) (array_key_exists('status_proses', $input)
            ? $input['status_proses']
            : ($data['status_proses'] ?? ProcessStatus::PENGAJUAN->value))));
        $allowedStatuses = $docType === DocumentType::DRAFTING_REVIEW
            ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED']
            : ['PENGAJUAN', 'BERJALAN', 'SELESAI'];
        if (! in_array($statusProses, $allowedStatuses, true)) {
            $statusProses = 'PENGAJUAN';
        }

        if ($statusProses === 'SELESAI') {
            $existingTanggalSelesai = $data['tanggal_selesai'] ?? null;
            if (! empty($input['tanggal_selesai'])) {
                $tanggalSelesai = $this->dates->parse((string) $input['tanggal_selesai']) ?? $existingTanggalSelesai ?? date('Y-m-d');
            } else {
                $tanggalSelesai = $existingTanggalSelesai ?? date('Y-m-d');
            }
        } else {
            $tanggalSelesai = null;
        }

        $updatePayload = array_merge([
            'status_proses' => $statusProses,
            'tanggal_selesai' => $tanggalSelesai,
            'no_urut_dokumen' => $noUrut,
            'department' => $department,
            'company_name' => $companyName ?: null,
            'document_title' => $documentTitle ?: null,
            'document_number' => $documentNumber,
            'issued_by' => $issuedBy ?: null,
            'principal_name' => $principalName ?: null,
            'customer' => $customer,
            'product_description' => $productDescription,
            'serial_number' => $serialNumber,
            'effective_date' => $effectiveDate,
            'effective_date_na' => $effectiveDateNa,
            'expiry_date' => $expiryDate,
            'expiry_date_na' => $expiryDateNa,
            'note' => $note,
            'created_by_log' => $createdByLog,
        ], $draftingPayload);

        $oldDocNumber = trim((string) ($data['document_number'] ?? ''));
        $oldStatus = strtoupper(trim((string) ($data['status_proses'] ?? ProcessStatus::PENGAJUAN->value)));
        $existingExpiry = $data['expiry_date'] ?? null;

        DB::transaction(function () use ($agreement, $updatePayload, $existingExpiry, $expiryDate, $file, $user, $userCode, $docType, $documentNumber, $oldDocNumber, $oldStatus, $statusProses, $tanggalSelesai): void {
            $expiryChanged = $expiryDate !== $existingExpiry;
            if ($expiryChanged) {
                foreach (self::NOTIF_COLUMNS as $column) {
                    $updatePayload[$column] = null;
                }
                EmailNotification::where('agreement_id', $agreement->id)->delete();
            }

            $before = $agreement->getAttributes();
            $agreement->update($updatePayload);

            if ($file !== null) {
                $this->files->store($agreement, $file);
            }

            $today = date('Y-m-d');

            AgreementHistory::create([
                'agreement_id' => $agreement->id,
                'user_id' => $user->id,
                'kode_singkatan' => $userCode,
                'tanggal_input' => $today,
                'catatan' => 'Rincian dokumen diperbarui.',
                'aksi' => 'EDIT',
            ]);

            if ($docType === DocumentType::DRAFTING_REVIEW
                && $user->isPrivileged()
                && trim($documentNumber) !== ''
                && $documentNumber !== $oldDocNumber) {
                AgreementHistory::create([
                    'agreement_id' => $agreement->id,
                    'user_id' => $user->id,
                    'kode_singkatan' => $userCode,
                    'tanggal_input' => $today,
                    'catatan' => "Nomor dokumen diisi/diperbarui oleh Bu Fajar ({$userCode}): {$documentNumber}",
                    'aksi' => 'FILL_DOC_NO',
                ]);
            }

            if ($statusProses !== $oldStatus) {
                $oldLabel = ProcessStatus::tryFrom($oldStatus)?->label() ?? $oldStatus;
                $newLabel = ProcessStatus::tryFrom($statusProses)?->label() ?? $statusProses;
                $message = "Status diubah dari [{$oldLabel}] menjadi [{$newLabel}].";
                if ($statusProses === 'SELESAI' && $tanggalSelesai) {
                    $message .= ' (Tanggal selesai: '.$this->dates->format($tanggalSelesai).')';
                }
                AgreementHistory::create([
                    'agreement_id' => $agreement->id,
                    'user_id' => $user->id,
                    'kode_singkatan' => $userCode,
                    'tanggal_input' => $today,
                    'catatan' => $message,
                    'aksi' => 'STATUS_'.$statusProses,
                ]);
            } else {
                // A status picked by hand wins over the automatic step.
                app(StatusWorkflow::class)->advance($agreement, $before, $user, $file !== null);
            }
        });

        $agreement->refresh();

        if (! $expiryDateNa && $expiryDate && $agreement->status_proses !== 'CANCELED') {
            try {
                $days = $this->expiry->daysUntilExpiry($expiryDate);
                $milestone = NotificationMilestone::resolveForDays($days);
                if ($milestone !== null) {
                    $this->notifications->dispatchAgreementNotification($agreement, $milestone->value, false);
                }
            } catch (\Throwable) {
            }
        }

        return $agreement;
    }

    private function hasFlag(array $input, string $key): bool
    {
        if (! array_key_exists($key, $input)) {
            return false;
        }

        $value = $input[$key];

        return $value !== null && $value !== false && $value !== '' && $value !== 0 && $value !== '0';
    }
}
