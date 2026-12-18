<?php

namespace Database\Factories;

use App\Models\Skill;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Skill> */
class SkillFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(),
            'name' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'instructions' => fake()->paragraph(),
            'is_published' => true,
        ];
    }
}
