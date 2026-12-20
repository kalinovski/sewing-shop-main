<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Etsy payouts ("Ваши денежные средства … уже в пути!") read from the shop mailboxes. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etsy_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->nullable()->constrained()->nullOnDelete();
            $table->string('mail_account', 32);
            $table->unsignedInteger('imap_uid')->nullable();
            $table->string('email_message_id')->unique();
            $table->date('payout_date');
            $table->dateTime('email_datetime')->nullable();
            $table->char('currency', 3)->default('USD');
            $table->decimal('amount', 12, 2);
            $table->string('destination', 64)->nullable();
            $table->string('raw_subject', 500)->nullable();
            $table->timestamps();

            $table->index(['shop_id', 'payout_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etsy_payouts');
    }
};
