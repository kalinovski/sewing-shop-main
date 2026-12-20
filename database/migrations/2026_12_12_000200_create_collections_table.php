<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lookup list edited in Settings → Справочники.
        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // products.collection (the name as text) stays: smm-admin reads it, the shop keeps it in step.
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('collection_id')->nullable()->after('category_id')
                ->constrained('collections')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('collection_id');
        });
        Schema::dropIfExists('collections');
    }
};
