<?php

namespace App\Livewire\SmtpSettings;

use App\Actions\Notifications\SaveSmtpSettings;
use App\Actions\Notifications\SendTestEmail;
use App\Http\Requests\SmtpSetting\SaveSmtpSettingsRequest;
use App\Http\Requests\SmtpSetting\TestSmtpEmailRequest;
use App\Models\SmtpSetting;
use App\Models\User;
use App\Services\Notifications\MailSender;
use App\Support\Toast;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Email SMTP Settings')]
class Index extends Component
{
    public $smtp_enabled = false;

    public string $smtp_host = '';

    public $smtp_port = 587;

    public string $smtp_encryption = 'tls';

    public string $smtp_username = '';

    public string $smtp_password = '';

    public string $sender_name = '';

    public string $sender_email = '';

    public string $test_to_email = '';

    public function mount(): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('manage-smtp-settings')) {
            $this->deny();
            return;
        }

        $smtp = $this->ensureSmtpSetting();
        $this->smtp_enabled = (bool) $smtp->smtp_enabled;
        $this->smtp_host = (string) ($smtp->smtp_host ?? '');
        $this->smtp_port = $smtp->smtp_port ?: 587;
        $this->smtp_encryption = (string) ($smtp->smtp_encryption ?? '');
        $this->smtp_username = (string) ($smtp->smtp_username ?? '');
        $this->smtp_password = '';
        $this->sender_name = (string) ($smtp->sender_name ?? '');
        $this->sender_email = (string) ($smtp->sender_email ?? '');
    }

    public function save(): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('manage-smtp-settings')) {
            $this->deny();
            return;
        }

        $normalizedFields = ['smtp_host', 'smtp_encryption', 'smtp_username', 'smtp_password', 'sender_name', 'sender_email'];
        foreach ($normalizedFields as $field) {
            $this->{$field} = trim((string) $this->{$field});
        }
        if (is_string($this->smtp_port)) {
            $this->smtp_port = trim($this->smtp_port);
        }

        $normalized = [];
        foreach ($normalizedFields as $field) {
            $normalized[$field] = $this->{$field} === '' ? null : $this->{$field};
        }
        $smtpPort = $this->smtp_port;
        if (is_string($smtpPort)) {
            $smtpPort = $smtpPort === '' ? null : $smtpPort;
        }

        $this->resetValidation();
        $payload = [
            'smtp_enabled' => $this->smtp_enabled,
            'smtp_host' => $normalized['smtp_host'],
            'smtp_port' => $smtpPort,
            'smtp_encryption' => $normalized['smtp_encryption'],
            'smtp_username' => $normalized['smtp_username'],
            'smtp_password' => $normalized['smtp_password'],
            'sender_name' => $normalized['sender_name'],
            'sender_email' => $normalized['sender_email'],
        ];
        $validator = Validator::make($payload, (new SaveSmtpSettingsRequest)->rules());
        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());

            return;
        }

        app(SaveSmtpSettings::class)->execute($validator->validated());
        Toast::success('System SMTP configuration saved successfully.');
        $this->redirectRoute('smtp.settings');
    }

    public function test(): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('manage-smtp-settings')) {
            $this->deny();
            return;
        }

        $this->test_to_email = trim((string) $this->test_to_email);
        $this->resetValidation();
        $validator = Validator::make(
            ['test_to_email' => $this->test_to_email],
            (new TestSmtpEmailRequest)->rules()
        );
        if ($validator->fails()) {
            Toast::error('Please provide a valid test recipient email address.');
            $this->redirectRoute('smtp.settings');

            return;
        }

        $to = trim((string) $this->test_to_email);
        $result = app(SendTestEmail::class)->execute($to);
        if ($result['ok']) {
            Toast::success("Test email successfully sent to {$to} via {$result['channel']}.");
        } else {
            Toast::error('Test email failed: '.($result['error'] ?: 'SMTP is not enabled or credentials are invalid.'));
        }

        $this->redirectRoute('smtp.settings');
    }

    public function render()
    {
        $user = $this->currentUser();
        if (! $user || ! $user->can('manage-smtp-settings')) {
            return view('livewire.smtp-settings.index', [
                'smtp' => [],
                'smtpStatus' => [],
            ]);
        }

        $smtp = SmtpSetting::find(1);

        return view('livewire.smtp-settings.index', [
            'smtp' => $smtp ? $smtp->fresh()->toArray() : [],
            'smtpStatus' => app(MailSender::class)->smtpStatus(),
        ]);
    }

    private function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    private function ensureSmtpSetting(): SmtpSetting
    {
        $smtp = SmtpSetting::find(1);
        if ($smtp) {
            return $smtp;
        }

        return SmtpSetting::create([
            'id' => 1,
            'smtp_enabled' => false,
            'smtp_host' => 'smtp.gmail.com',
            'smtp_port' => 587,
            'smtp_encryption' => 'tls',
            'smtp_username' => '',
            'smtp_password' => '',
            'sender_name' => 'Medquest Agreement Alert (LAC)',
            'sender_email' => 'noreply@medquest.co.id',
        ]);
    }

    private function deny(): void
    {
        Toast::error('Access denied. System SMTP configuration is restricted to Superadmin.');
        $this->redirectRoute('notifications.index');
    }
}
