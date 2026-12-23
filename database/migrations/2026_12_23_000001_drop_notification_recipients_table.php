<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('notification_recipients');

        DB::table('permissions')->where('name', 'manage-notification-recipients')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    // Restores the empty table only; rows and permission grants are not recoverable.
    public function down(): void
    {
        if (Schema::hasTable('notification_recipients')) {
            return;
        }

        Schema::create('notification_recipients', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->nullable()->unique();
            $table->string('email', 150);
            $table->string('label', 120)->nullable();
            $table->string('department', 30)->default('ALL');
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('added_by_user_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }
};
