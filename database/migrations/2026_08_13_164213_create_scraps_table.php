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
        Schema::create('scraps', function (Blueprint $table) {
            $table->id();
            $table->string('source', 16);
            $table->string('scrap_key', 32);
            $table->string('category', 64);
            $table->unsignedSmallInteger('total_pages')->nullable();
            $table->timestamp('products_saved_at')->nullable();
            $table->timestamp('variants_saved_at')->nullable();
            $table->timestamps();

            $table->unique(['source', 'scrap_key', 'category']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scraps');
    }
};
