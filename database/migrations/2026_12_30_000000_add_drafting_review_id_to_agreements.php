<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The drafting review a document was made from; one review makes one document.
        Schema::table('agreements', function (Blueprint $table) {
            $table->unsignedBigInteger('drafting_review_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('agreements', function (Blueprint $table) {
            $table->dropUnique(['drafting_review_id']);
            $table->dropColumn('drafting_review_id');
        });
    }
};
