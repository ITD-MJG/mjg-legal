<?php

namespace App\Actions\Agreements;

use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\User;
use App\Policies\AgreementPolicy;
use App\Services\Agreements\DateFormatter;
use App\Services\Agreements\StatusWorkflow;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FillDocumentNumber
{
    public function __construct(private readonly DateFormatter $dates) {}

    public function execute(Agreement $agreement, string $documentNumber, User $user): void
    {
        if (! app(AgreementPolicy::class)->fillDocumentNumber($user)) {
            throw new AuthorizationException;
        }

        $documentNumber = trim($documentNumber);
        if ($documentNumber === '') {
            throw ValidationException::withMessages([
                'document_number' => ['Please enter a valid Document Number.'],
            ]);
        }

        $userCode = strtoupper((string) $user->kode_singkatan);
        $stamp = $this->dates->createdByStamp($userCode, date('Y-m-d'));

        DB::transaction(function () use ($agreement, $user, $userCode, $stamp, $documentNumber): void {
            $logLama = trim((string) ($agreement->created_by_log ?? ''));
            $lines = $logLama === '' ? [] : array_map('trim', explode("\n", $logLama));
            $logFinal = in_array($stamp, $lines, true)
                ? $logLama
                : ($logLama !== '' ? $logLama."\n".$stamp : $stamp);

            $before = $agreement->getAttributes();
            $agreement->update([
                'document_number' => $documentNumber,
                'created_by_log' => $logFinal,
            ]);

            AgreementHistory::create([
                'agreement_id' => $agreement->id,
                'user_id' => $user->id,
                'kode_singkatan' => $userCode,
                'tanggal_input' => date('Y-m-d'),
                'catatan' => "Document Number diisi oleh Bu Fajar ({$userCode}): {$documentNumber}",
                'aksi' => 'FILL_DOC_NO',
            ]);

            app(StatusWorkflow::class)->advance($agreement, $before, $user);
        });
    }
}
