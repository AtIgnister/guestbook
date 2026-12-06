<?php

use App\Models\IpBan;
use App\Notifications\GuestbookEntryNotification;
use App\Services\AudioCaptcha;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;

dataset('invalid audio captcha tokens', [
    'nonexistent token' => [
        null,
        'ABC123',
    ],
    'incorrect answer' => [
        'ABC123',
        'WRONG1',
    ],
]);

dataset('valid audio captcha answers', [
    'uppercase answer' => ['ABC123'],
]);

test('guest can submit an entry to a guestbook', function () {
    Validator::extend('captcha', fn () => true);

    Notification::fake();

    $guestbook = standaloneGuestbook();

    $this->post(route('entries.store', $guestbook), [
        'name' => 'Test Author',
        'comment' => 'This is a test comment.',
        'website' => 'https://example.com',
        'captcha' => '12345',
        'captcha_type' => 'image',
    ])
        ->assertRedirect(route('entries.index', $guestbook))
        ->assertSessionHas('success', 'Entry created successfully');

    $this->assertDatabaseHas('guestbook_entries', [
        'guestbook_id' => $guestbook->id,
        'name' => 'Test Author',
        'comment' => 'This is a test comment.',
        'website' => 'https://example.com',
        'approved' => ! $guestbook->requires_approval,
    ]);

    Notification::assertSentTo(
        $guestbook->user,
        GuestbookEntryNotification::class
    );
});

test('guest can view guestbook entry', function () {
    $guestbook = standaloneGuestbook();
    $entry = createGuestbookEntry($guestbook, [
        'name' => 'Test User',
        'comment' => 'example comment',
        'website' => 'https://example.com',
        'approved' => ! $guestbook->requires_approval,
    ]);

    $this->get(route('entries.show', $entry))
        ->assertOk()
        ->assertSeeText('example comment')
        ->assertSeeText('Test User')
        ->assertSeeText('https://example.com');
});

test('guest can view all guestbook entries', function () {
    $guestbook = standaloneGuestbook();

    createGuestbookEntry($guestbook, [
        'name' => 'Test User',
        'comment' => 'example comment',
        'website' => 'https://example.com',
        'approved' => ! $guestbook->requires_approval,
    ]);

    createGuestbookEntry($guestbook, [
        'name' => 'Test User1',
        'comment' => 'example comment 1',
        'website' => 'https://example1.com',
        'approved' => ! $guestbook->requires_approval,
    ]);

    createGuestbookEntry($guestbook, [
        'name' => 'Test User2',
        'comment' => 'example comment 2',
        'website' => 'https://example2.com',
        'approved' => ! $guestbook->requires_approval,
    ]);

    $this->get(route('entries.index', $guestbook))
        ->assertOk()
        ->assertSeeGuestbookEntry('Test User', 'example comment', 'https://example.com')
        ->assertSeeGuestbookEntry('Test User1', 'example comment 1', 'https://example1.com')
        ->assertSeeGuestbookEntry('Test User2', 'example comment 2', 'https://example2.com');
});

test('guest can view entry creation form', function () {
    $guestbook = standaloneGuestbook();

    $storeUrl = route('entries.store', $guestbook);

    $this->get(route('entries.create', $guestbook))
        ->assertOk()
        ->assertSee('<form', escape: false)
        ->assertSee('method="POST"', escape: false)
        ->assertSee('action="'.$storeUrl.'"', escape: false);
});

test('author name gets prefilled for guestbook owner, if applicable', function () {
    $user = userWithRole('user');
    $this->actingAs($user);

    $guestbook = createGuestbook($user);
    $guestbook->author_name = 'Example Author';
    $guestbook->save();

    $this->get(route('entries.create', $guestbook))
        ->assertOk()
        ->assertSee('value="Example Author"', false);
});

test('author name is not prefilled for guests', function () {
    $user = userWithRole('user');
    $guestbook = createGuestbook($user);

    $guestbook->update([
        'author_name' => 'Example Author',
    ]);

    $this->get(route('entries.create', $guestbook))
        ->assertOk()
        ->assertDontSee('value="Example Author"', false);
});

test('audio captcha accepts correct answer', function (string $answer) {
    $token = 'test-token';

    Cache::put(
        "audio_captcha:{$token}",
        hash('sha256', $answer),
        now()->addMinutes(5)
    );

    expect(AudioCaptcha::validate($token, $answer))
        ->toBeTrue();
})->with('valid audio captcha answers');

test('audio captcha token can only be used once', function () {
    $token = 'test-token';

    Cache::put(
        "audio_captcha:{$token}",
        hash('sha256', 'ABC123'),
        now()->addMinutes(5)
    );

    expect(AudioCaptcha::validate($token, 'ABC123'))->toBeTrue();

    expect(AudioCaptcha::validate($token, 'ABC123'))->toBeFalse();
});


test('audio captcha rejects invalid tokens', function (
    ?string $storedAnswer,
    string $submittedAnswer
) {
    $token = 'test-token';

    if ($storedAnswer !== null) {
        Cache::put(
            "audio_captcha:{$token}",
            hash('sha256', $storedAnswer),
            now()->addMinutes(5)
        );
    }

    expect(AudioCaptcha::validate($token, $submittedAnswer))
        ->toBeFalse();
})->with('invalid audio captcha tokens');

test('audio captcha rejects expired token', function () {
    $token = 'test-token';

    Cache::put(
        "audio_captcha:{$token}",
        hash('sha256', 'ABC123'),
        now()->subMinute()
    );

    expect(AudioCaptcha::validate($token, 'ABC123'))->toBeFalse();
});

