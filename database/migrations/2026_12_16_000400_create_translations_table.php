<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Storefront translations of catalog/blog texts. English stays in the original columns
// (smm-admin reads them); other languages live here, one row per record, language and field.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('translatable_type', 40);
            $table->unsignedBigInteger('translatable_id');
            $table->string('locale', 8);
            $table->string('field', 40);
            $table->longText('value');
            // sha1 of the English text this was translated from: a different hash = outdated.
            $table->char('source_hash', 40);
            $table->boolean('is_machine')->default(true);
            $table->timestamps();

            $table->unique(['translatable_type', 'translatable_id', 'locale', 'field'], 'translations_unique');
            $table->index(['locale', 'translatable_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
