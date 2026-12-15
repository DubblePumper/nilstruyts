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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title', 120);
            $table->string('category', 80);
            $table->string('role', 160);
            $table->text('description');
            $table->text('image')->nullable();
            $table->text('video')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('status', 120)->nullable();
            $table->boolean('is_published')->default(false);
            $table->index(['is_published', 'id']);
            $table->index(['is_published', 'category']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
