<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const TABLES = [
        'users',
        'companies',
        'departments',
        'agreements',
        'agreement_histories',
        'email_notifications',
        'notification_recipients',
        'smtp_settings',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            $this->addUuidColumn($table);
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::TABLES) as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'uuid')) {
                continue;
            }

            foreach (Schema::getIndexes($table) as $index) {
                if (($index['columns'] ?? []) === ['uuid']) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($index['name']));
                }
            }

            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn('uuid'));
        }
    }

    private function addUuidColumn(string $table): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        if (! Schema::hasColumn($table, 'uuid')) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->uuid('uuid')->nullable()->after('id'));
        }

        DB::table($table)->whereNull('uuid')->orderBy('id')->pluck('id')->each(function ($id) use ($table) {
            DB::table($table)->where('id', $id)->update(['uuid' => (string) Str::uuid()]);
        });

        $hasUnique = collect(Schema::getIndexes($table))->contains(
            fn (array $index) => ($index['columns'] ?? []) === ['uuid'] && (bool) ($index['unique'] ?? false)
        );

        if (! $hasUnique) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->unique('uuid'));
        }
    }
};
