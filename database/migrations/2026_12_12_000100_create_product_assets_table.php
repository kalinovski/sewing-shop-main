<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The pattern's working files, kept apart from product_files (which buyers can download):
     * CorelDRAW sources and the PDFs sold on Etsy. Stored on the private "product_assets" disk,
     * downloadable from the manager only.
     */
    public function up(): void
    {
        Schema::create('product_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('kind', 20); // source (.cdr) | pdf | other
            $table->string('original_name');
            $table->string('path');
            $table->unsignedBigInteger('size_bytes');
            $table->string('mime', 120)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['product_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_assets');
    }
};
