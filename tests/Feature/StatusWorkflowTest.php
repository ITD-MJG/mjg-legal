<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\User;
use App\Services\Agreements\StatusWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_moves_forward_with_each_completed_step(): void
    {
        $user = $this->user();
        $agreement = $this->agreement($user);
        $workflow = app(StatusWorkflow::class);

        $workflow->advance($agreement, [], $user);
        $this->assertSame('PENGAJUAN', $agreement->status_proses);

        $before = $agreement->getAttributes();
        $agreement->update(['document_number' => '051/MHO/2026']);
        $workflow->advance($agreement, $before, $user);
        $this->assertSame('BERJALAN', $agreement->fresh()->status_proses);

        $workflow->advance($agreement, $agreement->getAttributes(), $user, true);
        $this->assertSame('SELESAI', $agreement->fresh()->status_proses);
        $this->assertSame(date('Y-m-d'), $agreement->fresh()->tanggal_selesai);
        $this->assertSame(
            ['STATUS_BERJALAN', 'STATUS_SELESAI'],
            AgreementHistory::where('agreement_id', $agreement->id)->orderBy('id')->pluck('aksi')->all(),
        );

        $before = $agreement->getAttributes();
        $agreement->update(['review_sent_1' => '01/01/2026']);
        $workflow->advance($agreement, $before, $user);
        $this->assertSame('SELESAI', $agreement->fresh()->status_proses);
    }

    public function test_drafting_dates_drive_the_status_and_canceled_stays(): void
    {
        $user = $this->user();
        $workflow = app(StatusWorkflow::class);

        foreach (['review_received_1' => 'BERJALAN', 'approval_signed_mjg_date' => 'SELESAI'] as $field => $expected) {
            $agreement = $this->agreement($user, ['doc_type' => 'DRAFTING_REVIEW']);
            $before = $agreement->getAttributes();
            $agreement->update([$field => '01/01/2026']);
            $workflow->advance($agreement, $before, $user);
            $this->assertSame($expected, $agreement->fresh()->status_proses);
        }

        $canceled = $this->agreement($user, ['doc_type' => 'DRAFTING_REVIEW', 'status_proses' => 'CANCELED']);
        $workflow->advance($canceled, $canceled->getAttributes(), $user, true);
        $this->assertSame('CANCELED', $canceled->fresh()->status_proses);
    }

    private function user(): User
    {
        return User::create([
            'nama_lengkap' => 'Flow User', 'email' => 'flow@example.test', 'password' => bcrypt('x'),
            'kode_singkatan' => 'FLW', 'role' => 'superadmin', 'status' => 'approved',
        ]);
    }

    private function agreement(User $user, array $attributes = []): Agreement
    {
        return Agreement::create($attributes + [
            'doc_type' => 'COOPERATION', 'status_proses' => 'PENGAJUAN', 'department' => 'MHO', 'document_number' => 'N/A',
            'customer' => 'Sample Co', 'product_description' => 'Sample', 'serial_number' => 'N/A',
            'effective_date_na' => 1, 'expiry_date_na' => 1, 'created_by_user_id' => $user->id,
            'created_by_code' => 'FLW', 'created_by_log' => 'FLW',
        ]);
    }
}
