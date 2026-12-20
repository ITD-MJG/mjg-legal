<?php

namespace Tests\Unit;

use App\Models\DocumentType;
use App\Models\User;
use App\Services\Notifications\MessageBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationMessageTest extends TestCase
{
    use RefreshDatabase;

    private function agreement(array $overrides = []): array
    {
        return array_merge([
            'id' => 10,
            'doc_type' => 'COOPERATION',
            'department' => 'MHO',
            'document_title' => 'Supply Agreement',
            'document_number' => "001/PKS/MHO/2026\n002/PKS/MHO/2026",
            'customer' => 'PT Example',
            'product_description' => 'Reagents',
            'serial_number' => 'SN-1',
            'effective_date' => '2026-01-01',
            'effective_date_na' => 0,
            'expiry_date' => '2026-06-15',
            'expiry_date_na' => 0,
            'note' => 'Renewal note',
            'created_by_log' => 'FJR, 01 JAN 2026',
            'notif_h90_sent_at' => null,
            'notif_h60_sent_at' => null,
            'notif_h30_sent_at' => null,
            'notif_h14_sent_at' => null,
            'notif_h7_sent_at' => null,
            'notif_h3_sent_at' => null,
            'notif_h0_sent_at' => null,
        ], $overrides);
    }

    public function test_expiry_subject_uses_title_or_customer_and_hari_h_for_h0(): void
    {
        $withTitle = $this->agreement();
        $this->assertSame(
            '[MEDQUEST H-7] Deadline Reminder (15 JUN 2026) - Dept MHO - Supply Agreement',
            MessageBuilder::expirySubject($withTitle, 'H-7', 7)
        );

        $this->assertSame(
            '[MEDQUEST HARI H (H-0)] Deadline Reminder (15 JUN 2026) - Dept MHO - Supply Agreement',
            MessageBuilder::expirySubject($withTitle, 'H-0', 0)
        );

        $withoutTitle = $this->agreement(['document_title' => null, 'customer' => 'PT Customer Only']);
        $this->assertSame(
            '[MEDQUEST H-30] Deadline Reminder (15 JUN 2026) - Dept MHO - PT Customer Only',
            MessageBuilder::expirySubject($withoutTitle, 'H-30', 25)
        );
    }

    public function test_expiry_html_contains_urgency_copy_colors_schedule_and_escaped_data(): void
    {
        $agreement = $this->agreement([
            'customer' => 'PT <script>alert(1)</script>',
            'note' => "Line 1\nLine 2",
            'document_title' => null,
        ]);
        $recipient = ['nama_lengkap' => 'Fajar <Admin>', 'kode_singkatan' => 'FJR', 'email' => 'fjr@example.com'];

        $h0 = MessageBuilder::expiryHtml($agreement, $recipient, 'H-0', 0);
        $this->assertStringContainsString('#b91c1c', $h0);
        $this->assertStringContainsString('TODAY IS THE EXPIRY DEADLINE (HARI H / H-0) - IMMEDIATE ACTION REQUIRED!', $h0);
        $this->assertStringContainsString('DOCUMENT DEADLINE REMINDER: HARI H (H-0)', $h0);
        $this->assertStringContainsString('LOG OF COOPERATION AGREEMENT', $h0);
        $this->assertStringContainsString('Fajar &lt;Admin&gt; (FJR)', $h0);
        $this->assertStringContainsString('PT &lt;script&gt;alert(1)&lt;/script&gt;', $h0);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $h0);
        $this->assertStringContainsString('Line 1<br />', $h0);
        $this->assertStringContainsString('15 JUN 2026 (HARI H (H-0))', $h0);
        $this->assertStringContainsString('background:#fef08a', $h0);
        $this->assertStringContainsString('HARI H', $h0);
        $this->assertStringContainsString(route('agreements.index', ['dept' => 'MHO']), $h0);
        $this->assertStringContainsString('fjr@example.com', $h0);
    }

    public function test_expiry_html_changes_badge_color_and_copy_per_milestone(): void
    {
        $agreement = $this->agreement();
        $recipient = ['nama_lengkap' => 'FJR', 'kode_singkatan' => 'FJR', 'email' => 'fjr@example.com'];

        $cases = [
            'H-3' => [2, '#dc2626', 'URGENT ACTION REQUIRED!'],
            'H-7' => [5, '#ea580c', 'Immediate Follow-up Needed'],
            'H-14' => [10, '#d97706', 'Final Renewal Preparation'],
            'H-30' => [20, '#ca8a04', '1-Month Pre-Expiry Review'],
            'H-60' => [45, '#0284c7', '2-Month Expiry Reminder'],
            'H-90' => [80, '#4f46e5', '3-Month Early Expiry Notice'],
        ];

        foreach ($cases as $milestone => [$days, $color, $copy]) {
            $html = MessageBuilder::expiryHtml($agreement, $recipient, $milestone, $days);
            $this->assertStringContainsString($color, $html, $milestone);
            $this->assertStringContainsString($copy, $html, $milestone);
            $this->assertStringContainsString($days.' Days Left ('.$milestone.')', $html, $milestone);
        }
    }

    public function test_approved_account_message(): void
    {
        $user = new User([
            'nama_lengkap' => 'Diaz <Test>',
            'kode_singkatan' => 'DIAZ',
        ]);

        $this->assertSame(
            '[MEDQUEST] Your Account Has Been Approved - DIAZ',
            MessageBuilder::approvedAccountSubject($user)
        );

        $html = MessageBuilder::approvedAccountHtml($user);
        $this->assertStringContainsString('Account Approved', $html);
        $this->assertStringContainsString('Diaz &lt;Test&gt; (DIAZ)', $html);
        $this->assertStringContainsString(route('login'), $html);
        $this->assertStringContainsString('Sign In Now', $html);
    }
    public function test_expiry_html_reads_document_type_title_from_database(): void
    {
        DocumentType::create(['code' => 'LICENSE', 'title' => 'LICENSE AGREEMENT', 'is_active' => true]);
        $agreement = $this->agreement(['doc_type' => 'LICENSE']);
        $recipient = ['nama_lengkap' => 'FJR', 'kode_singkatan' => 'FJR', 'email' => 'fjr@example.com'];

        $html = MessageBuilder::expiryHtml($agreement, $recipient, 'H-30', 20);

        $this->assertStringContainsString('LICENSE AGREEMENT', $html);
    }

}
