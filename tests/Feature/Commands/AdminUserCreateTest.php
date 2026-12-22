<?php

use App\Models\User;
use Symfony\Component\Console\Command\Command;

test('can create admin user via command', function () {
    $this->artisan('admin:user:create', [
        'name' => 'TestAdmin',
        'email' => 'admin@test.com',
    ])
        ->expectsQuestion('Password', 'TestPassword')
        ->expectsConfirmation('Create admin user?', 'yes')
        ->assertExitCode(Command::SUCCESS);

    $this->assertDatabaseHas('users', [
        'name' => 'TestAdmin',
        'email' => 'admin@test.com',
    ]);

    $user = User::where('name', 'TestAdmin')->firstOrFail();
    $this->assertTrue($user->hasRole('admin'));
});

test('admin user not created when unconfirmed', function () {
        $this->artisan('admin:user:create', [
            'name' => 'TestAdmin',
            'email' => 'admin@test.com',
        ])
        ->expectsQuestion('Password', 'TestPassword')
        ->expectsConfirmation('Create admin user?', 'no')
        ->assertExitCode(Command::FAILURE);

    $this->assertDatabaseMissing('users', [
        'name' => 'TestAdmin',
        'email' => 'admin@test.com',
    ]);
});

test('cant create two users with same email', function () {
    $this->artisan('admin:user:create', [
        'name' => 'TestAdmin',
        'email' => 'admin@test.com',
    ])
        ->expectsQuestion('Password', 'TestPassword')
        ->expectsConfirmation('Create admin user?', 'yes')
        ->assertExitCode(Command::SUCCESS);

    $this->artisan('admin:user:create', [
        'name' => 'TestAdmin',
        'email' => 'admin@test.com',
    ])
        ->expectsQuestion('Password', 'TestPassword')
        ->expectsConfirmation('Create admin user?', 'yes')
        ->assertExitCode(Command::FAILURE);
});
