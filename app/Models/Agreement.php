<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Agreement extends Model
{
    /**
     * `issued_by` holds the creator's user id; older and imported records hold free text.
     * Swaps the ids in raw query rows for the creators' names.
     */
    public static function withIssuerNames(array $rows): array
    {
        $ids = array_filter(array_column($rows, 'issued_by'), fn ($value) => ctype_digit((string) $value));
        if ($ids === []) {
            return $rows;
        }

        $names = User::whereKey(array_unique($ids))->pluck('nama_lengkap', 'id');

        return array_map(function (array $row) use ($names) {
            if (ctype_digit((string) ($row['issued_by'] ?? ''))) {
                $row['issued_by'] = $names[(int) $row['issued_by']] ?? '';
            }

            return $row;
        }, $rows);
    }

    /** Name of the list a record of this type belongs to. */
    public static function listRouteFor(?string $docType): string
    {
        return strtoupper(trim((string) $docType)) === DocumentType::DRAFTING_REVIEW ? 'drafting.index' : 'documents.index';
    }

    use HasUuid;
    use RecordsActivity;

    protected $table = 'agreements';

    protected $fillable = [
        'doc_type',
        'parent_agreement_id',
        'drafting_review_id',
        'status_proses',
        'tanggal_selesai',
        'no_urut_dokumen',
        'department',
        'company_name',
        'document_title',
        'document_number',
        'issued_by',
        'principal_name',
        'customer',
        'product_description',
        'form_of_agreement',
        'requested_date',
        'review_sent_1',
        'review_received_1',
        'review_sent_2',
        'review_received_2',
        'approval_print_date',
        'approval_signed_mjg_date',
        'approval_sent_date',
        'archived_lac_date',
        'serial_number',
        'effective_date',
        'effective_date_na',
        'expiry_date',
        'expiry_date_na',
        'note',
        'file_attachment',
        'created_by_user_id',
        'created_by_code',
        'created_by_log',
        'notif_h90_sent_at',
        'notif_h60_sent_at',
        'notif_h30_sent_at',
        'notif_h14_sent_at',
        'notif_h7_sent_at',
        'notif_h3_sent_at',
        'notif_h1_sent_at',
        'notif_h0_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'parent_agreement_id' => 'integer',
            'drafting_review_id' => 'integer',
            'no_urut_dokumen' => 'integer',
            'effective_date_na' => 'boolean',
            'expiry_date_na' => 'boolean',
            'notif_h90_sent_at' => 'datetime',
            'notif_h60_sent_at' => 'datetime',
            'notif_h30_sent_at' => 'datetime',
            'notif_h14_sent_at' => 'datetime',
            'notif_h7_sent_at' => 'datetime',
            'notif_h3_sent_at' => 'datetime',
            'notif_h1_sent_at' => 'datetime',
            'notif_h0_sent_at' => 'datetime',
        ];
    }

    /** Written by the hourly notification run, not by people. */
    protected function auditExcept(): array
    {
        return array_values(array_filter($this->getFillable(), fn (string $column): bool => str_starts_with($column, 'notif_')));
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_agreement_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_agreement_id');
    }

    public function draftingReview(): BelongsTo
    {
        return $this->belongsTo(self::class, 'drafting_review_id');
    }

    /** The document made from this drafting review. */
    public function derivedDocument(): HasOne
    {
        return $this->hasOne(self::class, 'drafting_review_id');
    }

    /** How people refer to this record: its number, or its title while it has none. */
    public function label(): string
    {
        $number = trim((string) $this->document_number);

        return ! in_array(strtoupper($number), ['', 'N/A'], true) ? $number : ($this->document_title ?: '(tanpa nomor)');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AgreementHistory::class, 'agreement_id')->orderBy('id', 'asc');
    }

    public function emailNotifications(): HasMany
    {
        return $this->hasMany(EmailNotification::class, 'agreement_id');
    }
}
