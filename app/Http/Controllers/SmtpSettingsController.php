<?php

namespace App\Http\Controllers;

use App\Models\SmtpSetting;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class SmtpSettingsController extends Controller
{
    public function index(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        if (!is_superadmin()) {
            set_flash('error', 'Access denied. System SMTP configuration is restricted to Superadmin.');
            return redirect()->route('notifications.index');
        }

        $smtpModel = SmtpSetting::find(1);
        if (!$smtpModel) {
            $smtpModel = SmtpSetting::create([
                'id'              => 1,
                'smtp_enabled'    => false,
                'smtp_host'       => 'smtp.gmail.com',
                'smtp_port'       => 587,
                'smtp_encryption' => 'tls',
                'smtp_username'   => '',
                'smtp_password'   => '',
                'sender_name'     => 'Medquest Agreement Alert (LAC)',
                'sender_email'    => 'noreply@medquest.co.id',
            ]);
        }

        return Inertia::render('Smtp/Settings', [
            'smtp'       => $smtpModel->fresh()->toArray(),
            'smtpStatus' => NotificationService::getSmtpStatus(),
        ]);
    }

    public function save(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        if (!is_superadmin()) {
            set_flash('error', 'Access denied. System SMTP configuration is restricted to Superadmin.');
            return redirect()->route('notifications.index');
        }

        $smtpModel = SmtpSetting::find(1);
        if (!$smtpModel) {
            return redirect()->route('smtp.settings');
        }

        $smtpEnabled    = $request->boolean('smtp_enabled');
        $smtpHost       = trim((string) $request->input('smtp_host', 'smtp.gmail.com'));
        $smtpPort       = max(1, (int) $request->input('smtp_port', 587));
        $smtpEncryption = strtolower(trim((string) $request->input('smtp_encryption', 'tls')));
        if (!in_array($smtpEncryption, ['tls', 'ssl', ''], true)) {
            $smtpEncryption = 'tls';
        }
        $smtpUsername = trim((string) $request->input('smtp_username', ''));
        $rawPass      = str_replace(' ', '', trim((string) $request->input('smtp_password', '')));
        $smtpPassword = $rawPass !== '' ? $rawPass : (string) $smtpModel->smtp_password;
        $senderName   = trim((string) $request->input('sender_name', 'Medquest Agreement Alert (LAC)'));
        $senderEmail  = trim((string) $request->input('sender_email', $smtpUsername ?: 'noreply@medquest.co.id'));

        $smtpModel->update([
            'smtp_enabled'    => $smtpEnabled ? 1 : 0,
            'smtp_host'       => $smtpHost ?: 'smtp.gmail.com',
            'smtp_port'       => $smtpPort,
            'smtp_encryption' => $smtpEncryption,
            'smtp_username'   => $smtpUsername,
            'smtp_password'   => $smtpPassword,
            'sender_name'     => $senderName ?: 'Medquest Agreement Alert (LAC)',
            'sender_email'    => $senderEmail ?: $smtpUsername,
            'updated_at'      => now(),
        ]);

        set_flash('success', 'System SMTP configuration saved successfully.');
        return redirect()->route('smtp.settings');
    }

    public function test(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        if (!is_superadmin()) {
            set_flash('error', 'Access denied. System SMTP configuration is restricted to Superadmin.');
            return redirect()->route('notifications.index');
        }

        $testTo = trim((string) $request->input('test_to_email', ''));
        if (!filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'Please provide a valid test recipient email address.');
            return redirect()->route('smtp.settings');
        }

        $channel = null;
        $err = null;
        $ok = NotificationService::sendHtmlViaConfiguredMailer(
            $testTo,
            '[MEDQUEST TEST] Email Gateway Verification',
            '<p>Hello,</p><p>Your Medquest Legal Document Monitoring email gateway is active and ready to send automated H-90 to Hari H reminders.</p>',
            $channel,
            $err
        );

        if ($ok) {
            set_flash('success', 'Test email successfully sent to <strong>' . e($testTo) . '</strong> via <strong>' . e($channel) . '</strong>.');
        } else {
            set_flash('error', 'Test email failed: ' . e($err ?: 'SMTP is not enabled or credentials are invalid.'));
        }

        return redirect()->route('smtp.settings');
    }
}
