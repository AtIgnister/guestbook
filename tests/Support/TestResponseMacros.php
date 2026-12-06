<?php

use App\Models\GuestbookEntries;
use Illuminate\Testing\TestResponse;

TestResponse::macro('assertSeeGuestbookEntry', function (
    GuestbookEntries ...$guestbookEntries
) {
    foreach ($guestbookEntries as $entry) { 
        $this->assertSeeText($entry->name)
            ->assertSeeText($entry->comment);

        if ($entry->website !== null) {
            $this->assertSeeText($entry->website);
        }
    }

    return $this;
});

/**
 * @mixin TestResponse
 */
TestResponse::macro('assertCannotSeeGuestbookEntry', function (
    GuestbookEntries ...$guestbookEntries
) {
    foreach ($guestbookEntries as $entry) { 
        $this->assertDontSeeText($entry->name)
            ->assertDontSeeText($entry->comment);

        if ($entry->website !== null) {
            $this->assertDontSeeText($entry->website);
        }
    }



    return $this;
});
