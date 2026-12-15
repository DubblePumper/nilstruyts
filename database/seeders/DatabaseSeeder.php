<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            if (Setting::query()->exists()) {
                return;
            }

            $portfolio = File::json(database_path('seeders/portfolio.json'), JSON_THROW_ON_ERROR);
            Setting::query()->create($portfolio['settings']);

            foreach ($portfolio['projects'] as $project) {
                Project::query()->create([...$project, 'is_published' => true]);
            }

            foreach ($portfolio['services'] as $service) {
                Service::query()->create($service);
            }
        });
    }
}
