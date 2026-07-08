<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->string('source', 30)->default('etsy');
            $table->string('external_id')->nullable();
            $table->string('reviewer_name');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('body');
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->boolean('is_verified')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['source', 'external_id']);
            $table->index(['is_published', 'is_featured', 'sort_order']);
        });

        Schema::create('review_aggregates', function (Blueprint $table) {
            $table->id();
            $table->string('source', 30)->unique();
            $table->decimal('average_rating', 3, 2)->default(0);
            $table->unsignedInteger('total_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_aggregates');
        Schema::dropIfExists('reviews');
    }
};
