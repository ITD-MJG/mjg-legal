<?php

namespace App\Services;

use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MedquestDatabaseService
{
    public function ensure(): void
    {
        try {
            $revMarker = storage_path('framework/medquest_rev.txt');
            $currentRev = '2026-12-15-v27-drafting-canceled-sidebar';
            if (!@file_exists($revMarker) || trim((string) @file_get_contents($revMarker)) !== $currentRev) {
                Artisan::call('view:clear');
                if (function_exists('opcache_invalidate')) {
                    @opcache_invalidate(app_path('helpers.php'), true);
                }
                if (function_exists('opcache_reset')) {
                    @opcache_reset();
                }
                if (Schema::hasTable('agreement_histories')) {
                    try {
                        DB::statement("ALTER TABLE agreement_histories MODIFY COLUMN aksi VARCHAR(50) NOT NULL DEFAULT 'CREATE'");
                    } catch (\Throwable $e) {
                    }
                }
                if (Schema::hasTable('users')) {
                    try {
                        DB::statement("ALTER TABLE users MODIFY COLUMN role VARCHAR(30) NOT NULL DEFAULT 'user'");
                    } catch (\Throwable $e) {
                    }
                }
                @file_put_contents($revMarker, $currentRev);
            }

            if (!Schema::hasTable('users')) {
                Artisan::call('migrate', [
                    '--seed'  => true,
                    '--force' => true,
                ]);
            } else {
                if (!Schema::hasColumn('users', 'allowed_departments')) {
                    Schema::table('users', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->text('allowed_departments')->nullable();
                    });
                }
                if (Schema::hasTable('agreements')) {
                    if (!Schema::hasColumn('agreements', 'status_proses')) {
                        Schema::table('agreements', function (\Illuminate\Database\Schema\Blueprint $table) {
                            $table->string('status_proses', 30)->default('PENGAJUAN')->index();
                        });
                    }
                    if (!Schema::hasColumn('agreements', 'tanggal_selesai')) {
                        Schema::table('agreements', function (\Illuminate\Database\Schema\Blueprint $table) {
                            $table->date('tanggal_selesai')->nullable()->index();
                        });
                    }
                    if (!Schema::hasColumn('agreements', 'notif_h0_sent_at')) {
                        Schema::table('agreements', function (\Illuminate\Database\Schema\Blueprint $table) {
                            $table->dateTime('notif_h0_sent_at')->nullable();
                        });
                    }
                    if (!Schema::hasColumn('agreements', 'parent_agreement_id')) {
                        Schema::table('agreements', function (\Illuminate\Database\Schema\Blueprint $table) {
                            $table->unsignedBigInteger('parent_agreement_id')->nullable()->index();
                        });
                    }
                    if (!Schema::hasColumn('agreements', 'company_name')) {
                        Schema::table('agreements', function (\Illuminate\Database\Schema\Blueprint $table) {
                            $table->string('company_name', 150)->nullable()->index();
                        });
                    }
                    $draftingCols = [
                        'form_of_agreement'        => 150,
                        'requested_date'           => 50,
                        'review_sent_1'            => 50,
                        'review_received_1'        => 50,
                        'review_sent_2'            => 50,
                        'review_received_2'        => 50,
                        'approval_print_date'      => 50,
                        'approval_signed_mjg_date' => 50,
                        'approval_sent_date'       => 50,
                        'archived_lac_date'        => 50,
                    ];
                    foreach ($draftingCols as $colName => $colLen) {
                        if (!Schema::hasColumn('agreements', $colName)) {
                            Schema::table('agreements', function (\Illuminate\Database\Schema\Blueprint $table) use ($colName, $colLen) {
                                $table->string($colName, $colLen)->nullable();
                            });
                        }
                    }
                }
                if (Schema::hasTable('users')) {
                    User::where('role', 'drafting_review')->update([
                        'role'               => 'admin',
                        'departemen_default' => 'ALL',
                    ]);
                }
                if (Schema::hasTable('departments')) {
                    foreach ([
                        ['kode_dept' => 'MMG', 'nama_dept' => 'MMG Division', 'deskripsi' => 'Divisi MMG'],
                        ['kode_dept' => 'HC',  'nama_dept' => 'Human Capital (HC)', 'deskripsi' => 'Divisi Human Capital'],
                        ['kode_dept' => 'MOS', 'nama_dept' => 'MOS Division', 'deskripsi' => 'Divisi MOS'],
                    ] as $extraDept) {
                        Department::firstOrCreate(
                            ['kode_dept' => $extraDept['kode_dept']],
                            ['nama_dept' => $extraDept['nama_dept'], 'deskripsi' => $extraDept['deskripsi']]
                        );
                    }
                }
                if (!Schema::hasTable('notification_recipients')) {
                    Schema::create('notification_recipients', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->id();
                        $table->string('email', 150);
                        $table->string('label', 120)->nullable();
                        $table->string('department', 30)->default('ALL');
                        $table->boolean('is_active')->default(true);
                        $table->unsignedBigInteger('added_by_user_id')->nullable();
                        $table->timestamps();
                        $table->unique(['email', 'department']);
                    });
                }
            }
        } catch (\Throwable $e) {
        }
    }
}
