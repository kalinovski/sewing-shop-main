<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The table itself comes from 2026_07_08_000120 (email, source, subscribed_at,
 * unsubscribed_at). This adds what double opt-in needs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('email')->constrained()->nullOnDelete();
            // pending → active (after the confirmation link) → unsubscribed
            $table->string('status', 16)->default('pending')->after('user_id')->index();
            // Secret for the confirm / unsubscribe links.
            $table->string('token', 64)->nullable()->unique()->after('status');
            // Proof of consent: when (subscribed_at / confirmed_at) and from where.
            $table->string('ip_address', 45)->nullable()->after('source');
            $table->timestamp('confirmed_at')->nullable()->after('subscribed_at');
            $table->timestamp('confirmation_sent_at')->nullable()->after('unsubscribed_at');
        });
    }

    public function down(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropIndex(['status']);
            $table->dropUnique(['token']);
            $table->dropColumn(['status', 'token', 'ip_address', 'confirmed_at', 'confirmation_sent_at']);
        });
    }
};
