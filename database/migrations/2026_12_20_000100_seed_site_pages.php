<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Records for the storefront pages that have their own design template, so they show up in
 * the admin's Pages list. Body stays empty: the site keeps showing the template until
 * the page gets content (later: blocks).
 */
return new class extends Migration
{
    private const PAGES = [
        ['code' => 'learn', 'title' => 'Learn to Sew', 'sort_order' => 10],
        ['code' => 'about', 'title' => 'About Us', 'sort_order' => 20],
        ['code' => 'contact', 'title' => 'Contact Us', 'sort_order' => 30],
        ['code' => 'faq', 'title' => 'Frequently Asked Questions', 'sort_order' => 40],
        ['code' => 'commercial-license', 'title' => 'Commercial License', 'sort_order' => 50],
    ];

    public function up(): void
    {
        $now = now();
        foreach (self::PAGES as $page) {
            if (DB::table('pages')->where('code', $page['code'])->exists()) {
                continue;
            }
            DB::table('pages')->insert($page + [
                'template' => $page['code'],
                'is_published' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('pages')
            ->whereIn('code', array_column(self::PAGES, 'code'))
            ->whereNull('body')
            ->delete();
    }
};
