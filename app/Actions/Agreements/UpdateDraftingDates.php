<?php

namespace App\Actions\Agreements;

use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\User;
use App\Policies\AgreementPolicy;
use App\Services\Agreements\StatusWorkflow;
use App\Services\DraftingReview\DraftingPayload;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateDraftingDates
{
    public function __construct(private readonly DraftingPayload $draftingPayload) {}

    public function execute(Agreement $agreement, array $input, User $user): void
    {
        if (! app(AgreementPolicy::class)->manageDraftingDates($user, $agreement)) {
            throw new AuthorizationException;
        }

        $extracted = $this->draftingPayload->extract($input);
        if ($extracted['invalid']) {
            throw ValidationException::withMessages([
                'requested_date' => ['Format tanggal Review / Persetujuan / Arsip tidak valid. Gunakan dd/mm/yyyy (satu per baris).'],
            ]);
        }

        $updateDates = $extracted['data'];
        unset($updateDates['form_of_agreement']);
        $userCode = strtoupper((string) $user->kode_singkatan);

        DB::transaction(function () use ($agreement, $user, $userCode, $updateDates): void {
            $before = $agreement->getAttributes();
            $agreement->update($updateDates);

            AgreementHistory::create([
                'agreement_id' => $agreement->id,
                'user_id' => $user->id,
                'kode_singkatan' => $userCode,
                'tanggal_input' => date('Y-m-d'),
                'catatan' => 'Tanggal review / persetujuan / arsip diperbarui oleh '.$userCode.'.',
                'aksi' => 'UPDATE_DATES',
            ]);

            app(StatusWorkflow::class)->advance($agreement, $before, $user);
        });
    }
}
