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

dataset('entry amounts single page', [
    1,
    5,
    10
]);

dataset('entry amounts extended', [
    1,
    5,
    10,
    15,
    25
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
        ->assertRedirectToRoute('entries.index', $guestbook)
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

test('guest can view all guestbook entries', function ($amount) {
    $guestbook = standaloneGuestbook();

    $entries = autoCreateGuestbookEntries($guestbook, $amount);

    $this->get(route('entries.index', $guestbook))
        ->assertOk()
        ->assertSeeGuestbookEntry(...$entries);
})->with("entry amounts single page");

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
        ->assertRedirectToRoute('entries.index', $guestbook)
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
    $existingEntry = autoCreateGuestbookEntry($guestbook);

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

test('guestbook owner can view entries of their own guestbook in backend', function ($amount) {
    $user = userWithRole('user');
    $this->actingAs($user);
    $guestbook = createGuestbook($user);

    $guestbookEntries = autoCreateGuestbookEntries($guestbook, $amount);

    $foreignGuestbook = standaloneGuestbook();
    $foreignEntries = autoCreateGuestbookEntries($foreignGuestbook, $amount);

    $this->get(route('entries.editAll', $guestbook))
        ->assertOk()
        ->assertSeeGuestbookEntry(...$guestbookEntries)
        ->assertCannotSeeGuestbookEntry(...$foreignEntries);

})->with("entry amounts single page");

test("guest cannot view entries in backend", function() {
    $guestbook = standaloneGuestbook();

    autoCreateGuestbookEntries($guestbook, 2);

    $this->get(route("entries.editAll", $guestbook))
        ->assertRedirectToRoute("login");
});

test('admin can see all entries in admin view', function ($amount) {
    $admin = userWithRole('admin');
    $this->actingAs($admin);
    if($amount > 1) { $amount = $amount/2; }

    $adminGuestbook = createGuestbook($admin);
    $foreignGuestbook = standaloneGuestbook();

    $adminGuestbookEntries = autoCreateGuestbookEntries($adminGuestbook, $amount);
    $foreignGuestbookEntries = autoCreateGuestbookEntries($foreignGuestbook, $amount);

    $this->get(route('entries.editAll'))
        ->assertOk()
        ->assertSeeGuestbookEntry(...$adminGuestbookEntries, ...$foreignGuestbookEntries);
})->with("entry amounts single page");

test('guest cannot see unapproved guestbook entries', function () {
    $guestbook = standaloneGuestbook();

    $entry = createGuestbookEntry($guestbook, [
        'name' => 'Unapproved User',
        'comment' => 'This should not be visible',
        'approved' => false,
    ]);

    $this->get(route('entries.index', $guestbook))
        ->assertOk()
        ->assertCannotSeeGuestbookEntry($entry);
});

test('users cannot see guestbook with banned admin', function () {
    $user = userWithRole('user');
    $admin = userWithRole('admin');
    $guestbook = createGuestbook($user);

    $entry = autoCreateGuestbookEntry($guestbook);

    $user->userBan()->create([
        'banned_by' => $admin->id,
    ]);

    $this->get(route('entries.index', $guestbook))
        ->assertOk()
        ->assertViewIs('guestbooks.adminIsBanned')
        ->assertCannotSeeGuestbookEntry($entry);
});

test('guestbook owner can delete guestbook entry', function() {
    $user = userWithRole('user');
    $guestbook = createGuestbook($user);
    $this->actingAs($user);

    $entries = autoCreateGuestbookEntries($guestbook, 3);

    $this->delete(route("entries.destroy", $entries[1]))
        ->assertRedirectBack()
        ->assertSessionHas('status', 'Entry deleted');
});

test('admin can delete guestbook entry', function() {
    $admin = userWithRole('admin');
    $this->actingAs($admin);

    $guestbook = standaloneGuestbook();

    $entries = autoCreateGuestbookEntries($guestbook, 3);

    $entry = $entries[1];
    $this->delete(route("entries.destroy", $entry))
        ->assertRedirectToRoute("home");

    $this->assertDatabaseMissing('guestbook_entries', [
        'guestbook_id' => $entry->guestbook->id,
        'name' => $entry->name,
        'comment' => $entry->comment,
        'website' => $entry->website,
        'approved' => $entry->approved,
    ]);
});

test('guest cannot delete guestbook entry', function() {
    $user = userWithRole('user');
    $guestbook = createGuestbook($user);

    $entries = autoCreateGuestbookEntries($guestbook, 3);

    $entry = $entries[1];
    $this->delete(route("entries.destroy", $entry))
        ->assertRedirectToRoute("login");

    $this->assertDatabaseHas('guestbook_entries', [
        'guestbook_id' => $entry->guestbook->id,
        'name' => $entry->name,
        'comment' => $entry->comment,
        'website' => $entry->website,
        'approved' => $entry->approved,
    ]);
});

test('user cannot delete entries in guestbooks they do not own', function() {
    $user = userWithRole('user');
    $this->actingAs($user);
    $guestbook = standaloneGuestbook();

    $entries = autoCreateGuestbookEntries($guestbook, 3);
    $entry = $entries[1];

    $this->delete(route("entries.destroy", $entry))
        ->assertForbidden();

    $this->assertDatabaseHas('guestbook_entries', [
        'guestbook_id' => $entry->guestbook->id,
        'name' => $entry->name,
        'comment' => $entry->comment,
        'website' => $entry->website,
        'approved' => $entry->approved,
    ]);
});

test('guest cannot approve entries', function() {
    $guestbook = standaloneGuestbook();

    $entries = autoCreateGuestbookEntries($guestbook, 3, ['approved' => false]);
    $entry = $entries[1];

    $this->post(route("entries.approve", $entry))
        ->assertRedirectToRoute("login");

    $this->assertDatabaseHas('guestbook_entries', [
        'guestbook_id' => $entry->guestbook->id,
        'name' => $entry->name,
        'comment' => $entry->comment,
        'website' => $entry->website,
        'approved' => false,
    ]);        
});

test('guestbook owner can approve entries', function() {
    $user = userWithRole('user');
    $this->actingAs($user);

    $guestbook = createGuestbook($user);

    $entries = autoCreateGuestbookEntries($guestbook, 3, ['approved' => false]);
    $entry = $entries[1];

    $this->post(route("entries.approve", $entry))
        ->assertRedirectBack();

    $this->assertDatabaseHas('guestbook_entries', [
        'guestbook_id' => $entry->guestbook->id,
        'name' => $entry->name,
        'comment' => $entry->comment,
        'website' => $entry->website,
        'approved' => true,
    ]);      
});

test('user cannot approve entries in guestbook they do not own', function() {
    $user = userWithRole('user');
    $this->actingAs($user);

    $guestbook = standaloneGuestbook();

    $entries = autoCreateGuestbookEntries($guestbook, 3, ['approved' => false]);
    $entry = $entries[1];

    $this->post(route("entries.approve", $entry))
        ->assertForbidden();

    $this->assertDatabaseHas('guestbook_entries', [
        'guestbook_id' => $entry->guestbook->id,
        'name' => $entry->name,
        'comment' => $entry->comment,
        'website' => $entry->website,
        'approved' => false,
    ]);  
});