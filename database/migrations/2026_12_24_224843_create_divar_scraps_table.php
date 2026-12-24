<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('divar_scraps', function (Blueprint $table) {
            $table->id();
            $table->string('category', 16);
            $table->unsignedInteger('city_id');
            $table->string('brand_model')->nullable();
            $table->string('scrap_key', 64)->unique();
            $table->timestamp('ads_saved_at')->nullable();
            $table->timestamp('ads_detail_saved_at')->nullable();
            $table->timestamps();

            $table->index(['category', 'city_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('divar_scraps');
    }
};
