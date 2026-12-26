<?php

namespace App\Services\Notifications;

use App\Models\DocumentType;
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

        return "[MEDQUEST {$stageSubject}] Pengingat tenggat ({$expiryFormatted}) - Dept {$agreement['department']} - {$docLabel}";
    }

    public static function expiryHtml(array $agreement, array $recipient, string $milestone, int $days): string
    {
        $badgeColor = '#0059fb';
        $urgencyText = "Sisa {$days} hari ({$milestone})";

        if ($days <= 0 || $milestone === 'H-0') {
            $badgeColor = '#b91c1c';
            $urgencyText = 'HARI INI TENGGAT KEDALUWARSA (HARI H / H-0) - PERLU TINDAKAN SEGERA!';
        } elseif ($days <= 3 || $milestone === 'H-3') {
            $badgeColor = '#dc2626';
            $urgencyText = "Sisa {$days} hari ({$milestone}) - PERLU TINDAKAN MENDESAK!";
        } elseif ($days <= 7 || $milestone === 'H-7') {
            $badgeColor = '#ea580c';
            $urgencyText = "Sisa {$days} hari ({$milestone}) - Perlu tindak lanjut segera";
        } elseif ($days <= 14 || $milestone === 'H-14') {
            $badgeColor = '#d97706';
            $urgencyText = "Sisa {$days} hari ({$milestone}) - Persiapan akhir perpanjangan";
        } elseif ($days <= 30 || $milestone === 'H-30') {
            $badgeColor = '#ca8a04';
            $urgencyText = "Sisa {$days} hari ({$milestone}) - Tinjauan 1 bulan sebelum kedaluwarsa";
        } elseif ($days <= 60 || $milestone === 'H-60') {
            $badgeColor = '#0284c7';
            $urgencyText = "Sisa {$days} hari ({$milestone}) - Pengingat kedaluwarsa 2 bulan";
        } elseif ($days <= 90 || $milestone === 'H-90') {
            $badgeColor = '#4f46e5';
            $urgencyText = "Sisa {$days} hari ({$milestone}) - Pemberitahuan awal 3 bulan sebelum kedaluwarsa";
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
        $appUrl = route('documents.index', ['dept' => (string) ($agreement['department'] ?? 'ALL')]);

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
        $recName = e($recipient['nama_lengkap'] ?? $recipient['email'] ?? 'Tim');
        $recCode = e($recipient['kode_singkatan'] ?? 'PIC');

        return '
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Notifikasi tenggat '.e($stageHeading).' - Medquest</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Open Sans,Helvetica,Arial,sans-serif;color:#282828;">
  <div style="max-width:680px;margin:24px auto;background:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.08);border:1px solid #e2e8f0;">
    <div style="background:linear-gradient(135deg,#101399 0%,#0059fb 65%,#2ea3f2 100%);padding:22px 28px;color:#ffffff;">
      <div style="font-size:12px;letter-spacing:1px;text-transform:uppercase;opacity:0.85;">PT Medquest Jaya Global &bull; '.e($docTypeTitle).'</div>
      <h2 style="margin:6px 0 0;font-size:20px;font-weight:700;">PENGINGAT TENGGAT DOKUMEN: '.e($stageHeading).'</h2>
    </div>

    <div style="background:'.$badgeColor.';color:#ffffff;padding:12px 28px;font-weight:700;font-size:14px;">
      Peringatan otomatis: '.$urgencyText.'
    </div>

    <div style="padding:26px 28px;">
      <p style="margin-top:0;font-size:15px;line-height:1.6;">
        Halo <strong>'.$recName.' ('.$recCode.')</strong>,
      </p>
      <p style="font-size:14px;line-height:1.6;color:#475569;">
        Dokumen <strong>'.e($docName).'</strong> telah mencapai tahap pengingat <strong>'.e($stageHeading).'</strong> sebelum tanggal kedaluwarsanya (<em>Tanggal kedaluwarsa: '.$expDateStr.'</em>).
      </p>

      <div style="font-weight:700;font-size:13px;margin:18px 0 6px;color:#334155;">Jadwal pengingat:</div>
      <table style="width:100%;border-collapse:collapse;margin-bottom:18px;">
        <tr>'.$scheduleHtml.'</tr>
      </table>

      <table style="width:100%;border-collapse:collapse;margin:16px 0;font-size:13.5px;border:1px solid #cbd5e1;">
        <tr style="background:#f8fafc;">
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;width:34%;color:#334155;">Departemen / Divisi</td>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;color:#0059fb;">'.e($agreement['department'] ?? '').'</td>
        </tr>
        <tr>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;color:#334155;">Nomor dokumen</td>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;">'.$docNoHtml.'</td>
        </tr>
        <tr style="background:#f8fafc;">
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;color:#334155;">Judul / Pelanggan</td>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:600;">'.e($docName).'</td>
        </tr>
        <tr>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;color:#334155;">Pihak Terkait / Produk</td>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;">'.e($agreement['product_description'] ?? '-').' (S/N: '.e(($agreement['serial_number'] ?? '') ?: 'N/A').')</td>
        </tr>
        <tr style="background:#f8fafc;">
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;color:#334155;">Tanggal berlaku</td>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;">'.$effDateStr.'</td>
        </tr>
        <tr style="background:#fef2f2;">
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;color:#dc2626;">Tanggal kedaluwarsa</td>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:800;color:#dc2626;font-size:15px;">'.$expDateStr.' ('.e($stageHeading).')</td>
        </tr>
        <tr>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;color:#334155;">Catatan</td>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;">'.$noteHtml.'</td>
        </tr>
        <tr style="background:#f8fafc;">
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-weight:700;color:#334155;">Dibuat oleh</td>
          <td style="padding:10px 14px;border:1px solid #cbd5e1;font-family:monospace;font-weight:700;">'.$createdLog.'</td>
        </tr>
      </table>

      <div style="text-align:center;margin:26px 0 10px;">
        <a href="'.e($appUrl).'" style="background:#0059fb;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:4px;font-weight:700;font-size:14px;display:inline-block;">
          Buka Departemen '.e($agreement['department'] ?? '').' di situs web
        </a>
      </div>
    </div>

    <div style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:14px 28px;font-size:12px;color:#64748b;text-align:center;">
      Pengingat otomatis dikirim ke <strong>'.e($recipient['email'] ?? '').'</strong> oleh Medquest Legal Document Monitoring.
    </div>
  </div>
</body>
</html>';
    }
}
