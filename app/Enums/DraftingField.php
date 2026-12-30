<?php

namespace App\Enums;

/** Display names for the drafting/review date columns. */
enum DraftingField: string
{
    case REQUESTED_DATE = 'requested_date';
    case REVIEW_SENT_1 = 'review_sent_1';
    case REVIEW_RECEIVED_1 = 'review_received_1';
    case REVIEW_SENT_2 = 'review_sent_2';
    case REVIEW_RECEIVED_2 = 'review_received_2';
    case APPROVAL_PRINT_DATE = 'approval_print_date';
    case APPROVAL_SIGNED_MJG_DATE = 'approval_signed_mjg_date';
    case APPROVAL_SENT_DATE = 'approval_sent_date';
    case ARCHIVED_LAC_DATE = 'archived_lac_date';

    /** Review stages entered as repeatable date rows. */
    public static function reviewValues(): array
    {
        return [self::REVIEW_SENT_1->value, self::REVIEW_RECEIVED_1->value, self::REVIEW_SENT_2->value, self::REVIEW_RECEIVED_2->value];
    }

    public static function isReview(string $field): bool
    {
        return in_array($field, self::reviewValues(), true);
    }

    /** Date fields entered as repeatable rows. */
    public static function repeatableValues(): array
    {
        return [self::REQUESTED_DATE->value, ...self::reviewValues()];
    }

    public static function isRepeatable(string $field): bool
    {
        return in_array($field, self::repeatableValues(), true);
    }

    public function label(): string
    {
        return match ($this) {
            self::REQUESTED_DATE => 'Tanggal permintaan',
            self::REVIEW_SENT_1 => 'Review dikirim 1',
            self::REVIEW_RECEIVED_1 => 'Review diterima 1',
            self::REVIEW_SENT_2 => 'Review dikirim 2',
            self::REVIEW_RECEIVED_2 => 'Review diterima 2',
            self::APPROVAL_PRINT_DATE => 'Tanggal cetak persetujuan',
            self::APPROVAL_SIGNED_MJG_DATE => 'Tanggal tanda tangan MJG',
            self::APPROVAL_SENT_DATE => 'Tanggal kirim persetujuan',
            self::ARCHIVED_LAC_DATE => 'Tanggal arsip LAC',
        };
    }
}
