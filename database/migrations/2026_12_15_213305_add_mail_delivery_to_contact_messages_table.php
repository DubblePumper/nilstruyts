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
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->uuid('mail_id')->nullable()->unique();
            $table->string('mail_status', 16)->nullable();
            $table->unsignedTinyInteger('mail_attempts')->nullable();
            $table->timestamp('mail_due_at')->nullable();
            $table->index(['mail_status', 'mail_due_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropIndex(['mail_status', 'mail_due_at']);
            $table->dropUnique(['mail_id']);
            $table->dropColumn(['mail_id', 'mail_status', 'mail_attempts', 'mail_due_at']);
        });
    }
};
