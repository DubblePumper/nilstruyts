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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('brand', 120);
            $table->string('tagline', 120);
            $table->text('intro');
            $table->text('about');
            $table->string('email', 254);
            $table->string('phone', 32)->nullable();
            $table->string('domain', 254)->nullable();
            $table->text('logo')->nullable();
            $table->text('portrait')->nullable();
            $table->text('showreel')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
