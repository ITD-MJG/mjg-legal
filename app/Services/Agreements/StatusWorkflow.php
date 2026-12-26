<?php

namespace App\Services\Agreements;

use App\Enums\ProcessStatus;
use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\User;

class StatusWorkflow
{
    private const RANK = ['PENGAJUAN' => 0, 'BERJALAN' => 1, 'SELESAI' => 2];

    private const REVIEW_FIELDS = ['review_sent_1', 'review_received_1', 'review_sent_2', 'review_received_2'];

    public function __construct(private readonly DateFormatter $dates) {}

    /** Moves the status forward when a workflow step was newly completed. $before is empty on create. */
    public function advance(Agreement $agreement, array $before, User $user, bool $uploaded = false): void
    {
        $old = strtoupper(trim((string) $agreement->status_proses)) ?: 'PENGAJUAN';
        if (! isset(self::RANK[$old])) {
            return; // Canceled is only changed by hand.
        }

        $newlyFilled = fn (string $field): bool => $this->filled($agreement->getAttributes()[$field] ?? null)
            && ! $this->filled($before[$field] ?? null);

        $new = match (true) {
            $uploaded || $newlyFilled('approval_signed_mjg_date') => 'SELESAI',
            $newlyFilled('document_number') || array_filter(self::REVIEW_FIELDS, $newlyFilled) !== [] => 'BERJALAN',
            default => $old,
        };

        if (self::RANK[$new] <= self::RANK[$old]) {
            return;
        }

        $today = date('Y-m-d');
        $agreement->update([
            'status_proses' => $new,
            'tanggal_selesai' => $new === 'SELESAI' ? $today : null,
        ]);

        $message = 'Status diubah dari ['.ProcessStatus::from($old)->label().'] menjadi ['.ProcessStatus::from($new)->label().'].';
        if ($new === 'SELESAI') {
            $message .= ' (Tanggal selesai: '.$this->dates->format($today).')';
        }

        AgreementHistory::create([
            'agreement_id' => $agreement->id,
            'user_id' => $user->id,
            'kode_singkatan' => strtoupper((string) $user->kode_singkatan),
            'tanggal_input' => $today,
            'catatan' => $message,
            'aksi' => 'STATUS_'.$new,
        ]);
    }

    private function filled(mixed $value): bool
    {
        return ! in_array(strtoupper(trim((string) $value)), ['', 'N/A', '0000-00-00'], true);
    }
}
