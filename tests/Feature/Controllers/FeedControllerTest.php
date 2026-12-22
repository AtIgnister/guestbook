<?php

test('RSS Feed renders for guestbook', function () {
    $user = userWithRole('user');
    $guestbook = createGuestbook($user);
    $guestbookName = $guestbook->name;
    $guestbookAuthorName = $guestbook->author_name ?? $guestbook->name;

    $this->get(route('entries.feed', $guestbook))
        ->assertOk()
        ->assertSeeHtml("<name>$guestbookName</name>")
        ->assertSeeHtml("<title>$guestbookName Entries</title>")
        ->assertSeeHtml("<author>\n<name>$guestbookAuthorName</name>\n</author>\n");
});


//TODO: check for individual entries