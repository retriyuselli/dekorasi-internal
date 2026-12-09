<?php

namespace Database\Factories;

use App\Enums\EventType;
use App\Enums\ProjectStatus;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Project;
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
            'customer_id' => Customer::factory(),
            'event_type' => fake()->randomElement(EventType::cases()),
            'event_date' => fake()->dateTimeBetween('+1 day', '+3 months'),
            'venue' => fake()->company(),
            'address' => fake()->city(),
            'status' => ProjectStatus::New,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
