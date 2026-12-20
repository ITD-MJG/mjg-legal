<?php

namespace App\Actions\Agreements;

use App\Enums\ProcessStatus;
use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\DocumentType;
use App\Models\User;
use App\Policies\AgreementPolicy;
use App\Services\Agreements\DateFormatter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class UpdateProcessStatus
{
    public function __construct(private readonly DateFormatter $dates) {}

    public function execute(Agreement $agreement, array $input, User $user): void
    {
        if (! app(AgreementPolicy::class)->update($user, $agreement)) {
            throw new AuthorizationException;
        }

        $userCode = strtoupper((string) $user->kode_singkatan);
        $newStatus = strtoupper(trim((string) ($input['status_proses'] ?? 'PENGAJUAN')));
        $allowed = $agreement->doc_type === DocumentType::DRAFTING_REVIEW
            ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED']
            : ['PENGAJUAN', 'BERJALAN', 'SELESAI'];

        if (! in_array($newStatus, $allowed, true)) {
            $newStatus = 'PENGAJUAN';
        }

        $tanggalSelesai = $this->dates->parse((string) ($input['tanggal_selesai'] ?? ''));
        if ($newStatus === 'SELESAI') {
            if ($tanggalSelesai === null) {
                $tanggalSelesai = date('Y-m-d');
            }
        } else {
            $tanggalSelesai = null;
        }

        $catatanStatus = trim((string) ($input['catatan_status'] ?? ''));
        $oldCode = strtoupper(trim((string) ($agreement->status_proses ?: 'PENGAJUAN')));
        $oldLabel = (ProcessStatus::tryFrom($oldCode) ?? ProcessStatus::PENGAJUAN)->label();
        $newMeta = ProcessStatus::from($newStatus);
        $newLabel = $newMeta->label();

        $logMsg = "Status changed from [{$oldLabel}] to [{$newLabel}].";
        if ($newStatus === 'SELESAI' && $tanggalSelesai !== null) {
            $logMsg .= ' (Completion Date: '.$this->dates->format($tanggalSelesai).')';
        }
        if ($catatanStatus !== '') {
            $logMsg .= "\nNote: ".$catatanStatus;
        }

        DB::transaction(function () use ($agreement, $user, $userCode, $newStatus, $tanggalSelesai, $logMsg): void {
            $agreement->update([
                'status_proses' => $newStatus,
                'tanggal_selesai' => $tanggalSelesai,
            ]);

            AgreementHistory::create([
                'agreement_id' => $agreement->id,
                'user_id' => $user->id,
                'kode_singkatan' => $userCode,
                'tanggal_input' => date('Y-m-d'),
                'catatan' => $logMsg,
                'aksi' => 'STATUS_'.$newStatus,
            ]);
        });
    }
}
