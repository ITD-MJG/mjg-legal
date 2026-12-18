<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('agreements') && !Schema::hasColumn('agreements', 'company_name')) {
            Schema::table('agreements', function (Blueprint $table) {
                $table->string('company_name', 150)->nullable()->index()->after('department');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('agreements') && Schema::hasColumn('agreements', 'company_name')) {
            Schema::table('agreements', function (Blueprint $table) {
                $table->dropColumn('company_name');
            });
        }
    }
};
