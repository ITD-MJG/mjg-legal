<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            try {
                DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` VARCHAR(30) NOT NULL DEFAULT 'user'");
            } catch (\Throwable $e) {
            }
        }

        if (Schema::hasTable('agreements')) {
            Schema::table('agreements', function (Blueprint $table) {
                $afterCol = Schema::hasColumn('agreements', 'product_description') ? 'product_description' : 'customer';

                if (!Schema::hasColumn('agreements', 'form_of_agreement')) {
                    $table->string('form_of_agreement', 150)->nullable()->after($afterCol);
                }
                if (!Schema::hasColumn('agreements', 'requested_date')) {
                    $table->string('requested_date', 50)->nullable()->after('form_of_agreement');
                }
                if (!Schema::hasColumn('agreements', 'review_sent_1')) {
                    $table->string('review_sent_1', 50)->nullable()->after('requested_date');
                }
                if (!Schema::hasColumn('agreements', 'review_received_1')) {
                    $table->string('review_received_1', 50)->nullable()->after('review_sent_1');
                }
                if (!Schema::hasColumn('agreements', 'review_sent_2')) {
                    $table->string('review_sent_2', 50)->nullable()->after('review_received_1');
                }
                if (!Schema::hasColumn('agreements', 'review_received_2')) {
                    $table->string('review_received_2', 50)->nullable()->after('review_sent_2');
                }
                if (!Schema::hasColumn('agreements', 'approval_print_date')) {
                    $table->string('approval_print_date', 50)->nullable()->after('review_received_2');
                }
                if (!Schema::hasColumn('agreements', 'approval_signed_mjg_date')) {
                    $table->string('approval_signed_mjg_date', 50)->nullable()->after('approval_print_date');
                }
                if (!Schema::hasColumn('agreements', 'approval_sent_date')) {
                    $table->string('approval_sent_date', 50)->nullable()->after('approval_signed_mjg_date');
                }
                if (!Schema::hasColumn('agreements', 'archived_lac_date')) {
                    $table->string('archived_lac_date', 50)->nullable()->after('approval_sent_date');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('agreements')) {
            Schema::table('agreements', function (Blueprint $table) {
                $cols = [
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
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('agreements', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
