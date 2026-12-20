<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->string('code', 19)->unique(); // XXXX-XXXX-XXXX-XXXX
            $table->decimal('initial_amount', 10, 2);
            $table->decimal('balance', 10, 2);
            $table->char('currency', 3)->default('USD');
            // pending (bought, not paid yet) → active → disabled (by the manager)
            $table->string('status', 16)->default('pending')->index();
            // The order that bought it; null when issued in the manager.
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('purchaser_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_name', 100)->nullable();
            $table->string('recipient_email');
            $table->string('sender_name', 100)->nullable();
            $table->text('message')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        // Every change of a balance: spent on an order (+), given back (−).
        Schema::create('gift_card_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gift_card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            // 'patterns' or 'gift_card' (buying a gift card).
            $table->string('kind', 16)->default('patterns')->after('number');
            // Part of the order paid with a gift card; `total` is what is left to pay.
            $table->decimal('gift_card_amount', 10, 2)->default(0)->after('discount');
            $table->foreignId('gift_card_id')->nullable()->after('gift_card_amount')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gift_card_id');
            $table->dropColumn(['kind', 'gift_card_amount']);
        });
        Schema::dropIfExists('gift_card_transactions');
        Schema::dropIfExists('gift_cards');
    }
};
