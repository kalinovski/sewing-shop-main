<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // URL slug for the storefront page /collection/{code}.
        Schema::table('collections', function (Blueprint $table) {
            $table->string('code', 160)->nullable()->unique()->after('name');
        });

        $taken = [];
        foreach (DB::table('collections')->orderBy('id')->get(['id', 'name']) as $row) {
            $base = Str::slug($row->name) ?: 'collection';
            $code = $base;
            for ($i = 2; in_array($code, $taken, true); $i++) {
                $code = $base.'-'.$i;
            }
            $taken[] = $code;
            DB::table('collections')->where('id', $row->id)->update(['code' => $code]);
        }
    }

    public function down(): void
    {
        Schema::table('collections', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
