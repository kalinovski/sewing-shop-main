<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Etsy monthly statement CSV lines (actual fees, ads, refunds) and buyer country from the sold-orders CSV. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etsy_statement_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->char('month', 7);
            $table->date('line_date');
            $table->string('type', 32);
            $table->string('category', 24);
            $table->string('title', 255);
            $table->string('info', 255)->nullable();
            $table->string('etsy_order_id', 20)->nullable();
            $table->char('currency', 3)->default('USD');
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('fees', 12, 2)->default(0);
            $table->decimal('net', 12, 2)->default(0);
            $table->timestamps();

            $table->index(['shop_id', 'month']);
            $table->index(['shop_id', 'line_date']);
        });

        Schema::table('etsy_orders', function (Blueprint $table) {
            $table->string('ship_country', 64)->nullable()->after('buyer_username');
            $table->string('ship_state', 64)->nullable()->after('ship_country');
        });
    }

    public function down(): void
    {
        Schema::table('etsy_orders', fn (Blueprint $table) => $table->dropColumn(['ship_country', 'ship_state']));
        Schema::dropIfExists('etsy_statement_lines');
    }
};
