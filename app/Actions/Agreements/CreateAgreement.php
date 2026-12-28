<?php

namespace App\Actions\Agreements;

use App\Enums\HistoryAction;
use App\Enums\NotificationMilestone;
use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\Department;
use App\Models\DocumentType;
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

class CreateAgreement
{
    public function __construct(
        private readonly DateFormatter $dates,
        private readonly DraftingPayload $draftingPayload,
        private readonly DraftingCatalog $catalog,
        private readonly AgreementFileStore $files,
        private readonly NotificationDispatcher $notifications,
        private readonly ExpiryCalculator $expiry,
    ) {}

    public function execute(array $input, User $user, ?UploadedFile $file = null): Agreement
    {
        $docType = strtoupper(trim((string) ($input['doc_type'] ?? DocumentType::COOPERATION)));

        if (! $user->can('create', [Agreement::class, $docType])) {
            throw new AuthorizationException('Anda tidak berwenang melakukan tindakan ini.');
        }

        $userCode = strtoupper((string) $user->kode_singkatan);
        $nextNums = $this->catalog->nextNumbers();

        $department = strtoupper(trim((string) ($input['department'] ?? 'LAC')));
        $customDept = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) ($input['custom_dept'] ?? ''))));
        if ($department === 'OTHER' && $customDept !== '' && $user->isPrivileged()) {
            $department = $customDept;
            Department::firstOrCreate(['kode_dept' => $department], ['nama_dept' => $department.' Division']);
        }

        $noUrut = array_key_exists('no_urut_dokumen', $input)
            && $input['no_urut_dokumen'] !== null
            && $input['no_urut_dokumen'] !== ''
            ? (int) $input['no_urut_dokumen']
            : ($nextNums[$docType] ?? 1);

        $rawDocNumber = trim((string) ($input['document_number'] ?? ''));
        $documentNumber = $docType === DocumentType::DRAFTING_REVIEW
            ? ($user->isPrivileged() ? $rawDocNumber : '')
            : ($rawDocNumber !== '' ? $rawDocNumber : 'N/A');

        $documentTitle = trim((string) ($input['document_title'] ?? ''));
        $companyName = trim((string) ($input['company_name'] ?? ''));
        $issuedBy = trim((string) ($input['issued_by'] ?? ''));
        $principalName = trim((string) ($input['principal_name'] ?? ''));
        $customer = trim((string) ($input['customer'] ?? ''));
        $productDescription = trim((string) ($input['product_description'] ?? ''));
        $serialNumber = trim((string) ($input['serial_number'] ?? '')) ?: 'N/A';

        $draftingPayload = [
            'parent_agreement_id' => null,
            'form_of_agreement' => null,
            'requested_date' => null,
            'review_sent_1' => null,
            'review_received_1' => null,
            'review_sent_2' => null,
            'review_received_2' => null,
            'approval_print_date' => null,
            'approval_signed_mjg_date' => null,
            'approval_sent_date' => null,
            'archived_lac_date' => null,
        ];

        if ($docType === DocumentType::COMPANY) {
            $customer = $issuedBy !== '' ? $issuedBy : 'Original Company Document';
            $productDescription = $documentTitle;
        } elseif ($docType === DocumentType::PRINCIPAL) {
            $customer = $principalName !== '' ? $principalName : $issuedBy;
            $productDescription = $documentTitle;
        } elseif ($docType === DocumentType::DRAFTING_REVIEW) {
            $extracted = $this->draftingPayload->extract($input);
            if ($extracted['invalid']) {
                throw ValidationException::withMessages([
                    'doc_type' => ['Format tanggal tidak valid. Gunakan dd/mm/yyyy.'],
                ]);
            }
            $draftingPayload = $extracted['data'];
            $draftingPayload['parent_agreement_id'] = $this->catalog->resolveParentId($input['parent_agreement_id'] ?? null);
        }

        if ($docType === DocumentType::DRAFTING_REVIEW) {
            $effectiveNa = true;
            $effectiveDate = null;
            $expiryNa = true;
            $expiryDate = null;
        } else {
            [$effectiveNa, $effectiveDate] = $this->parseOptionalDate($input, 'effective_date', 'effective_date_na');
            [$expiryNa, $expiryDate] = $this->parseOptionalDate($input, 'expiry_date', 'expiry_date_na');
        }

        $tanggalInput = $this->dates->parse((string) ($input['tanggal_input'] ?? '')) ?? date('Y-m-d');
        $rawNote = trim((string) ($input['note'] ?? ''));
        $prefixDateNote = array_key_exists('prefix_date_note', $input) && $input['prefix_date_note'] !== null;
        $finalNote = ($rawNote === '' || strtoupper($rawNote) === 'N/A')
            ? 'N/A'
            : ($prefixDateNote ? $this->dates->format($tanggalInput)." :\n".$rawNote : $rawNote);

        $createdByStamp = $this->dates->createdByStamp($userCode, $tanggalInput);

        $status = strtoupper(trim((string) ($input['status_proses'] ?? 'PENGAJUAN')));
        $allowedStatuses = $docType === DocumentType::DRAFTING_REVIEW
            ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED']
            : ['PENGAJUAN', 'BERJALAN', 'SELESAI'];
        if (! in_array($status, $allowedStatuses, true)) {
            $status = 'PENGAJUAN';
        }

        $tanggalSelesai = null;
        if ($status === 'SELESAI') {
            $tanggalSelesai = $this->dates->parse((string) ($input['tanggal_selesai'] ?? '')) ?? date('Y-m-d');
        }

        $draftId = $docType === DocumentType::DRAFTING_REVIEW ? 0 : (int) ($input['drafting_review_id'] ?? 0);

        $agreement = DB::transaction(function () use (
            $docType, $status, $tanggalSelesai, $noUrut, $department, $companyName, $documentTitle,
            $documentNumber, $issuedBy, $principalName, $customer, $productDescription, $serialNumber,
            $effectiveDate, $effectiveNa, $expiryDate, $expiryNa, $finalNote, $user, $userCode,
            $createdByStamp, $draftingPayload, $rawNote, $tanggalInput, $file, $draftId
        ): Agreement {
            $draft = $draftId > 0 ? $this->lockAvailableDraft($draftId, $user) : null;

            $agreement = Agreement::create(array_merge([
                'drafting_review_id' => $draft?->id,
                'doc_type' => $docType,
                'status_proses' => $status,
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
                'effective_date_na' => $effectiveNa,
                'expiry_date' => $expiryDate,
                'expiry_date_na' => $expiryNa,
                'note' => $finalNote,
                'created_by_user_id' => $user->id,
                'created_by_code' => $userCode,
                'created_by_log' => $createdByStamp,
            ], $draftingPayload));

            if ($file !== null) {
                $this->files->store($agreement, $file);
            }

            $historyNote = $rawNote !== '' ? $rawNote : 'N/A';
            if ($docType === DocumentType::DRAFTING_REVIEW && $documentNumber === '') {
                $historyNote = ($rawNote !== '' ? $rawNote."\n" : '')
                    .'[Diajukan oleh '.$userCode.' — Menunggu pengisian nomor dokumen oleh Bu Fajar (Superadmin)]';
            }

            AgreementHistory::create([
                'agreement_id' => $agreement->id,
                'user_id' => $user->id,
                'kode_singkatan' => $userCode,
                'tanggal_input' => $tanggalInput,
                'catatan' => $historyNote,
                'aksi' => 'CREATE',
            ]);

            app(StatusWorkflow::class)->advance($agreement, [], $user, $file !== null);

            if ($draft !== null) {
                $this->completeDraft($draft, $agreement, $user);
            }

            return $agreement;
        });

        if (! $expiryNa && $expiryDate && $agreement->status_proses !== 'CANCELED') {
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

    private function lockAvailableDraft(int $draftId, User $user): Agreement
    {
        $draft = Agreement::lockForUpdate()->find($draftId);

        if ($draft === null
            || $draft->doc_type !== DocumentType::DRAFTING_REVIEW
            || ! $user->can('view', $draft)
            || $draft->status_proses === 'CANCELED'
            || $draft->derivedDocument()->exists()) {
            throw ValidationException::withMessages([
                'drafting_review_id' => ['Log draft yang dipilih tidak tersedia.'],
            ]);
        }

        return $draft;
    }

    /** Closes the drafting review a document was made from. Its content stays as the drafter left it. */
    private function completeDraft(Agreement $draft, Agreement $document, User $user): void
    {
        $today = date('Y-m-d');
        $changes = [];
        $message = 'Dipakai sebagai dasar dokumen '.$document->label().'.';

        $number = trim((string) $document->document_number);
        if (trim((string) $draft->document_number) === '' && ! in_array(strtoupper($number), ['', 'N/A'], true)) {
            $changes['document_number'] = $number;
            $message .= ' Nomor dokumen diisi: '.$number.'.';
        }

        if ($draft->status_proses !== 'SELESAI') {
            $changes['status_proses'] = 'SELESAI';
            $changes['tanggal_selesai'] = $today;
            $message .= ' Status menjadi [Selesai].';
        }

        $draft->update($changes);

        AgreementHistory::create([
            'agreement_id' => $draft->id,
            'user_id' => $user->id,
            'kode_singkatan' => strtoupper((string) $user->kode_singkatan),
            'tanggal_input' => $today,
            'catatan' => $message,
            'aksi' => HistoryAction::USED_BY_DOCUMENT->value,
        ]);
    }

    private function parseOptionalDate(array $input, string $field, string $naField): array
    {
        $na = array_key_exists($naField, $input) && $input[$naField] !== null;
        $raw = trim((string) ($input[$field] ?? ''));

        if ($na) {
            return [true, null];
        }

        $parsed = $this->dates->parse($raw);
        if ($raw !== '' && $parsed === null) {
            throw ValidationException::withMessages([
                'doc_type' => ['Format tanggal tidak valid. Gunakan dd/mm/yyyy.'],
            ]);
        }

        if ($parsed === null) {
            return [true, null];
        }

        return [false, $parsed];
    }
}
