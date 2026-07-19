<?php

namespace Database\Factories;

use App\Models\Stakeholder;
use App\Models\StakeholderCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stakeholder>
 */
class StakeholderFactory extends Factory
{
    protected $model = Stakeholder::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stakeholder_category_id' => StakeholderCategory::factory(),
            'name' => fake()->name(),
            'organization' => fake()->company(),
            'title' => fake()->jobTitle(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->safeEmail(),
            'address' => fake()->address(),
            'likes' => fake()->optional()->sentence(),
            'dislikes' => fake()->optional()->sentence(),
            'expectations' => fake()->optional()->sentence(),
            'requirements' => fake()->optional()->sentence(),
            'influence_level' => fake()->randomElement(['low', 'medium', 'high']),
            'interest_level' => fake()->randomElement(['low', 'medium', 'high']),
            'communication_preference' => fake()->randomElement(['email', 'phone', 'in-person']),
            'notes' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}
