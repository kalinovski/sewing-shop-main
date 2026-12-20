<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the file itself was made and last changed: read from its own metadata
 * (PDF info / XMP, CorelDRAW META-INF/metadata.xml), else the date on the uploader's disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_assets', function (Blueprint $table) {
            $table->timestamp('file_created_at')->nullable()->after('mime');
            $table->timestamp('file_modified_at')->nullable()->after('file_created_at');
        });
    }

    public function down(): void
    {
        Schema::table('product_assets', function (Blueprint $table) {
            $table->dropColumn(['file_created_at', 'file_modified_at']);
        });
    }
};
