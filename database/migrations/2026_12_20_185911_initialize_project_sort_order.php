<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('projects')->where('sort_order', 0)->update(['sort_order' => DB::raw('id')]);
    }

    public function down(): void
    {
        // Preserve the administrator's order until the column itself is rolled back.
    }
};
