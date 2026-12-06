<?php

use Illuminate\Testing\TestResponse;

TestResponse::macro('assertSeeGuestbookEntry', function (
    string $author,
    string $comment,
    ?string $website = null
) {
    $this->assertSeeText($author)
        ->assertSeeText($comment);

    if ($website !== null) {
        $this->assertSeeText($website);
    }

    return $this;
});

/**
 * @mixin TestResponse
 */
TestResponse::macro('assertCannotSeeGuestbookEntry', function (
    string $author,
    string $comment,
    ?string $website = null
) {
    $this->assertDontSeeText($author)
        ->assertDontSeeText($comment);

    if ($website !== null) {
        $this->assertDontSeeText($website);
    }

    return $this;
});
