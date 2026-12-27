<?php

test('guestbook owner can create entry reply', function ($amount) {
    $user = userWithRole('user');
    $guestbook = createGuestbook($user);

    $entries = autoCreateGuestbookEntries($guestbook, $amount);
    $chosenEntry = $entries[0];

    $this->actingAs($user)
        ->from('/')
        ->post(route('reply.create', ['entry' => $chosenEntry]), [
            'comment' => 'Example reply',
        ])
        ->assertRedirect('/')
        ->assertSessionHas('success', 'Reply posted successfully.');

    $this->assertDatabaseHas('guestbook_entries', [
        'guestbook_id' => $guestbook->id,
        'parent_entry_id' => $chosenEntry->parent_entry_id ?? $chosenEntry->id,
        'is_reply' => true,
        'name' => $guestbook->author_name ?? 'Author',
        'comment' => 'Example reply',
    ]);
})->with('entry amounts single page');

test('user without permission cannot create entry reply', function () {
    $owner = userWithRole('user');
    $anotherUser = userWithRole('user');

    $guestbook = createGuestbook($owner);
    $entry = autoCreateGuestbookEntries($guestbook, 1)[0];

    $this->actingAs($anotherUser)
        ->post(route('reply.create', ['entry' => $entry]), [
            'comment' => 'Example reply',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('guestbook_entries', [
        'comment' => 'Example reply',
    ]);
});

test('user cannot reply to an existing reply', function () {
    $user = userWithRole('user');
    $guestbook = createGuestbook($user);
    $reply = autoCreateGuestbookEntry($guestbook, ['is_reply' => true]);

    $this->actingAs($user)
        ->post(route('reply.create', ['entry' => $reply]), [
            'comment' => 'Another reply',
        ])
        ->assertForbidden();
});

test('reply requires a comment', function () {
    $user = userWithRole('user');
    $guestbook = createGuestbook($user);
    $entry = autoCreateGuestbookEntry($guestbook);

    $this->actingAs($user)
        ->post(route('reply.create', ['entry' => $entry]), [
            'comment' => '',
        ])
        ->assertSessionHasErrors('comment');
});

test('reply requires approval when guestbook requires approval', function () {
    $user = userWithRole('user');
    $guestbook = createGuestbook($user);

    $guestbook->update(['requires_approval' => true]);

    $entry = autoCreateGuestbookEntry($guestbook);

    $this->actingAs($user)
        ->post(route('reply.create', ['entry' => $entry]), [
            'comment' => 'Example reply',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('guestbook_entries', [
        'guestbook_id' => $guestbook->id,
        'comment' => 'Example reply',
        'approved' => false,
    ]);
});