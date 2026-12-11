<?php

namespace Database\Factories;

use App\Services\BastPresetText;
use Illuminate\Database\Eloquent\Factories\Factory;

class BastPresetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => 'handover',
            'name' => fake()->unique()->words(3, true),
            'active' => true,
            'revision' => 1,
            'content' => BastPresetText::defaults('handover'),
        ];
    }

    public function forReturn(): static
    {
        return $this->state(fn () => ['type' => 'return', 'content' => BastPresetText::defaults('return')]);
    }
}
