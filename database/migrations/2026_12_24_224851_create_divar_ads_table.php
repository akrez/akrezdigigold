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
        Schema::create('divar_ads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('divar_scrap_id')->constrained('divar_scraps')->onDelete('cascade');
            $table->string('token', 64);
            $table->unsignedSmallInteger('page')->nullable();
            $table->unsignedInteger('mileage_normalized')->nullable();
            $table->foreignId('divar_ad_detail_id')->nullable()->constrained('divar_ad_details')->nullOnDelete();
            $table->timestamps();

            $table->unique(['divar_scrap_id', 'token']);
            $table->index('token');
            $table->index('divar_ad_detail_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('divar_ads');
    }
};
