<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Shop filters, grouped:
 * - tags (type = filter) get a group (purpose, style, material, construction, language)
 *   and an "avoidable" flag: such tags are offered in the "Avoid" block (e.g. No zipper);
 * - products get sew_time (quick / evening / long) and size (mini / small / medium / large);
 * - skill level "hard" becomes "advanced".
 * smm-admin keyword tags (type = keyword) keep group = null.
 */
return new class extends Migration
{
    /** code => [name, group, avoidable] */
    private const TAGS = [
        // purpose
        'travel' => ['Travel', 'purpose', false],
        'reading' => ['Reading', 'purpose', false],
        'gift-idea' => ['Gift idea', 'purpose', false],
        'makeup' => ['Makeup & beauty', 'purpose', false],
        'phone' => ['Phone', 'purpose', false],
        'wristlet' => ['Wristlet', 'purpose', false],
        'crossbody' => ['Crossbody', 'purpose', false],
        'christmas' => ['Christmas', 'purpose', false],
        'easter' => ['Easter', 'purpose', false],
        'halloween' => ['Halloween', 'purpose', false],
        'kids' => ['For kids', 'purpose', false],
        // style
        'coquette' => ['Coquette & bows', 'style', false],
        'cute' => ['Cute & kawaii', 'style', false],
        'sporty' => ['Sporty', 'style', false],
        'casual' => ['Casual', 'style', false],
        'elegant' => ['Elegant', 'style', false],
        'minimal' => ['Minimal', 'style', false],
        // material
        'corduroy' => ['Corduroy', 'material', false],
        'canvas' => ['Canvas & duck', 'material', false],
        'cotton' => ['Cotton', 'material', false],
        'linen' => ['Linen', 'material', false],
        'denim' => ['Denim', 'material', false],
        'vinyl' => ['Clear vinyl', 'material', false],
        'mesh' => ['Mesh', 'material', false],
        // construction
        'zipper' => ['Zipper', 'construction', true],
        'snaps' => ['Snap buttons', 'construction', true],
        'magnetic-snap' => ['Magnetic snap', 'construction', false],
        'buttons' => ['Buttons', 'construction', false],
        'velcro' => ['Velcro', 'construction', false],
        'drawstring' => ['Drawstring', 'construction', false],
        'elastic' => ['Elastic', 'construction', false],
        'bias-binding' => ['Bias binding', 'construction', true],
        'trim' => ['Lace & trim', 'construction', true],
        'embroidery' => ['Embroidery', 'construction', true],
        'quilted' => ['Quilted & puffy', 'construction', false],
        'patchwork' => ['Patchwork', 'construction', false],
        'ruffles' => ['Ruffles', 'construction', false],
        'hardware' => ['Metal hardware', 'construction', false],
        // language of the instructions (English is always there)
        'lang-de' => ['German', 'language', false],
        'lang-fr' => ['French', 'language', false],
        'lang-es' => ['Spanish', 'language', false],
        'lang-pt' => ['Portuguese', 'language', false],
    ];

    public function up(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            $table->string('group', 20)->nullable()->after('type')->index();
            $table->boolean('avoidable')->default(false)->after('group');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('sew_time', 20)->nullable()->after('skill_level');
            $table->string('size', 20)->nullable()->after('sew_time');
        });

        DB::table('products')->where('skill_level', 'hard')->update(['skill_level' => 'advanced']);

        $now = now();
        foreach (self::TAGS as $code => [$name, $group, $avoidable]) {
            $exists = DB::table('tags')->where('type', 'filter')->where('code', $code)->exists();
            if ($exists) {
                // Existing tags keep their name; they only get a group.
                DB::table('tags')->where('type', 'filter')->where('code', $code)
                    ->update(['group' => $group, 'avoidable' => $avoidable, 'updated_at' => $now]);
            } else {
                DB::table('tags')->insert([
                    'type' => 'filter', 'code' => $code, 'name' => $name,
                    'group' => $group, 'avoidable' => $avoidable,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('products')->where('skill_level', 'advanced')->update(['skill_level' => 'hard']);

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['sew_time', 'size']);
        });

        Schema::table('tags', function (Blueprint $table) {
            $table->dropIndex(['group']);
            $table->dropColumn(['group', 'avoidable']);
        });
        // Tags added here stay (they may already be on products).
    }
};
