<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Language for emails: the customer's chosen storefront language (account settings),
 * and for guests the language of the page where they subscribed or bought the gift card.
 * Null = English.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'newsletter_subscribers', 'gift_cards'] as $table) {
            if (! Schema::hasColumn($table, 'locale')) {
                Schema::table($table, fn (Blueprint $t) => $t->string('locale', 8)->nullable());
            }
        }
    }

    public function down(): void
    {
        foreach (['users', 'newsletter_subscribers', 'gift_cards'] as $table) {
            if (Schema::hasColumn($table, 'locale')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('locale'));
            }
        }
    }
};
