<?php

namespace App\Actions\Agreements;

use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\User;
use App\Policies\AgreementPolicy;
use App\Services\Agreements\DateFormatter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordAgreementNote
{
    public function __construct(private readonly DateFormatter $dates) {}

    public function execute(Agreement $agreement, array $input, User $user): bool
    {
        if (! app(AgreementPolicy::class)->update($user, $agreement) || ! $user->can('create-agreement-histories')) {
            throw new AuthorizationException;
        }

        $userCode = strtoupper((string) $user->kode_singkatan);
        $catatanBaru = trim((string) ($input['catatan_baru'] ?? ''));
        $tanggalInput = $this->dates->parse((string) ($input['tanggal_input'] ?? '')) ?? date('Y-m-d');
        $newExpiryRaw = trim((string) ($input['new_expiry_date'] ?? ''));
        $newExpiry = $this->dates->parse($newExpiryRaw);

        if ($newExpiryRaw !== '' && $newExpiry === null) {
            throw ValidationException::withMessages([
                'new_expiry_date' => ['Format tanggal kedaluwarsa baru tidak valid. Gunakan dd/mm/yyyy.'],
            ]);
        }

        if ($catatanBaru === '') {
            return false;
        }

        DB::transaction(function () use ($agreement, $user, $userCode, $catatanBaru, $tanggalInput, $newExpiry): void {
            $tglFormatted = $this->dates->format($tanggalInput);
            $stamp = $this->dates->createdByStamp($userCode, $tanggalInput);
            $barisNoteBaru = $tglFormatted." :\n".$catatanBaru;
            $noteLama = trim((string) ($agreement->note ?? ''));
            $noteFinal = ($noteLama === '' || strtoupper($noteLama) === 'N/A')
                ? $barisNoteBaru
                : $noteLama."\n".$barisNoteBaru;

            $logLama = trim((string) ($agreement->created_by_log ?? ''));
            $lines = $logLama === '' ? [] : array_map('trim', explode("\n", $logLama));
            $logFinal = in_array($stamp, $lines, true)
                ? $logLama
                : ($logLama !== '' ? $logLama."\n".$stamp : $stamp);

            $updateData = [
                'note' => $noteFinal,
                'created_by_log' => $logFinal,
            ];

            if ($newExpiry !== null) {
                $updateData['expiry_date'] = $newExpiry;
                $updateData['expiry_date_na'] = false;
                foreach (['notif_h90_sent_at', 'notif_h60_sent_at', 'notif_h30_sent_at', 'notif_h14_sent_at', 'notif_h7_sent_at', 'notif_h3_sent_at', 'notif_h1_sent_at', 'notif_h0_sent_at'] as $col) {
                    $updateData[$col] = null;
                }
            }

            $agreement->update($updateData);

            AgreementHistory::create([
                'agreement_id' => $agreement->id,
                'user_id' => $user->id,
                'kode_singkatan' => $userCode,
                'tanggal_input' => $tanggalInput,
                'catatan' => $catatanBaru,
                'aksi' => 'ADD_NOTE',
            ]);
        });

        return true;
    }
}
