<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('settings')
                ->where('intro', 'Ik ben Nils Truyts, videograaf en editor. Van live sport tot documentaire, ik verzorg het camerawerk en de montage.')
                ->update(['intro' => 'Videograaf, cameramaker en editor. Van live sport tot documentaire en creatieve filmprojecten.']);

            DB::table('settings')
                ->where('about', 'Ik ben Nils Truyts. Na vier jaar filmopleiding studeer ik nu Podium- en Eventtechnieken aan het RITCS in Brussel. Bij Eendracht Aalst sta ik achter de camera voor de livestreams van wedstrijden. Langs de zijlijn telt elke seconde. In de montagekamer neem ik juist de tijd om het ritme van een verhaal te vinden.')
                ->update(['about' => 'Ik ben Nils Truyts, student Podium- en Eventtechnieken aan het RITCS in Brussel. Na vier jaar filmopleiding bouw ik verder aan mijn ervaring in camerawerk, montage en liveproductie, onder meer bij Eendracht Aalst.']);
        });
    }

    public function down(): void
    {
        // Existing V4 text and migrated text are indistinguishable. Keep both on rollback.
    }
};
