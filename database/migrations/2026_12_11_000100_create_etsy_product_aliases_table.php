<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Manual "this Etsy line is that product" decisions from the manager's
     * clean-up page, so later e-mail imports link the same title automatically.
     */
    public function up(): void
    {
        Schema::create('etsy_product_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->nullable()->constrained('shops')->nullOnDelete();
            $table->string('name');
            $table->char('name_hash', 40);
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['shop_id', 'name_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etsy_product_aliases');
    }
};
