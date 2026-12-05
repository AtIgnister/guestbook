<?php

use App\Models\IpBan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Notification;
use App\Notifications\GuestbookEntryNotification;
use App\Services\AudioCaptcha;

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
        'approved' => ! $guestbook->requires_approval,
    ]);

    Notification::assertSentTo(
        $guestbook->user,
        GuestbookEntryNotification::class
    );
});

test('guest can view guestbook entry', function() {
    $guestbook = standaloneGuestbook();
    $entry = $guestbook->entries()->create([
        'name' => 'Test User',
        'comment' => 'example comment',
        'website' => 'https://example.com',
        'approved' => !$guestbook->requires_approval,
    ]);

    $this->get(route("entries.show", $entry))
        ->assertOk()
        ->assertSeeText("example comment")
        ->assertSeeText("Test User")
        ->assertSeeText("https://example.com");
});

test('guest can view all guestbook entries', function() {
    $guestbook = standaloneGuestbook();
    $guestbook->entries()->create([
        'name' => 'Test User',
        'comment' => 'example comment',
        'website' => 'https://example.com',
        'approved' => !$guestbook->requires_approval,
    ]);
    $guestbook->entries()->create([
        'name' => 'Test User1',
        'comment' => 'example comment 1',
        'website' => 'https://example1.com',
        'approved' => !$guestbook->requires_approval,
    ]);
    $guestbook->entries()->create([
        'name' => 'Test User2',
        'comment' => 'example comment 2',
        'website' => 'https://example2.com',
        'approved' => !$guestbook->requires_approval,
    ]);

    $this->get(route("entries.index", $guestbook))
    ->assertOk()

    ->assertSeeText("Test User")
    ->assertSeeText("example comment")
    ->assertSeeText("https://example.com")
    
    ->assertSeeText("Test User1")
    ->assertSeeText("example comment 1")
    ->assertSeeText("https://example1.com")
    
    ->assertSeeText("Test User2")
    ->assertSeeText("example comment 2")
    ->assertSeeText("https://example2.com");
});

test("guest can view entry creation form", function() {
    $guestbook = standaloneGuestbook();

    $storeUrl = route("entries.store", $guestbook);

    $this->get(route("entries.create", $guestbook))
        ->assertOk()
        ->assertSee('<form', escape: false)
        ->assertSee('method="POST"', escape: false)
        ->assertSee('action="'.$storeUrl.'"', escape: false);
});

test('audio captcha accepts correct answer', function () {
    $token = 'test-token';
    $answer = 'ABC123';

    Cache::put(
        "audio_captcha:{$token}",
        hash('sha256', $answer),
        now()->addMinutes(5)
    );

    expect(AudioCaptcha::validate($token, $answer))->toBeTrue();
});

test('audio captcha rejects incorrect answer', function () {
    $token = 'test-token';

    Cache::put(
        "audio_captcha:{$token}",
        hash('sha256', 'ABC123'),
        now()->addMinutes(5)
    );

    expect(AudioCaptcha::validate($token, 'WRONG1'))->toBeFalse();
});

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

test('audio captcha rejects nonexistent token', function () {
    expect(AudioCaptcha::validate('nonexistent-token', 'ABC123'))
        ->toBeFalse();
});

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

test('entry with missing audio captcha key gets rejected', function() {
    $guestbook = standaloneGuestbook();

    $answer = 'ABC123';
    $this->post(route('entries.store', $guestbook), [
        'name' => 'Test Author',
        'comment' => 'Test comment',
        'captcha' => $answer,
        'captcha_type' => 'audio',
        'captcha_key' => "",
    ])
    ->assertRedirect("/");

    $this->assertDatabaseMissing('guestbook_entries', [
        'guestbook_id' => $guestbook->id,
        'name' => 'Test Author',
        'comment' => 'Test comment',
    ]);
});

test('entry with unknown captcha type gets rejected', function() {
    $guestbook = standaloneGuestbook();

    $this->post(route('entries.store', $guestbook), [
        'name' => 'Test Author',
        'comment' => 'Test comment',
        'captcha' => 'example',
        'captcha_type' => 'invalid',
        'captcha_key' => "test",
    ])->assertRedirect("/");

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
    $existingEntry = $guestbook->entries()->create([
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