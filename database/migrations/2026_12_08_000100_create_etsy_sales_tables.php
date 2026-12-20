<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Etsy sales read from the shops' order-confirmation e-mails (IMAP).
 * Replaces smm-admin's smm_etsy_orders / smm_etsy_order_items (left untouched).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etsy_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->nullable()->constrained('shops')->nullOnDelete();
            $table->string('mail_account', 32);
            $table->unsignedBigInteger('imap_uid')->nullable();
            $table->string('email_message_id')->unique();
            $table->string('etsy_order_id', 64)->nullable()->unique();
            $table->dateTime('order_datetime')->nullable()->index();
            $table->dateTime('email_datetime')->nullable();
            $table->string('currency', 8)->default('USD');
            $table->decimal('order_total', 10, 2)->nullable();
            $table->decimal('original_total', 10, 2)->nullable();
            $table->decimal('discount_amount', 10, 2)->nullable();
            $table->string('discount_code', 64)->nullable();
            $table->string('buyer_email')->nullable()->index();
            $table->string('buyer_username', 64)->nullable();
            $table->string('raw_subject', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('etsy_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('etsy_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_name');
            $table->string('etsy_listing_id', 32)->nullable()->index();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 10, 2)->nullable();
            $table->decimal('line_total', 10, 2)->nullable();
            $table->timestamps();
        });

        // One row per mailbox: the last IMAP UID fully processed (mail is read oldest → newest).
        Schema::create('etsy_mail_imports', function (Blueprint $table) {
            $table->id();
            $table->string('account', 32)->unique();
            $table->unsignedBigInteger('uid_validity')->nullable();
            $table->unsignedBigInteger('last_uid')->default(0);
            $table->unsignedInteger('mailbox_total')->default(0);
            $table->unsignedInteger('remaining')->default(0);
            $table->unsignedInteger('processed_total')->default(0);
            $table->json('recent_errors')->nullable();
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etsy_order_items');
        Schema::dropIfExists('etsy_orders');
        Schema::dropIfExists('etsy_mail_imports');
    }
};
