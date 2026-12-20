<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Full-text indexes for site search (MySQL / MariaDB only; other drivers fall back to plain matching). */
return new class extends Migration
{
    private function supported(): bool
    {
        return in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true);
    }

    public function up(): void
    {
        if (! $this->supported()) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            $table->fullText(['name', 'short_description', 'description'], 'products_search_fulltext');
        });

        Schema::table('blog_posts', function (Blueprint $table) {
            $table->fullText(['title', 'excerpt', 'body'], 'blog_posts_search_fulltext');
        });
    }

    public function down(): void
    {
        if (! $this->supported()) {
            return;
        }

        Schema::table('products', fn (Blueprint $table) => $table->dropFullText('products_search_fulltext'));
        Schema::table('blog_posts', fn (Blueprint $table) => $table->dropFullText('blog_posts_search_fulltext'));
    }
};
