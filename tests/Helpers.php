<?php

use App\Models\Guestbook;
use App\Models\GuestbookEntries;
use App\Models\GuestbookEntryIp;
use App\Models\User;

// Some custom helper functions we want available in all of our test cases.

/**
 * Create a user with a specific role.
 */
function userWithRole(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function standaloneGuestbook(): Guestbook
{
    return Guestbook::factory()->create([
        'user_id' => userWithRole('user')->id,
    ]);
}

function createGuestbook(User $user): Guestbook
{
    return Guestbook::factory()->create([
        'user_id' => $user->id,
    ]);
}

function createGuestbookEntry(
    Guestbook $guestbook,
    array $attributes = []
): GuestbookEntries {
    return $guestbook->entries()->create(array_merge([
        'name' => 'Test User',
        'comment' => 'example comment',
        'website' => 'https://example.com',
        'approved' => true,
    ], $attributes));
}

function autoCreateGuestbookEntries(Guestbook $guestbook, int $amount, array $attributes = []): array {
    $faker = fake();
    $entries = [];

    for ($i=0; $i < $amount ; $i++) { 
        $entries[] = $guestbook->entries()->create(array_merge([
            'name' => $faker->name(),
            'comment' => $faker->text(),
            'website' => $faker->url(),
            'approved' => true,
        ], $attributes));
    }

    return $entries;
}

function autoCreateGuestbookEntry(Guestbook $guestbook, array $attributes = []) {
    if($attributes) {
        return autoCreateGuestbookEntries($guestbook, 1, $attributes)[0];
    }

    return autoCreateGuestbookEntries($guestbook, 1)[0];
}

function sampleIP($seed = 1): GuestbookEntryIp
{
    $hash = md5($seed);
    $ip = long2ip(hexdec(substr($hash, 0, 8)));

    return new GuestbookEntryIp([
        'ip' => $ip,
        '',
    ]);
}

function entryAttributesArray(GuestbookEntries $entry, array $modifiedFields = []) {
    return array_merge([
        'guestbook_id' => $entry->guestbook->id,
        'name' => $entry->name,
        'comment' => $entry->comment,
        'website' => $entry->website,
        'approved' => $entry->approved,
    ], $modifiedFields);  
};