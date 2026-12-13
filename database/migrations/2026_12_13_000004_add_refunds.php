<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->decimal('refunded_amount', 10, 2)->default(0));
        Schema::table('order_items', fn (Blueprint $t) => $t->unsignedInteger('refunded_qty')->default(0));
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('refunded_amount'));
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('refunded_qty'));
    }
};
