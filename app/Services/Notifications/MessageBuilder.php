<?php

namespace App\Services\Notifications;

use App\Models\DocumentType;
use App\Models\User;
use App\Services\Agreements\DateFormatter;
use App\Services\Agreements\ExpiryCalculator;

class MessageBuilder
{
    public static function expirySubject(array $agreement, string $milestone, int $days): string
    {
        $stageSubject = $milestone === 'H-0' ? 'HARI H (H-0)' : $milestone;
        $expiryFormatted = (new DateFormatter)->format($agreement['expiry_date'] ?? null, false);
        $docLabel = ! empty($agreement['document_title'])
            ? $agreement['document_title']
            : ($agreement['customer'] ?? '-');

        return "[MEDQUEST {$stageSubject}] Deadline Reminder ({$expiryFormatted}) - Dept {$agreement['department']} - {$docLabel}";
    }

    public static function expiryHtml(array $agreement, array $recipient, string $milestone, int $days): string
    {
        $badgeColor = '#0059fb';
        $urgencyText = "{$days} Days Remaining ({$milestone})";

        if ($days <= 0 || $milestone === 'H-0') {
            $badgeColor = '#b91c1c';
            $urgencyText = 'TODAY IS THE EXPIRY DEADLINE (HARI H / H-0) - IMMEDIATE ACTION REQUIRED!';
        } elseif ($days <= 3 || $milestone === 'H-3') {
            $badgeColor = '#dc2626';
            $urgencyText = "{$days} Days Left ({$milestone}) - URGENT ACTION REQUIRED!";
        } elseif ($days <= 7 || $milestone === 'H-7') {
            $badgeColor = '#ea580c';
            $urgencyText = "{$days} Days Left ({$milestone}) - Immediate Follow-up Needed";
        } elseif ($days <= 14 || $milestone === 'H-14') {
            $badgeColor = '#d97706';
            $urgencyText = "{$days} Days Left ({$milestone}) - Final Renewal Preparation";
        } elseif ($days <= 30 || $milestone === 'H-30') {
            $badgeColor = '#ca8a04';
            $urgencyText = "{$days} Days Left ({$milestone}) - 1-Month Pre-Expiry Review";
        } elseif ($days <= 60 || $milestone === 'H-60') {
            $badgeColor = '#0284c7';
            $urgencyText = "{$days} Days Left ({$milestone}) - 2-Month Expiry Reminder";
        } elseif ($days <= 90 || $milestone === 'H-90') {
            $badgeColor = '#4f46e5';
            $urgencyText = "{$days} Days Left ({$milestone}) - 3-Month Early Expiry Notice";
        }

        $typeCode = strtoupper(trim((string) ($agreement['doc_type'] ?? DocumentType::COOPERATION)));
        if ($typeCode === '') {
            $typeCode = DocumentType::COOPERATION;
        }
        $docTypeTitle = DocumentType::where('code', $typeCode)->value('title') ?? $typeCode;
        $docName = ! empty($agreement['document_title'])
            ? $agreement['document_title']
            : ($agreement['customer'] ?? '-');
        $dates = new DateFormatter;
        $effDateStr = $dates->format($agreement['effective_date'] ?? null, ! empty($agreement['effective_date_na']));
        $expDateStr = $dates->format($agreement['expiry_date'] ?? null, false);
        $docNoHtml = nl2br(e($agreement['document_number'] ?? 'N/A'));
        $noteHtml = nl2br(e(($agreement['note'] ?? '') ?: 'N/A'));
        $createdLog = nl2br(e($agreement['created_by_log'] ?? ''));
        $appUrl = route('agreements.index', ['dept' => (string) ($agreement['department'] ?? 'ALL')]);

        $schedule = (new ExpiryCalculator($dates))->deadlineSchedule($agreement['expiry_date'] ?? null, $agreement);
        $scheduleHtml = '';
        foreach ($schedule as $code => $item) {
            $isCurrent = $code === $milestone;
            $bgPill = $isCurrent ? '#fef08a' : '#f8fafc';
            $borderPill = $isCurrent ? '2px solid #ca8a04' : '1px solid #cbd5e1';
            $displayCode = $code === 'H-0' ? 'HARI H' : $code;
            $scheduleHtml .= '
              <td style="padding:8px 4px;text-align:center;background:'.$bgPill.';border:'.$borderPill.';">
                <div style="font-weight:800;font-size:11px;color:#0059fb;">'.$displayCode.'</div>
                <div style="font-size:10px;color:#334155;margin-top:2px;">'.$item['date_text'].'</div>
              </td>';
        }

        $stageHeading = $milestone === 'H-0' ? 'HARI H (H-0)' : $milestone;
        $recName = e($recipient['nama_lengkap'] ?? $recipient['email'] ?? 'Team');
        $recCode = e($recipient['kode_singkatan'] ?? 'PIC');

        return '
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Deadline Notification '.e($stageHeading).' - Medquest</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Open Sans,Helvetica,Arial,sans-serif;color:#282828;">
  <div style="max-width:680px;margin:24px auto;background:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.08);border:1px solid #e2e8f0;">
    <div style="background:linear-gradient(135deg,#101399 0%,#0059fb 65%,#2ea3f2 100%);padding:22px 28px;color:#ffffff;">
      <div style="font-size:12px;letter-spacing:1px;text-transform:uppercase;opacity:0.85;">PT Medquest Jaya Global &bull; '.e($docTypeTitle).'</div>
      <h2 style="margin:6px 0 0;font-size:20px;font-weight:700;">DOCUMENT DEADLINE REMINDER: '.e($stageHeading).'</h2>
    </div>

    <div style="background:'.$badgeColor.';color:#ffffff;padding:12px 28px;font-weight:700;font-size:14px;">
      Automated Alert: '.$urgencyText.'
    </div>

    <div style="padding:26px 28px;">
      <p style="margin-top:0;font-size:15px;line-height:1.6;">
        Hello <strong>'.$recName.' ('.$recCode.')</strong>,
      </p>
      <p style="font-size:14px;line-height:1.6;color:#475569;">
        The document <strong>'.e($docName).'</strong> has reached reminder milestone <strong>'.e($stageHeading).'</strong> before its expiration date (<em>Expiry Date: '.$expDateStr.'</em>).
      </p>

      <div style="font-weight:700;font-size:13px;margin:18px 0 6px;color:#334155;">Reminder Schedule:</div>
      <table style="width:100%;border-collapse:collapse;margin-bottom:18px;">
        <tr>'.$scheduleHtml.'</tr>
      </table>

      <table style="width:100%;border-collapse:collapse;margin:16px 0;font-size:13.5px;border:1px solid #cbd5e1;">
        <tr style="background:#f8fafc;">
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;width:34%;color:#334155;">Department / Division</td>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;color:#0059fb;">'.e($agreement['department'] ?? '').'</td>
        </tr>
        <tr>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;color:#334155;">Document Number</td>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;">'.$docNoHtml.'</td>
        </tr>
        <tr style="background:#f8fafc;">
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;color:#334155;">Title / Customer</td>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:600;">'.e($docName).'</td>
        </tr>
        <tr>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;color:#334155;">Detail / Product</td>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;">'.e($agreement['product_description'] ?? '-').' (S/N: '.e(($agreement['serial_number'] ?? '') ?: 'N/A').')</td>
        </tr>
        <tr style="background:#f8fafc;">
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;color:#334155;">Effective Date</td>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;">'.$effDateStr.'</td>
        </tr>
        <tr style="background:#fef2f2;">
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;color:#dc2626;">Expiry Date</td>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:800;color:#dc2626;font-size:15px;">'.$expDateStr.' ('.e($stageHeading).')</td>
        </tr>
        <tr>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;color:#334155;">Note</td>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;">'.$noteHtml.'</td>
        </tr>
        <tr style="background:#f8fafc;">
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;color:#334155;">Created By</td>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-family:monospace;font-weight:700;">'.$createdLog.'</td>
        </tr>
      </table>

      <div style="text-align:center;margin:26px 0 10px;">
        <a href="'.e($appUrl).'" style="background:#0059fb;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:4px;font-weight:700;font-size:14px;display:inline-block;">
          Open Department '.e($agreement['department'] ?? '').' on Website
        </a>
      </div>
    </div>

    <div style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:14px 28px;font-size:12px;color:#64748b;text-align:center;">
      Automated reminder sent to <strong>'.e($recipient['email'] ?? '').'</strong> by Medquest Legal Document Monitoring.
    </div>
  </div>
</body>
</html>';
    }

    public static function approvedAccountSubject(User $user): string
    {
        return '[MEDQUEST] Your Account Has Been Approved - '.$user->kode_singkatan;
    }

    public static function approvedAccountHtml(User $user): string
    {
        $loginUrl = route('login');

        return '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;background:#f8fafc;padding:24px;">'
            .'<div style="max-width:560px;margin:auto;background:#ffffff;border:1px solid #cbd5e1;padding:24px;">'
            .'<h2 style="margin-top:0;color:#15803d;">Account Approved</h2>'
            .'<p>Hello <strong>'.e($user->nama_lengkap).' ('.e($user->kode_singkatan).')</strong>,</p>'
            .'<p>Your Medquest Legal Document Monitoring account has been approved by the Superadmin. You can now sign in and manage your deadline reminders.</p>'
            .'<p><a href="'.e($loginUrl).'" style="display:inline-block;background:#1e3a8a;color:#ffffff;padding:10px 18px;text-decoration:none;font-weight:bold;">Sign In Now</a></p>'
            .'</div></body></html>';
    }
}
