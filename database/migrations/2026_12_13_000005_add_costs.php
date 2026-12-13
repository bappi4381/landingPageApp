<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->decimal('cost_price', 10, 2)->nullable());
        Schema::table('order_items', fn (Blueprint $t) => $t->decimal('unit_cost', 10, 2)->nullable());
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('cost_price'));
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('unit_cost'));
    }
};
