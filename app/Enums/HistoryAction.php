<?php

namespace App\Enums;

enum HistoryAction: string
{
    case CREATE = 'CREATE';
    case EDIT = 'EDIT';
    case ADD_NOTE = 'ADD_NOTE';
    case UPDATE_DATES = 'UPDATE_DATES';
    case FILL_DOC_NO = 'FILL_DOC_NO';
    case STATUS_PENGAJUAN = 'STATUS_PENGAJUAN';
    case STATUS_BERJALAN = 'STATUS_BERJALAN';
    case STATUS_SELESAI = 'STATUS_SELESAI';
    case STATUS_CANCELED = 'STATUS_CANCELED';
}
