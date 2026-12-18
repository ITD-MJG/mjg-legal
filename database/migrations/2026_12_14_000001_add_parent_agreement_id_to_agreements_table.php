<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('agreements') && !Schema::hasColumn('agreements', 'parent_agreement_id')) {
            Schema::table('agreements', function (Blueprint $table) {
                $table->unsignedBigInteger('parent_agreement_id')->nullable()->index()->after('doc_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('agreements') && Schema::hasColumn('agreements', 'parent_agreement_id')) {
            Schema::table('agreements', function (Blueprint $table) {
                $table->dropColumn('parent_agreement_id');
            });
        }
    }
};
