<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $t) {
            $t->unsignedBigInteger('parent_id')->nullable()->index(); // sub-category (handled in code, no FK so SQLite can alter)
            $t->string('image')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
        });

        Schema::table('products', function (Blueprint $t) {
            $t->json('gallery')->nullable();
        });

        Schema::table('stock_movements', function (Blueprint $t) {
            $t->string('supplier')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn(['parent_id', 'image', 'is_active', 'sort_order']));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('gallery'));
        Schema::table('stock_movements', fn (Blueprint $t) => $t->dropColumn('supplier'));
    }
};
