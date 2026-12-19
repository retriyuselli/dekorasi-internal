<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Models\Company;
use App\Models\Project;
use App\Models\Prospect;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => 'Acara '.fake()->words(2, true),
            'prospect_id' => Prospect::factory(),
            'event_type' => fake()->randomElement(['pernikahan', 'gathering', 'pameran', 'lainnya']),
            'event_date' => fake()->dateTimeBetween('+1 day', '+3 months'),
            'venue' => fake()->company(),
            'address' => fake()->city(),
            'status' => ProjectStatus::Pending,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
