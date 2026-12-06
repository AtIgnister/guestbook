<?php

namespace Database\Factories;

use App\Models\GuestbookEntryIp;
use App\Models\IpBan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IpBan>
 */
class IpBanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'guestbook_entry_ip_id' => GuestbookEntryIp::factory(), // link to an IP
            'guestbook_id' => null, // nullable
            'is_global' => false, // default local ban
        ];
    }
}
