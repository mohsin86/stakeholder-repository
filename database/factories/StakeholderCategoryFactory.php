<?php

namespace Database\Factories;

use App\Models\StakeholderCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StakeholderCategory>
 */
class StakeholderCategoryFactory extends Factory
{
    protected $model = StakeholderCategory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->optional()->sentence(),
        ];
    }
}
