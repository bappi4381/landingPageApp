<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->date('spent_on')->index();
            $t->string('type');
            $t->decimal('amount', 12, 2);
            $t->string('note')->nullable();
            $t->timestamps();
        });
        Schema::table('order_items', fn (Blueprint $t) => $t->unsignedInteger('damaged_qty')->default(0));
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('damaged_qty'));
    }
};
