<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('agreements')) {
            $cols = [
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
            Schema::table('agreements', function (Blueprint $table) use ($cols) {
                foreach ($cols as $col) {
                    if (Schema::hasColumn('agreements', $col)) {
                        $table->text($col)->nullable()->change();
                    }
                }
            });
        }
    }

    public function down(): void
    {
    }
};
