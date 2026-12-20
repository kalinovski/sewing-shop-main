<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One database for the shop and smm-admin (the super-admin marketing app).
 *
 * The catalog, shops, tags, files and users are shared: smm-admin reads and writes
 * products / shops / tags / taggables / media / users. Everything that is only about
 * marketing keeps its smm_* table (database/schema/smm_tables.sql).
 * Data is moved by `php artisan smm:merge`.
 */
return new class extends Migration
{
    private const MORPHS = [
        'App\\Models\\Product' => 'product',
        'App\\Models\\BlogPost' => 'blog_post',
        'App\\Models\\Page' => 'page',
        'App\\Models\\Shop' => 'shop',
    ];

    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            // store = a storefront; channel = a marketing-only brand (e.g. a YouTube channel).
            $table->string('kind', 20)->default('store')->after('code')->index();
            $table->string('color', 20)->nullable()->after('theme');
            $table->string('homepage_url', 2048)->nullable()->after('color');
            $table->longText('base_prompt')->nullable()->after('description');
        });

        Schema::table('products', function (Blueprint $table) {
            // pattern = sold on the site; video = a YouTube tutorial kept for marketing.
            $table->string('kind', 20)->default('pattern')->after('shop_id')->index();
            $table->string('link', 2048)->nullable()->after('description');
            $table->unsignedBigInteger('etsy_listing_id')->nullable()->after('link')->index();
            $table->boolean('is_active')->default(true)->after('is_featured')
                ->comment('Used in marketing (smm-admin); storefront visibility is is_published');

            // Marketing facts for the AI (smm-admin).
            $table->string('collection')->nullable();
            $table->boolean('is_new')->default(false);
            $table->boolean('is_evergreen')->default(true);
            $table->json('season')->nullable();
            $table->json('features')->nullable();
            $table->json('measurements')->nullable();
            $table->json('materials')->nullable();
            $table->string('listing_url', 2048)->nullable();
            $table->string('youtube_url', 2048)->nullable();
        });

        Schema::table('media', function (Blueprint $table) {
            $table->string('original_name')->nullable()->after('path');
            $table->string('mime_type', 120)->nullable()->after('original_name');
            $table->unsignedBigInteger('size')->nullable()->after('mime_type');
        });

        Schema::table('tags', function (Blueprint $table) {
            // filter = shown to shoppers; keyword = SEO / marketing keyword.
            $table->string('type', 20)->default('filter')->after('id')->index();
            $table->boolean('is_base')->default(false)->after('name');
            $table->unsignedInteger('sort_order')->default(0)->after('is_base');
            // The same word may be both a shopper filter and a keyword.
            $table->dropUnique('tags_code_unique');
            $table->unique(['type', 'code']);
        });

        Schema::table('taggables', function (Blueprint $table) {
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_super_admin')->default(false)->after('is_admin');
            $table->text('two_factor_secret')->nullable()->after('password');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
        });

        // Short morph names instead of class names, shared by both apps.
        foreach (self::MORPHS as $class => $alias) {
            DB::table('media')->where('mediable_type', $class)->update(['mediable_type' => $alias]);
            DB::table('taggables')->where('taggable_type', $class)->update(['taggable_type' => $alias]);
            DB::table('external_links')->where('linkable_type', $class)->update(['linkable_type' => $alias]);
        }

        // MySQL DDL dumped from smm-admin; the in-memory SQLite used by tests has no use for it.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            Schema::disableForeignKeyConstraints();
            DB::unprepared(file_get_contents(database_path('schema/smm_tables.sql')));
            Schema::enableForeignKeyConstraints();
        }
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        preg_match_all('/CREATE TABLE `([^`]+)`/', file_get_contents(database_path('schema/smm_tables.sql')), $m);
        foreach ($m[1] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        foreach (self::MORPHS as $class => $alias) {
            DB::table('media')->where('mediable_type', $alias)->update(['mediable_type' => $class]);
            DB::table('taggables')->where('taggable_type', $alias)->update(['taggable_type' => $class]);
            DB::table('external_links')->where('linkable_type', $alias)->update(['linkable_type' => $class]);
        }

        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['is_super_admin', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']));
        Schema::table('taggables', fn (Blueprint $t) => $t->dropTimestamps());
        DB::table('tags')->where('type', '!=', 'filter')->delete();
        Schema::table('tags', function (Blueprint $t) {
            $t->dropUnique(['type', 'code']);
            $t->unique('code');
            $t->dropColumn(['type', 'is_base', 'sort_order']);
        });
        Schema::table('media', fn (Blueprint $t) => $t->dropColumn(['original_name', 'mime_type', 'size']));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn([
            'kind', 'link', 'etsy_listing_id', 'is_active', 'collection', 'is_new', 'is_evergreen',
            'season', 'features', 'measurements', 'materials', 'listing_url', 'youtube_url',
        ]));
        Schema::table('shops', fn (Blueprint $t) => $t->dropColumn(['kind', 'color', 'homepage_url', 'base_prompt']));
    }
};
