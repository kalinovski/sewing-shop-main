<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->morphs('mediable');
            $table->string('type', 20);
            $table->string('role', 30)->default('gallery');
            $table->string('disk', 50)->default('public');
            $table->string('path');
            $table->string('alt')->nullable();
            $table->string('title')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['mediable_type', 'mediable_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
