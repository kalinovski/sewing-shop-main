<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            // Page builder content: a list of blocks (see App\Support\PageBlocks).
            $table->json('blocks')->nullable()->after('body');
        });

        // Messages sent through the contact form block.
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 190);
            $table->string('topic', 120)->nullable();
            $table->text('message');
            $table->string('page_code', 120)->nullable();
            $table->string('locale', 5)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn('blocks'));
    }
};
