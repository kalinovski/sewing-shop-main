<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** FAQ sections managed in the manager; questions belong to a section instead of a free-text topic. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faq_sections', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('title', 150);
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('faq_items', function (Blueprint $table) {
            $table->dropColumn('topic');
        });
        Schema::table('faq_items', function (Blueprint $table) {
            $table->foreignId('section_id')->after('id')->constrained('faq_sections')->restrictOnDelete();
            $table->string('code', 60)->nullable()->unique()->after('section_id');
        });
    }

    public function down(): void
    {
        Schema::table('faq_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('section_id');
            $table->dropColumn('code');
            $table->string('topic', 100)->nullable()->after('id');
        });
        Schema::dropIfExists('faq_sections');
    }
};
