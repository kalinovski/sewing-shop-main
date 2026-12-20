<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per buyer (by e-mail), for both Etsy orders and the site's own orders.
 * The totals are kept here so the Покупатели list sorts instantly; App\Services\Customers recounts them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('email', 191)->unique();
            $table->string('etsy_username', 64)->nullable();
            $table->string('name')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('country', 64)->nullable();

            $table->unsignedInteger('etsy_orders')->default(0);
            $table->unsignedInteger('etsy_items')->default(0);
            $table->decimal('etsy_revenue', 10, 2)->default(0);
            $table->unsignedInteger('site_orders')->default(0);
            $table->unsignedInteger('site_items')->default(0);
            $table->decimal('site_revenue', 10, 2)->default(0);

            $table->unsignedInteger('orders_count')->default(0)->index();
            $table->unsignedInteger('items_count')->default(0)->index();
            $table->decimal('revenue', 10, 2)->default(0)->index();
            $table->dateTime('first_order_at')->nullable()->index();
            $table->dateTime('last_order_at')->nullable()->index();
            $table->string('first_source', 8)->nullable();

            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::table('etsy_orders', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('shop_id')->constrained()->nullOnDelete();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('customer_id'));
        Schema::table('etsy_orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('customer_id'));
        Schema::dropIfExists('customers');
    }
};
