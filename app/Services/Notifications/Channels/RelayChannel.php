<?php

namespace App\Services\Notifications\Channels;

use App\Services\Agreements\DateFormatter;
use Illuminate\Support\Facades\Http;
use Throwable;

class RelayChannel
{
    public function postFormSubmit(string $toEmail, array $payload): bool
    {
        if (! filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $origin = $this->resolveOriginUrl();

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'Origin' => $origin,
                'Referer' => $origin.'/',
                'User-Agent' => 'Mozilla/5.0',
            ])->timeout(8)->post('https://formsubmit.co/ajax/'.rawurlencode($toEmail), $payload);

            $decoded = $response->json();
            $success = is_array($decoded) ? ($decoded['success'] ?? null) : null;

            return $success === true || $success === 'true';
        } catch (Throwable) {
            return false;
        }
    }

    public function sendZeroConfig(string $toEmail, string $subject, array $agreement, array $recipient, string $tipeNotif): bool
    {
        $dates = new DateFormatter;
        $docName = $agreement['document_title'] ?? '';
        if ($docName === '') {
            $docName = $agreement['customer'] ?? '-';
        }
        $stageHeading = $tipeNotif === 'H-0' ? 'HARI H (H-0)' : $tipeNotif;

        return $this->postFormSubmit($toEmail, [
            '_subject' => $subject,
            '_template' => 'table',
            '_captcha' => 'false',
            'Penerima' => ($recipient['nama_lengkap'] ?? $toEmail).' ('.($recipient['kode_singkatan'] ?? 'PIC').')',
            'Tahap_Tenggat' => $stageHeading,
            'Departemen' => $agreement['department'] ?? '',
            'Nomor_Dokumen' => $agreement['document_number'] ?? '',
            'Judul_Pelanggan' => $docName,
            'Produk' => ($agreement['product_description'] ?? '').' (S/N: '.(($agreement['serial_number'] ?? '') ?: 'N/A').')',
            'Tanggal_Berlaku' => $dates->format($agreement['effective_date'] ?? null, ! empty($agreement['effective_date_na'])),
            'Tanggal_Kedaluwarsa' => $dates->format($agreement['expiry_date'] ?? null, false),
            'Catatan' => ($agreement['note'] ?? '') ?: 'N/A',
            'Dibuat_Oleh' => $agreement['created_by_log'] ?? '',
        ]);
    }

    private function resolveOriginUrl(): string
    {
        if (isset($_SERVER['HTTP_HOST'])) {
            $scheme = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

            return $scheme.'://'.$_SERVER['HTTP_HOST'];
        }

        return rtrim((string) config('app.url', 'http://localhost'), '/');
    }
}
