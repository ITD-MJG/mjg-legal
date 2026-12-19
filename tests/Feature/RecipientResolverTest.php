<?php

namespace Tests\Feature;

use App\Models\NotificationRecipient;
use App\Models\User;
use App\Services\Notifications\RecipientResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecipientResolverTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $code, ?string $email, string $name = 'User'): User
    {
        return User::create([
            'nama_lengkap' => $name,
            'kode_singkatan' => $code,
            'email' => $email,
            'password' => 'secret123',
            'departemen_default' => 'MHO',
            'role' => 'admin',
            'status' => 'approved',
        ]);
    }

    private function recipient(string $email, string $dept = 'ALL', bool $active = true, ?int $addedBy = null, ?string $label = null): NotificationRecipient
    {
        return NotificationRecipient::create([
            'email' => $email,
            'label' => $label,
            'department' => $dept,
            'is_active' => $active,
            'added_by_user_id' => $addedBy,
        ]);
    }

    public function test_creator_first_then_matching_and_all_subscribers_deduped_and_active_only(): void
    {
        $creator = $this->user('FJR', 'Creator@Example.com', 'Fajar');
        $this->recipient('all@example.com', 'ALL', true, null, 'All Alert');
        $this->recipient('mho@example.com', 'MHO', true, $creator->id);
        $this->recipient('other@example.com', 'MBB', true);
        $this->recipient('inactive@example.com', 'ALL', false);
        $this->recipient('creator@example.com', 'ALL', true, null, 'Duplicate Creator');
        $this->recipient('bad-email', 'ALL', true);

        $result = RecipientResolver::resolve([
            'created_by_user_id' => $creator->id,
            'created_by_code' => 'FJR',
            'department' => 'MHO',
        ]);

        $this->assertSame([
            [
                'user_id' => $creator->id,
                'email' => 'Creator@Example.com',
                'kode_singkatan' => 'FJR',
                'nama_lengkap' => 'Fajar',
            ],
            [
                'user_id' => $creator->id,
                'email' => 'all@example.com',
                'kode_singkatan' => 'ALERT',
                'nama_lengkap' => 'All Alert',
            ],
            [
                'user_id' => $creator->id,
                'email' => 'mho@example.com',
                'kode_singkatan' => 'ALERT',
                'nama_lengkap' => 'mho@example.com',
            ],
        ], $result);
    }

    public function test_creator_fallback_by_code_and_invalid_creator_email_skipped(): void
    {
        $creator = $this->user('DIAZ', null, 'Diaz');
        $this->recipient('alert@example.com', 'MHO', true, null, 'Alert Label');

        $result = RecipientResolver::resolve([
            'created_by_user_id' => 99999,
            'created_by_code' => 'DIAZ',
            'department' => 'MHO',
        ]);

        $this->assertSame([[
            'user_id' => $creator->id,
            'email' => 'alert@example.com',
            'kode_singkatan' => 'ALERT',
            'nama_lengkap' => 'Alert Label',
        ]], $result);
    }
}