test('guest can submit entry with valid audio captcha', function () {
    $guestbook = standaloneGuestbook();

    $token = 'test-token';
    $answer = 'ABC123';

    Cache::put(
        "audio_captcha:{$token}",
        hash('sha256', $answer),
        now()->addMinutes(5)
    );

    $this->post(route('entries.store', $guestbook), [
        'name' => 'Test Author',
        'comment' => 'Test comment',
        'captcha' => $answer,
        'captcha_type' => 'audio',
        'captcha_key' => $token,
    ])
        ->assertRedirect(route('entries.index', $guestbook))
        ->assertSessionHas('success', 'Entry created successfully');

    $this->assertDatabaseHas('guestbook_entries', [
        'guestbook_id' => $guestbook->id,
        'name' => 'Test Author',
        'comment' => 'Test comment',
    ]);
});

test('entry with missing audio captcha key gets rejected', function () {
    $guestbook = standaloneGuestbook();

    $answer = 'ABC123';
    $this->post(route('entries.store', $guestbook), [
        'name' => 'Test Author',
        'comment' => 'Test comment',
        'captcha' => $answer,
        'captcha_type' => 'audio',
        'captcha_key' => '',
    ])
        ->assertSessionHasErrors('captcha');

    $this->assertDatabaseMissing('guestbook_entries', [
        'guestbook_id' => $guestbook->id,
        'name' => 'Test Author',
        'comment' => 'Test comment',
    ]);
});

test('entry with unknown captcha type gets rejected', function () {
    $guestbook = standaloneGuestbook();

    $this->post(route('entries.store', $guestbook), [
        'name' => 'Test Author',
        'comment' => 'Test comment',
        'captcha' => 'example',
        'captcha_type' => 'invalid',
        'captcha_key' => 'test',
    ])->assertSessionHasErrors('captcha');

    $this->assertDatabaseMissing('guestbook_entries', [
        'guestbook_id' => $guestbook->id,
        'name' => 'Test Author',
        'comment' => 'Test comment',
    ]);
});

test('banned user cannot submit entries', function () {
    $guestbook = standaloneGuestbook();

    $ip = '127.0.0.1';

    $this->withServerVariables([
        'REMOTE_ADDR' => $ip,
    ]);

    // Creating an entry automatically creates its IP record.
    $existingEntry = createGuestbookEntry($guestbook, [
        'name' => 'Previous Author',
        'comment' => 'Previous comment',
        'approved' => true,
    ]);

    $entryIp = $existingEntry->ip;

    // Ban the IP.
    IpBan::factory()->create([
        'guestbook_entry_ip_id' => $entryIp->id,
        'guestbook_id' => $guestbook->id,
        'is_global' => false,
    ]);

    // Attempt another submission.
    $this->post(route('entries.store', $guestbook), [
        'name' => 'Test Author',
        'comment' => 'Test comment',
        'captcha' => 'ABC123',
        'captcha_type' => 'audio',
        'captcha_key' => 'unused-token',
    ])->assertForbidden();

    $this->assertDatabaseMissing('guestbook_entries', [
        'guestbook_id' => $guestbook->id,
        'name' => 'Test Author',
    ]);
});

test('guestbook owner can view entries of their own guestbook in backend', function () {
    $user = userWithRole('user');
    $this->actingAs($user);
    $guestbook = createGuestbook($user);

    createGuestbookEntry($guestbook, [
        'name' => 'Test User',
        'comment' => 'example comment',
        'website' => 'https://example.com',
    ]);

    createGuestbookEntry($guestbook, [
        'name' => 'Test User1',
        'comment' => 'example comment 1',
        'website' => 'https://example1.com',
    ]);

    $foreignGuestbook = standaloneGuestbook();
    createGuestbookEntry($foreignGuestbook, [
        'name' => 'User from other GB',
        'comment' => 'You shouldnt be able to see this in the admin view',
        'website' => 'https://cantseeme.test',
    ]);

    $this->get(route('entries.editAll', $guestbook))
        ->assertOk()
        ->assertSeeGuestbookEntry('Test User', 'example comment', 'https://example.com')
        ->assertSeeGuestbookEntry('Test User1', 'example comment 1', 'https://example1.com')
        ->assertCannotSeeGuestbookEntry('User from other GB', 'You shouldnt be able to see this in the admin view', 'https://cantseeme.test');

});

test('admin can see all entries in admin view', function () {
    $admin = userWithRole('admin');
    $this->actingAs($admin);

    $adminGuestbook = createGuestbook($admin);
    $foreignGuestbook = standaloneGuestbook();

    createGuestbookEntry($adminGuestbook, [
        'name' => 'Test User',
        'comment' => 'example comment',
        'website' => 'https://example.com',
    ]);

    createGuestbookEntry($adminGuestbook, [
        'name' => 'Test User1',
        'comment' => 'example comment 1',
        'website' => 'https://example1.com',
    ]);

    createGuestbookEntry($foreignGuestbook, [
        'name' => 'User from other GB',
        'comment' => 'You should be able to see this in the admin view',
        'website' => 'https://cantseeme.test',
    ]);

    $this->get(route('entries.editAll'))
        ->assertOk()
        ->assertSeeGuestbookEntry('Test User', 'example comment', 'https://example.com')
        ->assertSeeGuestbookEntry('Test User1', 'example comment 1', 'https://example1.com')
        ->assertSeeGuestbookEntry('User from other GB', 'You should be able to see this in the admin view', 'https://cantseeme.test');
});

test('guest cannot see unapproved guestbook entries', function () {
    $guestbook = standaloneGuestbook();

    createGuestbookEntry($guestbook, [
        'name' => 'Unapproved User',
        'comment' => 'This should not be visible',
        'approved' => false,
    ]);

    $this->get(route('entries.index', $guestbook))
        ->assertOk()
        ->assertCannotSeeGuestbookEntry(
            'Unapproved User',
            'This should not be visible'
        );
});
