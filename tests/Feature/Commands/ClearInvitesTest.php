<?php

use App\Models\Invite;
use Carbon\Carbon;

test('it deletes invites older than one month', function () {
    Carbon::setTestNow(now());

    $oldInvite = Invite::factory()->create([
        'created_at' => now()->subMonths(2),
    ]);

    $recentInvite = Invite::factory()->create([
        'created_at' => now()->subDays(10),
    ]);

    $this->artisan('admin:clear-invites')
        ->expectsOutput('Deleted 1 invites older than 1 month.')
        ->assertExitCode(0);

    $this->assertDatabaseMissing('invites', [
        'id' => $oldInvite->id,
    ]);

    $this->assertDatabaseHas('invites', [
        'id' => $recentInvite->id,
    ]);
});

test('it handles having no old invites', function () {
    Invite::factory()->create([
        'created_at' => now()->subDays(10),
    ]);

    $this->artisan('admin:clear-invites')
        ->expectsOutput('Deleted 0 invites older than 1 month.')
        ->assertExitCode(0);
});
