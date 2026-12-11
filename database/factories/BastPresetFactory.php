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
            'asset_scope' => 'single',
            'name' => fake()->unique()->words(3, true),
            'active' => true,
            'revision' => 1,
            'content' => BastPresetText::defaults('handover'),
        ];
    }

    public function multiple(): static
    {
        return $this->state(fn () => ['asset_scope' => 'multiple']);
    }

    public function forReturn(): static
    {
        return $this->state(fn () => ['type' => 'return', 'content' => BastPresetText::defaults('return')]);
    }
}
