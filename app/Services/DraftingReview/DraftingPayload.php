<?php

namespace App\Services\DraftingReview;

use App\Services\Agreements\DateFormatter;

class DraftingPayload
{
    private const DATE_FIELDS = [
        'requested_date' => 'requested_date_na',
        'review_sent_1' => 'review_sent_1_na',
        'review_received_1' => 'review_received_1_na',
        'review_sent_2' => 'review_sent_2_na',
        'review_received_2' => 'review_received_2_na',
        'approval_print_date' => 'approval_print_date_na',
        'approval_signed_mjg_date' => 'approval_signed_mjg_date_na',
        'approval_sent_date' => 'approval_sent_date_na',
        'archived_lac_date' => 'archived_lac_date_na',
    ];

    public function __construct(private readonly DateFormatter $dates) {}

    /** Turns repeatable date rows into the newline-separated text the columns store. */
    public static function joinLines(mixed $value): string
    {
        if (! is_array($value)) {
            return trim((string) $value);
        }

        $rows = [];
        foreach ($value as $row) {
            if (! is_scalar($row)) {
                continue;
            }
            $row = trim((string) $row);
            if ($row !== '') {
                $rows[] = $row;
            }
        }

        return implode("\n", $rows);
    }

    public function extract(array $input): array
    {
        $data = [
            'form_of_agreement' => trim((string) ($input['form_of_agreement'] ?? '')) ?: null,
        ];
        $invalid = false;

        foreach (self::DATE_FIELDS as $field => $naField) {
            if (array_key_exists($naField, $input)) {
                $data[$field] = 'N/A';

                continue;
            }

            $raw = self::joinLines($input[$field] ?? '');
            if ($raw === '') {
                $data[$field] = null;

                continue;
            }

            if (strtoupper($raw) === 'N/A') {
                $data[$field] = 'N/A';

                continue;
            }

            $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
            $parsedLines = [];

            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '') {
                    continue;
                }

                if (strtoupper($trimmed) === 'N/A') {
                    $parsedLines[] = 'N/A';

                    continue;
                }

                $parsed = $this->dates->parse($trimmed);
                if ($parsed === null) {
                    $invalid = true;
                } else {
                    $parsedLines[] = $parsed;
                }
            }

            $data[$field] = $parsedLines !== [] ? implode("\n", $parsedLines) : null;
        }

        return [
            'data' => $data,
            'invalid' => $invalid,
        ];
    }
}
