<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\EmailNotification;
use App\Models\NotificationRecipient;
use App\Models\User;
use App\Policies\AgreementPolicy;
use App\Policies\NotificationPolicy;
use App\Policies\UserPolicy;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PoliciesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function makeUser(string $role, string $dept = 'ALL', ?string $allowed = null, string $code = 'USR'): User
    {
        $user = User::create([
            'nama_lengkap' => ucfirst($role).' '.$code,
            'kode_singkatan' => $code,
            'password' => 'secret123',
            'departemen_default' => $dept,
            'allowed_departments' => $allowed,
            'role' => $role,
            'status' => 'approved',
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function makeAgreement(array $overrides = []): Agreement
    {
        return Agreement::create(array_merge([
            'doc_type' => 'COOPERATION',
            'status_proses' => 'PENGAJUAN',
            'department' => 'GA',
            'document_number' => 'DOC-1',
            'customer' => 'Customer',
            'product_description' => 'Product',
            'serial_number' => 'N/A',
            'created_by_user_id' => 1,
            'created_by_code' => 'OTHER',
            'created_by_log' => 'OTHER, 01 JAN 2026',
        ], $overrides));
    }

    public function test_privileged_roles_see_and_update_all_documents_while_legacy_users_are_scoped(): void
    {
        $policy = new AgreementPolicy;
        $admin = $this->makeUser('admin', 'GA', 'NONE', 'ADM');
        $superadmin = $this->makeUser('superadmin', 'GA', 'NONE', 'SUP');
        $user = $this->makeUser('user', 'GA', 'GA', 'USR');
        $other = $this->makeUser('user', 'MHO', 'MHO', 'OTH');

        $own = $this->makeAgreement(['department' => 'GA', 'created_by_user_id' => $user->id, 'created_by_code' => 'USR']);
        $deptDoc = $this->makeAgreement(['department' => 'GA', 'created_by_user_id' => $other->id, 'created_by_code' => 'OTH']);
        $drafting = $this->makeAgreement(['doc_type' => 'DRAFTING_REVIEW', 'department' => 'GA', 'created_by_user_id' => $user->id, 'created_by_code' => 'USR']);
        $otherDept = $this->makeAgreement(['department' => 'MHO', 'created_by_user_id' => $other->id, 'created_by_code' => 'OTH']);

        $this->assertTrue($policy->viewAny($admin));
        $this->assertTrue($policy->view($admin, $drafting));
        $this->assertTrue($policy->view($admin, $otherDept));
        $this->assertTrue($policy->update($admin, $otherDept));
        $this->assertTrue($policy->view($superadmin, $otherDept));
        $this->assertTrue($policy->delete($superadmin, $drafting));

        $this->assertTrue($policy->view($user, $own));
        $this->assertTrue($policy->view($user, $deptDoc));
        $this->assertFalse($policy->view($user, $drafting));
        $this->assertFalse($policy->view($user, $otherDept));
        $this->assertFalse($policy->update($user, $otherDept));

        $allDepts = $this->makeUser('user', 'GA', 'ALL', 'ALL');
        $this->assertTrue($policy->view($allDepts, $otherDept));
        $this->assertFalse($policy->view($allDepts, $drafting));

        $this->assertTrue($policy->fillDocumentNumber($admin));
        $this->assertTrue($policy->fillDocumentNumber($superadmin));
        $this->assertFalse($policy->fillDocumentNumber($user));
        $this->assertTrue($policy->manageDepartments($admin));
        $this->assertFalse($policy->manageDepartments($user));
        $this->assertTrue($policy->manageDraftingDates($admin, $drafting));
        $this->assertFalse($policy->manageDraftingDates($user, $drafting));
        $this->assertFalse($policy->create($user, 'DRAFTING_REVIEW'));
        $this->assertTrue($policy->create($admin, 'DRAFTING_REVIEW'));
    }

    public function test_user_policy_restricts_account_management_to_strict_superadmin(): void
    {
        $policy = new UserPolicy;
        $superadmin = $this->makeUser('superadmin', 'ALL', null, 'SUP');
        $admin = $this->makeUser('admin', 'ALL', null, 'ADM');
        $user = $this->makeUser('user', 'GA', null, 'USR');
        $target = $this->makeUser('user', 'GA', null, 'TGT');

        $this->assertTrue($policy->manageAccounts($superadmin));
        $this->assertFalse($policy->manageAccounts($admin));
        $this->assertTrue($policy->delete($superadmin, $target));
        $this->assertFalse($policy->delete($superadmin, $superadmin));
        $this->assertFalse($policy->delete($admin, $target));
        $this->assertTrue($policy->setRole($superadmin, $target));
        $this->assertFalse($policy->setRole($admin, $target));
        $this->assertTrue($policy->updateDepartments($superadmin, $target));
        $this->assertFalse($policy->updateDepartments($user, $target));
    }

    public function test_notification_policy_enforces_recipient_and_log_scope(): void
    {
        $policy = new NotificationPolicy;
        $admin = $this->makeUser('admin', 'ALL', null, 'ADM');
        $user = $this->makeUser('user', 'GA', 'GA', 'USR');
        $other = $this->makeUser('user', 'MHO', 'MHO', 'OTH');

        $deptRecipient = new NotificationRecipient([
            'email' => 'team@example.com',
            'department' => 'GA',
            'is_active' => true,
            'added_by_user_id' => $other->id,
        ]);
        $otherRecipient = new NotificationRecipient([
            'email' => 'other@example.com',
            'department' => 'MHO',
            'is_active' => true,
            'added_by_user_id' => $other->id,
        ]);
        $mine = new NotificationRecipient([
            'email' => 'me@example.com',
            'department' => 'MHO',
            'is_active' => true,
            'added_by_user_id' => $user->id,
        ]);
        $ownEmail = new NotificationRecipient([
            'email' => 'user@example.com',
            'department' => 'MHO',
            'is_active' => true,
            'added_by_user_id' => $other->id,
        ]);
        $user->email = 'user@example.com';

        $this->assertTrue($policy->manageRecipients($user));
        $this->assertTrue($policy->toggleRecipient($admin, $otherRecipient));
        $this->assertTrue($policy->toggleRecipient($user, $deptRecipient));
        $this->assertFalse($policy->toggleRecipient($user, $otherRecipient));
        $this->assertTrue($policy->toggleRecipient($user, $mine));
        $this->assertTrue($policy->toggleRecipient($user, $ownEmail));
        $this->assertTrue($policy->deleteRecipient($user, $deptRecipient));
        $this->assertFalse($policy->deleteRecipient($user, $otherRecipient));

        $agreement = $this->makeAgreement(['department' => 'GA']);
        $otherAgreement = $this->makeAgreement(['department' => 'MHO']);
        $ownLog = new EmailNotification(['user_id' => $user->id, 'recipient_code' => 'USR', 'agreement_id' => $agreement->id]);
        $ownLog->setRelation('agreement', $agreement);
        $codeLog = new EmailNotification(['user_id' => 999, 'recipient_code' => 'USR', 'agreement_id' => $agreement->id]);
        $codeLog->setRelation('agreement', $agreement);
        $deptLog = new EmailNotification(['user_id' => 999, 'recipient_code' => 'XXX', 'agreement_id' => $agreement->id]);
        $deptLog->setRelation('agreement', $agreement);
        $unrelatedLog = new EmailNotification(['user_id' => 999, 'recipient_code' => 'XXX', 'agreement_id' => $otherAgreement->id]);
        $unrelatedLog->setRelation('agreement', $otherAgreement);

        $this->assertTrue($policy->viewLog($user, $ownLog));
        $this->assertTrue($policy->viewLog($user, $codeLog));
        $this->assertTrue($policy->viewLog($user, $deptLog));
        $this->assertFalse($policy->viewLog($user, $unrelatedLog));
        $this->assertTrue($policy->viewLog($admin, $unrelatedLog));

        $this->assertTrue($policy->clearLogs($admin));
        $this->assertTrue($policy->clearLogs($superadmin = $this->makeUser('superadmin', 'ALL', null, 'SUP')));
        $this->assertFalse($policy->clearLogs($user));
        $this->assertTrue($policy->runScan($admin));
        $this->assertTrue($policy->runScan($superadmin));
        $this->assertFalse($policy->runScan($user));
        $this->assertTrue($policy->manageSmtp($admin));
        $this->assertTrue($policy->manageSmtp($superadmin));
        $this->assertFalse($policy->manageSmtp($user));
    }
}
