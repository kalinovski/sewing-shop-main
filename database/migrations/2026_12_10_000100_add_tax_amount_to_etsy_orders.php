<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sales tax / VAT the buyer paid on top of the price (Etsy collects and remits it).
 * In the e-mails: order total = (price − discount) + tax, so it is derived for existing orders.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('etsy_orders', function (Blueprint $table) {
            $table->decimal('tax_amount', 10, 2)->nullable()->after('discount_code');
        });

        DB::table('etsy_orders')
            ->whereNotNull('original_total')
            ->whereNotNull('order_total')
            ->update(['tax_amount' => DB::raw('GREATEST(0, ROUND(order_total - (original_total - COALESCE(discount_amount, 0)), 2))')]);
    }

    public function down(): void
    {
        Schema::table('etsy_orders', function (Blueprint $table) {
            $table->dropColumn('tax_amount');
        });
    }
};
