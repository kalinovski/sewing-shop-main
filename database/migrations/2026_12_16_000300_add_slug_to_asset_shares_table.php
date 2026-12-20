<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The short readable part of a download link (/download/almond-mini-pouch?key=…), fixed when the link is made. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_shares', function (Blueprint $table) {
            $table->string('slug', 60)->default('pattern')->after('token');
        });
    }

    public function down(): void
    {
        Schema::table('asset_shares', function (Blueprint $table) {
            $table->dropColumn('slug');
        });
    }
};
