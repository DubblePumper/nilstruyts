<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            if (! DB::table('services')->where('title', 'Fotografie')->exists()) {
                if (DB::table('services')->where('title', 'Fotoreportage')->exists()) {
                    DB::table('services')->where('title', 'Fotoreportage')->update(['title' => 'Fotografie']);
                } else {
                    DB::table('services')
                        ->where('title', 'Documentaire & reportage')
                        ->where('description', 'Ik vertrek vanuit een vraag en geef mensen de ruimte om zelf hun verhaal te vertellen, in interviews en op locatie.')
                        ->update([
                            'title' => 'Fotografie',
                            'description' => 'Van evenementen en portretten tot bijzondere momenten. Sfeer, compositie en oog voor detail staan centraal in elk beeld.',
                        ]);
                }
            }

            foreach ([
                ['eendracht-aalst', 'Sport', 'Liveproductie'],
                ['filmopleiding', 'Schoolprojecten', 'Videomontage'],
                ['rode-kruis-ninove', 'Documentaire', 'Camerawerk'],
            ] as [$slug, $previous, $category]) {
                DB::table('projects')->where('slug', $slug)->where('category', $previous)
                    ->update(['category' => $category, 'updated_at' => now()]);
            }
        });
    }

    public function down(): void
    {
        // Keep editorial changes because the previous labels cannot be inferred safely.
    }
};
