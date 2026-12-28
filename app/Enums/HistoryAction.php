<?php

namespace App\Enums;

enum HistoryAction: string
{
    case CREATE = 'CREATE';
    case EDIT = 'EDIT';
    case ADD_NOTE = 'ADD_NOTE';
    case UPDATE_DATES = 'UPDATE_DATES';
    case FILL_DOC_NO = 'FILL_DOC_NO';
    case USED_BY_DOCUMENT = 'USED_BY_DOCUMENT';
    case STATUS_PENGAJUAN = 'STATUS_PENGAJUAN';
    case STATUS_BERJALAN = 'STATUS_BERJALAN';
    case STATUS_SELESAI = 'STATUS_SELESAI';
    case STATUS_CANCELED = 'STATUS_CANCELED';

    public function label(): string
    {
        return match ($this) {
            self::CREATE => 'Dibuat',
            self::EDIT => 'Diubah',
            self::ADD_NOTE => 'Tambah catatan',
            self::UPDATE_DATES => 'Perbarui tanggal',
            self::FILL_DOC_NO => 'Isi nomor dokumen',
            self::USED_BY_DOCUMENT => 'Dipakai di dokumen',
            self::STATUS_PENGAJUAN => 'Status: Pengajuan',
            self::STATUS_BERJALAN => 'Status: Berjalan',
            self::STATUS_SELESAI => 'Status: Selesai',
            self::STATUS_CANCELED => 'Status: Dibatalkan',
        };
    }
}
