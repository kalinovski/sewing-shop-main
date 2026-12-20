<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Consumer rights (Kazakhstan seller, EU buyers): consents given at checkout, the contract copy
 * sent after payment, every file transfer, and withdrawals / problem reports with their history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('privacy_accepted_at')->nullable();
            $table->timestamp('digital_consent_at')->nullable();
            $table->string('terms_version', 40)->nullable();
            $table->string('privacy_version', 40)->nullable();
            $table->string('digital_consent_version', 40)->nullable();
            $table->string('consent_locale', 8)->nullable();
            // Texts the customer accepted, with every value filled in, and the contract copy sent by email.
            $table->longText('consent_snapshot')->nullable();
            $table->timestamp('confirmation_sent_at')->nullable();
        });

        Schema::table('order_items', function (Blueprint $table) {
            // active, withdrawing (refund in progress: downloads paused), refunded
            $table->string('status', 20)->default('active');
            // What the customer actually paid for this line after discounts and the gift card share.
            $table->decimal('paid_amount', 10, 2)->nullable();
            $table->decimal('gift_card_share', 10, 2)->default(0);
            $table->timestamp('refunded_at')->nullable();
        });

        Schema::create('download_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_asset_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Retries and range requests of one download share this key.
            $table->char('download_key', 40)->index();
            $table->timestamp('started_at');
            $table->unsignedBigInteger('bytes_sent')->default(0);
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('range', 100)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();
            $table->index(['order_item_id', 'bytes_sent']);
        });

        Schema::create('order_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // withdrawal (cancel before/after download), problem (damaged, duplicate…), official (formal claim under KZ law)
            $table->string('kind', 20);
            // received, under_review, refunded, refund_failed, resolved, rejected
            $table->string('status', 20)->default('received')->index();
            $table->string('name')->nullable();
            $table->string('email');
            $table->string('order_number', 40)->nullable();
            $table->json('item_ids')->nullable();
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('reason', 40)->nullable();
            $table->text('details')->nullable();
            $table->string('locale', 8)->nullable();
            $table->timestamp('received_at');
            $table->timestamp('receipt_sent_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->string('refund_reference')->nullable();
            $table->boolean('automatic')->default(false);
            $table->json('history')->nullable();
            $table->text('admin_note')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('legal_versions', function (Blueprint $table) {
            $table->id();
            $table->string('document', 20); // terms, privacy, consent
            $table->string('version', 40);
            $table->json('values');
            $table->timestamps();
            $table->unique(['document', 'version']);
        });

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'print_formats')) {
                $table->string('print_formats', 120)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_versions');
        Schema::dropIfExists('order_claims');
        Schema::dropIfExists('download_events');
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn(['status', 'paid_amount', 'gift_card_share', 'refunded_at']));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn([
            'privacy_accepted_at', 'digital_consent_at', 'terms_version', 'privacy_version',
            'digital_consent_version', 'consent_locale', 'consent_snapshot', 'confirmation_sent_at',
        ]));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('print_formats'));
    }
};
