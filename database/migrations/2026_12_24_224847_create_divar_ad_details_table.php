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
        Schema::create('divar_ad_details', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->string('title', 512)->nullable();
            $table->unsignedBigInteger('price')->nullable();
            $table->unsignedInteger('mileage')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('district', 128)->nullable();
            $table->string('published_at', 255)->nullable();
            $table->string('url', 1024)->nullable();
            $table->string('image_url', 1024)->nullable();
            $table->text('description')->nullable();
            $table->timestamp('validity_date')->nullable();
            $table->timestamps();

            $table->index('price');
            $table->index('year');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('divar_ad_details');
    }
};
