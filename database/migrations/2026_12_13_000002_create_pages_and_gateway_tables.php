<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('headline');
            $table->string('subheadline')->nullable();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('template')->default('default');
            $table->string('status')->default('draft'); // draft | published
            $table->string('pixel_id')->nullable();     // empty => default pixel from settings
            $table->string('seo_title')->nullable();
            $table->string('seo_description')->nullable();
            $table->timestamp('offer_ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('page_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('landing_page_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // hero | video | features | gallery | offer | reviews | faq
            $table->json('content')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('type')->unique(); // bkash | nagad | sslcommerz | rocket | manual | cod
            $table->string('label');
            $table->text('credentials')->nullable(); // encrypted array
            $table->string('mode')->default('sandbox'); // sandbox | live
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();
        });

        Schema::create('landing_page_gateway', function (Blueprint $table) {
            $table->id();
            $table->foreignId('landing_page_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_gateway_id')->constrained()->cascadeOnDelete();
            $table->unique(['landing_page_id', 'payment_gateway_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_page_gateway');
        Schema::dropIfExists('payment_gateways');
        Schema::dropIfExists('page_sections');
        Schema::dropIfExists('landing_pages');
    }
};
