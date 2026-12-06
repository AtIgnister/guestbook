<?php

use App\Actions\Fortify\CreateNewUser;
use App\Models\Invite;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\HttpException;

test('user without invite cannot register', function () {
    try {
        app(CreateNewUser::class)->create([
            'name' => 'John Doe',
            'email' => 'k@k.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $this->fail('Expected HTTP 403 exception.');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(403);
    }
});

test('registration requires a valid invitation', function () {
    Invite::factory()->create([
        'email' => 'invited@example.com',
    ]);

    expect(fn () => app(CreateNewUser::class)->create([
        'name' => 'John Doe',
        'email' => 'k@k.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]))->toThrow(
        fn (HttpException $exception) => $exception->getStatusCode() === 403
    );
});

test('users with a valid invitation can register', function () {
    $invite = Invite::factory()->create([
        'email' => 'john@example.com',
    ]);

    session(['token_invitation' => $invite->id]);

    $user = app(CreateNewUser::class)->create([
        'name' => 'John Doe',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    expect($user)
        ->toBeInstanceOf(User::class)
        ->name->toBe('John Doe')
        ->email->toBe('john@example.com');

    $this->assertDatabaseHas('users', [
        'email' => 'john@example.com',
    ]);

    $this->assertDatabaseMissing('invites', [
        'id' => $invite->id,
    ]);
});

test('an invitation cannot be used twice', function () {
    $invite = Invite::factory()->create();

    session(['token_invitation' => $invite->id]);

    app(CreateNewUser::class)->create([
        'name' => 'John Doe',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    expect(fn () => app(CreateNewUser::class)->create([
        'name' => 'Jane Doe',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]))->toThrow(HttpException::class);
});
