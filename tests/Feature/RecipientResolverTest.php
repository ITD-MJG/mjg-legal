<?php

namespace Tests\Feature;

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

    public function test_only_the_creator_is_notified(): void
    {
        $creator = $this->user('FJR', 'Creator@Example.com', 'Fajar');

        $this->assertSame([[
            'user_id' => $creator->id,
            'email' => 'Creator@Example.com',
            'kode_singkatan' => 'FJR',
            'nama_lengkap' => 'Fajar',
        ]], RecipientResolver::resolve(['created_by_user_id' => $creator->id, 'department' => 'MHO']));
    }

    public function test_creator_fallback_by_code_and_missing_email_resolves_nobody(): void
    {
        $this->user('DIAZ', 'diaz@example.com', 'Diaz');
        $this->user('NOMAIL', null);

        $this->assertSame('diaz@example.com', RecipientResolver::resolve(['created_by_user_id' => 99999, 'created_by_code' => 'DIAZ'])[0]['email']);
        $this->assertSame([], RecipientResolver::resolve(['created_by_code' => 'NOMAIL']));
    }
}
