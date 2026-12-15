<?php

namespace Database\Factories;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Setting>
 */
class SettingFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'brand' => fake()->company(),
            'tagline' => fake()->sentence(4),
            'intro' => fake()->paragraph(),
            'about' => fake()->paragraph(),
            'email' => fake()->safeEmail(),
            'phone' => '0470 00 00 00',
            'logo' => '/logo.webp',
        ];
    }
}
