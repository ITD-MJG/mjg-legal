<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const SYSTEM_TYPES = [
        'COOPERATION' => 'LOG OF COOPERATION AGREEMENT',
        'COMPANY' => 'ORIGINAL COMPANY DOCUMENT',
        'PRINCIPAL' => 'LOG OF PRINCIPAL DOCUMENT',
        'DRAFTING_REVIEW' => 'LOG OF REQUESTED DRAFTING OR REVIEW AGREEMENT AND COMPANY DOCUMENTS',
    ];

    public function up(): void
    {
        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code', 50)->unique();
            $table->string('title');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        foreach (self::SYSTEM_TYPES as $code => $title) {
            DB::table('document_types')->insert([
                'uuid' => (string) Str::uuid(),
                'code' => $code,
                'title' => $title,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_types');
    }
};
