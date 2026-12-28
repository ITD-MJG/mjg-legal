<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    // Mail is configured in .env only.
    public function up(): void
    {
        Schema::dropIfExists('smtp_settings');

        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();
        Permission::query()->where('name', 'like', '%-smtp-settings')->get()->each->delete();
        $registrar->forgetCachedPermissions();
    }

    // Restores the structure only; the saved settings are gone.
    public function down(): void
    {
        Schema::create('smtp_settings', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->uuid('uuid')->nullable()->unique();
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
};
