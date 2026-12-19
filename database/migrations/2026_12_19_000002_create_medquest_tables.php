<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->id();
                $table->string('kode_dept', 30)->unique();
                $table->string('nama_dept', 120);
                $table->string('deskripsi', 255)->nullable();
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
        }

        if (! Schema::hasTable('agreements')) {
            Schema::create('agreements', function (Blueprint $table) {
                $table->id();
                $table->string('doc_type', 30)->default('COOPERATION');
                $table->unsignedBigInteger('parent_agreement_id')->nullable()->index();
                $table->string('status_proses', 30)->default('PENGAJUAN')->index();
                $table->date('tanggal_selesai')->nullable()->index();
                $table->integer('no_urut_dokumen')->nullable();
                $table->string('department', 30)->index();
                $table->string('company_name', 150)->nullable()->index();
                $table->text('document_title')->nullable();
                $table->text('document_number');
                $table->string('issued_by', 255)->nullable();
                $table->string('principal_name', 255)->nullable();
                $table->string('customer', 255);
                $table->text('product_description');
                $table->string('form_of_agreement', 150)->nullable();
                foreach (['requested_date', 'review_sent_1', 'review_received_1', 'review_sent_2', 'review_received_2', 'approval_print_date', 'approval_signed_mjg_date', 'approval_sent_date', 'archived_lac_date'] as $col) {
                    $table->text($col)->nullable();
                }
                $table->string('serial_number', 150)->default('N/A');
                $table->date('effective_date')->nullable();
                $table->boolean('effective_date_na')->default(false);
                $table->date('expiry_date')->nullable()->index();
                $table->boolean('expiry_date_na')->default(false);
                $table->text('note')->nullable();
                $table->string('file_attachment', 255)->nullable();
                $table->unsignedBigInteger('created_by_user_id')->index();
                $table->string('created_by_code', 20);
                $table->text('created_by_log');
                foreach ([90, 60, 30, 14, 7, 3, 1, 0] as $h) {
                    $table->dateTime("notif_h{$h}_sent_at")->nullable();
                }
                $table->timestamps();
            });
        } else {
            Schema::table('agreements', function (Blueprint $table) {
                $add = [
                    'parent_agreement_id' => fn () => $table->unsignedBigInteger('parent_agreement_id')->nullable(),
                    'status_proses' => fn () => $table->string('status_proses', 30)->default('PENGAJUAN'),
                    'tanggal_selesai' => fn () => $table->date('tanggal_selesai')->nullable(),
                    'no_urut_dokumen' => fn () => $table->integer('no_urut_dokumen')->nullable(),
                    'company_name' => fn () => $table->string('company_name', 150)->nullable(),
                    'document_title' => fn () => $table->text('document_title')->nullable(),
                    'issued_by' => fn () => $table->string('issued_by', 255)->nullable(),
                    'principal_name' => fn () => $table->string('principal_name', 255)->nullable(),
                    'product_description' => fn () => $table->text('product_description')->nullable(),
                    'form_of_agreement' => fn () => $table->string('form_of_agreement', 150)->nullable(),
                    'serial_number' => fn () => $table->string('serial_number', 150)->default('N/A'),
                    'effective_date' => fn () => $table->date('effective_date')->nullable(),
                    'effective_date_na' => fn () => $table->boolean('effective_date_na')->default(false),
                    'expiry_date' => fn () => $table->date('expiry_date')->nullable(),
                    'expiry_date_na' => fn () => $table->boolean('expiry_date_na')->default(false),
                    'note' => fn () => $table->text('note')->nullable(),
                    'file_attachment' => fn () => $table->string('file_attachment', 255)->nullable(),
                    'created_by_user_id' => fn () => $table->unsignedBigInteger('created_by_user_id')->default(0),
                ];
                foreach ($add as $column => $definition) {
                    if (! Schema::hasColumn('agreements', $column)) {
                        $definition();
                    }
                }
                foreach (['requested_date', 'review_sent_1', 'review_received_1', 'review_sent_2', 'review_received_2', 'approval_print_date', 'approval_signed_mjg_date', 'approval_sent_date', 'archived_lac_date'] as $col) {
                    if (! Schema::hasColumn('agreements', $col)) {
                        $table->text($col)->nullable();
                    }
                }
                foreach ([90, 60, 30, 14, 7, 3, 1, 0] as $h) {
                    $col = "notif_h{$h}_sent_at";
                    if (! Schema::hasColumn('agreements', $col)) {
                        $table->dateTime($col)->nullable();
                    }
                }
            });
            foreach (['requested_date', 'review_sent_1', 'review_received_1', 'review_sent_2', 'review_received_2', 'approval_print_date', 'approval_signed_mjg_date', 'approval_sent_date', 'archived_lac_date'] as $col) {
                try {
                    Schema::table('agreements', function (Blueprint $table) use ($col) {
                        $table->text($col)->nullable()->change();
                    });
                } catch (Throwable) {
                }
            }
            try {
                Schema::table('agreements', function (Blueprint $table) {
                    foreach (['parent_agreement_id', 'company_name', 'status_proses', 'expiry_date', 'created_by_user_id', 'department'] as $col) {
                        if (! Schema::hasIndex('agreements', [$col])) {
                            $table->index($col);
                        }
                    }
                });
            } catch (Throwable) {
            }
        }

        if (Schema::hasTable('agreement_histories') && Schema::hasColumn('agreement_histories', 'aksi')) {
            try {
                Schema::table('agreement_histories', function (Blueprint $table) {
                    $table->string('aksi', 50)->default('CREATE')->change();
                });
            } catch (Throwable) {
            }
        }

        if (! Schema::hasTable('agreement_histories')) {
            Schema::create('agreement_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('agreement_id')->constrained('agreements')->cascadeOnDelete();
                $table->unsignedBigInteger('user_id');
                $table->string('kode_singkatan', 20);
                $table->date('tanggal_input');
                $table->text('catatan')->nullable();
                $table->string('aksi', 50)->default('CREATE');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
        }

        if (! Schema::hasTable('email_notifications')) {
            Schema::create('email_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('agreement_id')->constrained('agreements')->cascadeOnDelete();
                $table->unsignedBigInteger('user_id');
                $table->string('recipient_email', 150);
                $table->string('recipient_code', 20);
                $table->string('tipe_notif', 20);
                $table->integer('days_remaining');
                $table->string('subject', 255);
                $table->longText('body_html');
                $table->string('status_kirim', 50)->default('SENT');
                $table->text('keterangan_status')->nullable();
                $table->boolean('is_read')->default(false);
                $table->dateTime('sent_at')->nullable()->useCurrent();
            });
        }

        if (! Schema::hasTable('notification_recipients')) {
            Schema::create('notification_recipients', function (Blueprint $table) {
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

        if (! Schema::hasTable('smtp_settings')) {
            Schema::create('smtp_settings', function (Blueprint $table) {
                $table->unsignedInteger('id')->primary();
                $table->boolean('smtp_enabled')->default(false);
                $table->string('smtp_host', 150)->default('smtp.gmail.com');
                $table->integer('smtp_port')->default(587);
                $table->string('smtp_encryption', 20)->default('tls');
                $table->string('smtp_username', 150)->nullable()->default('');
                $table->text('smtp_password')->nullable();
                $table->string('sender_name', 150)->default('Medquest Agreement Reminder');
                $table->string('sender_email', 150)->default('noreply@medquest.co.id');
                $table->timestamp('updated_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('email_notifications');
        Schema::dropIfExists('agreement_histories');
        Schema::dropIfExists('notification_recipients');
        Schema::dropIfExists('agreements');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('smtp_settings');
    }
};
