<?php

namespace App\Http\Controllers;

use App\Actions\Notifications\SaveSmtpSettings;
use App\Actions\Notifications\SendTestEmail;
use App\Http\Requests\SmtpSetting\SaveSmtpSettingsRequest;
use App\Http\Requests\SmtpSetting\TestSmtpEmailRequest;
use App\Models\SmtpSetting;
use App\Services\Notifications\MailSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SmtpSettingsController extends Controller
{
    public function __construct(
        private readonly SaveSmtpSettings $saveSettings,
        private readonly SendTestEmail $sendTestEmail,
        private readonly MailSender $mail,
    ) {}

    public function index(): Response|RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        if (! Auth::user()->can('manage-smtp-settings')) {
            return $this->deny();
        }

        $smtp = SmtpSetting::find(1) ?? SmtpSetting::create([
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

        return Inertia::render('Smtp/Settings', [
            'smtp' => $smtp->fresh()->toArray(),
            'smtpStatus' => $this->mail->smtpStatus(),
        ]);
    }

    public function save(SaveSmtpSettingsRequest $request): RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        if (! Auth::user()->can('manage-smtp-settings')) {
            return $this->deny();
        }

        $this->saveSettings->execute($request->validated());

        $this->flash('success', 'System SMTP configuration saved successfully.');

        return redirect()->route('smtp.settings');
    }

    public function test(TestSmtpEmailRequest $request): RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        if (! Auth::user()->can('manage-smtp-settings')) {
            return $this->deny();
        }

        $to = trim((string) $request->input('test_to_email', ''));
        $result = $this->sendTestEmail->execute($to);

        if ($result['ok']) {
            $this->flash('success', 'Test email successfully sent to <strong>'.e($to).'</strong> via <strong>'.e($result['channel']).'</strong>.');
        } else {
            $this->flash('error', 'Test email failed: '.e($result['error'] ?: 'SMTP is not enabled or credentials are invalid.'));
        }

        return redirect()->route('smtp.settings');
    }

    private function deny(): RedirectResponse
    {
        $this->flash('error', 'Access denied. System SMTP configuration is restricted to Superadmin.');

        return redirect()->route('notifications.index');
    }

    private function flash(string $type, string $message): void
    {
        session()->flash('medquest_flash', ['type' => $type, 'message' => $message]);
    }
}
