<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->id();
                $table->string('kode_company', 30)->unique();
                $table->string('nama_company', 120);
                $table->string('deskripsi', 255)->nullable();
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
        }

        if (! Schema::hasColumn('departments', 'company_id')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->unsignedBigInteger('company_id')->nullable()->after('id')->index();
            });
        }

        if (Schema::hasTable('departments') && Schema::hasColumn('departments', 'company_id')) {
            $hasUnassigned = DB::table('departments')->whereNull('company_id')->exists();
            if ($hasUnassigned) {
                $companyId = DB::table('companies')->where('kode_company', 'MJG')->value('id');
                if (! $companyId) {
                    $companyId = DB::table('companies')->insertGetId([
                        'kode_company' => 'MJG',
                        'nama_company' => 'Medquest Jaya Global',
                        'deskripsi' => 'Medquest Jaya Global',
                        'created_at' => now(),
                    ]);
                }
                DB::table('departments')->whereNull('company_id')->update(['company_id' => $companyId]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('departments') && Schema::hasColumn('departments', 'company_id')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->dropColumn('company_id');
            });
        }

        Schema::dropIfExists('companies');
    }
};
