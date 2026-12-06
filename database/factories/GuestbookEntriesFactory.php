<?php

namespace Database\Factories;

use App\Models\Guestbook;
use App\Models\GuestbookEntries;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuestbookEntries>
 */
class GuestbookEntriesFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'guestbook_id' => Guestbook::factory(),
            'name' => $this->faker->name(),
            'comment' => $this->faker->sentence(),
            'posted_at' => now(),
        ];
    }
}
