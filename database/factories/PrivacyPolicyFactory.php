<?php

namespace Database\Factories;

use App\Models\PrivacyPolicy;
use Illuminate\Database\Eloquent\Factories\Factory;

class PrivacyPolicyFactory extends Factory
{
    protected $model = PrivacyPolicy::class;

    public function definition(): array
    {
        return [
            'content' => fake()->paragraphs(3, true),
            'change_summary' => fake()->sentence(),
            'is_draft' => true,
            'visible' => true,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'is_draft' => true,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'is_draft' => false,
        ]);
    }

    public function hidden(): static
    {
        return $this->state(fn () => [
            'visible' => false,
        ]);
    }
}