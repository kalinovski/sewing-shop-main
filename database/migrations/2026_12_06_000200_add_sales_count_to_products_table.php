<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Units sold (Etsy orders imported from smm-admin + future on-site orders).
            $table->unsignedInteger('sales_count')->default(0)->after('is_featured');
            $table->timestamp('sales_synced_at')->nullable()->after('sales_count');
            $table->index('sales_count');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['sales_count']);
            $table->dropColumn(['sales_count', 'sales_synced_at']);
        });
    }
};
