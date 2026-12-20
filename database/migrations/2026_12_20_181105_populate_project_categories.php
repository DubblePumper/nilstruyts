<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $timestamps = ['created_at' => now(), 'updated_at' => now()];
            foreach (['Fotografie', 'Camerawerk', 'Videomontage', 'Liveproductie'] as $name) {
                DB::table('categories')->updateOrInsert(
                    ['normalized_name' => Str::lower($name)],
                    ['name' => $name, 'show_when_empty' => true, ...$timestamps],
                );
            }

            $labels = DB::table('projects')->select('category')->distinct()->lazyById(100, 'category');
            foreach ($labels as $label) {
                $name = Str::squish($label->category);
                $key = Str::lower($name);
                $existing = DB::table('categories')->where('normalized_name', $key)->value('name');
                if ($existing === null) {
                    DB::table('categories')->insert(['name' => $name, 'normalized_name' => $key, ...$timestamps]);
                }

                $canonical = $existing ?? $name;
                if ($label->category !== $canonical) {
                    DB::table('projects')->where('category', $label->category)->update(['category' => $canonical]);
                }
            }
        });
    }

    public function down(): void
    {
        // Keep category names on existing projects and preserve any later administrator edits.
    }
};
