<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Temporary download links for a buyer who cannot download from Etsy:
 * one PDF, or several packed into a zip, valid for a few days and a few downloads.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_shares', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->json('asset_ids');
            // Several files: the zip built for the link, on the private assets disk. Null for a single file.
            $table->string('zip_path')->nullable();
            $table->string('file_name');
            $table->unsignedSmallInteger('max_downloads');
            $table->unsignedSmallInteger('downloads')->default(0);
            $table->timestamp('expires_at')->index();
            $table->timestamp('last_downloaded_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_shares');
    }
};
