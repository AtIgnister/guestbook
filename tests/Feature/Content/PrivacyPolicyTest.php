<?php

use App\Models\PrivacyPolicy;

function createPrivacyPolicy(array $attributes = []): PrivacyPolicy
{
    return PrivacyPolicy::factory()->create($attributes);
}

function createPrivacyPolicies(int $amount)
{
    return collect()
        ->times($amount, fn () => createPrivacyPolicy());
}

function PrivacyPolicy(): Database\Factories\PrivacyPolicyFactory
{
    return PrivacyPolicy::factory();
}

dataset('entry amounts single page', [
    1,
    5,
    10
]);

dataset('testDraftViews', [
    ['enableDraftView' => false],
    ['enableDraftView' => true],
]);

test('privacy policy page is displayed', function () {
    createPrivacyPolicy()->publish();
    $this->get(route('privacy-policy.index'))->assertOk();
});

test('privacy policy creation page renders for admin', function () {
    $user = userWithRole('admin');
    $this->actingAs($user)->get(route('privacy-policy.create'))->assertOk();
});

test('privacy policy edit page renders for admin', function () {
    $user = userWithRole('admin');
    $policy = createPrivacyPolicy();
    $this->actingAs($user)->get(route('privacy-policy.edit', $policy))->assertOk();
});

test('admin can view editAll page for draft privacy policies', function ($amount) {
    $admin = userWithRole('admin');
    $this->actingAs($admin);

    createPrivacyPolicies($amount);

    $this->get(route('privacy-policy.editAllDrafts'))
        ->assertOk();
})->with('entry amounts single page');

test('admin can view editAll page for published privacy policies', function ($amount) {
    $admin = userWithRole('admin');
    $this->actingAs($admin);

    createPrivacyPolicies($amount)
        ->each(fn ($policy) => $policy->publish()->save());

    $this->get(route('privacy-policy.editAllPublished'))
        ->assertOk();
})->with('entry amounts single page');

test('regular user cannot view editAll page for draft privacy policies', function ($amount) {
    $user = userWithRole('user');
    $this->actingAs($user);

    createPrivacyPolicies($amount);

    $this->get(route('privacy-policy.editAllDrafts'))
        ->assertRedirectToRoute('home');
})->with('entry amounts single page');

test('regular user cannot view editAll page for published privacy policies', function ($amount) {
    $user = userWithRole('user');
    $this->actingAs($user);

    createPrivacyPolicies($amount)
        ->each(fn ($policy) => $policy->publish()->save());

    $this->get(route('privacy-policy.editAllPublished'))
        ->assertRedirectToRoute('home');
})->with('entry amounts single page');


test('previous privacy policy page is displayed', function () {
    createPrivacyPolicy()->publish();
    $this->get(route('privacy-policy.show', PrivacyPolicy::first()))->assertOk();
});

test('hidden privacy policy page shows explainer', function () {
    $policy = createPrivacyPolicy()->publish();

    $policy->visible = false;
    $policy->save();

    $this->get(route('privacy-policy.show', $policy))
        ->assertOk()
        ->assertViewIs('legal.policyHidden');
});

test('privacy policy list page is displayed with one entry', function () {
    createPrivacyPolicy()->publish();
    $this->get(route('privacy-policy.list'))->assertOk();
});

test('privacy policy list page is displayed with multiple entries', function ($amount) {
    $policies = [];    
    for ($i=0; $i < $amount; $i++) { 
        $policies[] = createPrivacyPolicy()->publish();
    }

    $response = $this->get(route('privacy-policy.list'))->assertOk();

    foreach ($policies as $policy) {
        $response->assertSee(
            route('privacy-policy.show', $policy),
            false
    );
    }
})->with("entry amounts single page");

test('privacy policy returns 404 if no current policy exists', function () {
    $this->get(route('privacy-policy.index'))->assertNotFound();
});

test('privacy policy list returns 404 if no current policy exists', function () {
    $this->get(route('privacy-policy.list'))->assertNotFound();
});

test('admin can update a draft privacy policy', function () {
    $admin = userWithRole('admin');
    $policy = createPrivacyPolicy();

    $this->actingAs($admin)
        ->put(route('privacy-policy.update', $policy), [
            'content' => 'Updated privacy policy content',
            'change_summary' => 'Updated the policy to clarify data processing.',
        ])
        ->assertRedirectToRoute('privacy-policy.editAllDrafts')
        ->assertSessionHas('success', 'Policy draft updated successfully.');

    expect($policy->fresh())
        ->content->toBe('Updated privacy policy content')
        ->change_summary->toBe('Updated the policy to clarify data processing.');
});

test('admin cannot update an already published privacy policy', function () {
    $admin = userWithRole('admin');
    $policy = createPrivacyPolicy();

    $policy->publish()->save();

    $originalContent = $policy->content;
    $originalSummary = $policy->change_summary;

    $this->actingAs($admin)
        ->put(route('privacy-policy.update', $policy), [
            'content' => 'Attempted content modification',
            'change_summary' => 'Attempted summary modification',
        ])
        ->assertRedirectToRoute('privacy-policy.editAllDrafts')
        ->assertSessionHas('failure');

    expect($policy->fresh())
        ->content->toBe($originalContent)
        ->change_summary->toBe($originalSummary);
});

test('regular user cannot update a draft privacy policy', function () {
    $user = userWithRole('user');
    $policy = createPrivacyPolicy();

    $originalContent = $policy->content;

    $this->actingAs($user)
        ->put(route('privacy-policy.update', $policy), [
            'content' => 'Attempted content modification',
            'change_summary' => 'Attempted summary modification',
        ])
        ->assertRedirectToRoute('home');

    expect($policy->fresh()->content)->toBe($originalContent);
});

test('privacy policy update requires valid input', function ($data, $field) {
    $admin = userWithRole('admin');
    $policy = createPrivacyPolicy();

    $this->actingAs($admin)
        ->put(route('privacy-policy.update', $policy), $data)
        ->assertSessionHasErrors($field);
})->with([
    'missing content' => [
        [
            'content' => '',
            'change_summary' => 'Valid summary',
        ],
        'content',
    ],
    'missing change summary' => [
        [
            'content' => 'Valid content',
            'change_summary' => '',
        ],
        'change_summary',
    ],
    'content exceeds maximum length' => [
        [
            'content' => str_repeat('a', 20001),
            'change_summary' => 'Valid summary',
        ],
        'content',
    ],
    'change summary exceeds maximum length' => [
        [
            'content' => 'Valid content',
            'change_summary' => str_repeat('a', 2001),
        ],
        'change_summary',
    ],
]);

test('admin can publish privacy policy', function() {
    $user = userWithRole('admin');
    $this->actingAs($user);
    $policy = createPrivacyPolicy();

    $this->patch(route('privacy-policy.publish', $policy))->assertRedirectToRoute('privacy-policy.editAllDrafts');
});

test('guest cannot publish privacy policy', function() {
    $policy = createPrivacyPolicy();
    $this->patch(route('privacy-policy.publish', $policy))->assertRedirectToRoute('login');
    $this->assertDatabaseHas($policy, ["is_draft" => true]);
    $this->assertDatabaseMissing($policy, ["is_draft" => false]);
});

test('logged in user cannot publish privacy policy', function() {
    $user = userWithRole('user');
    $this->actingAs($user);
    $policy = createPrivacyPolicy();
    $this->patch(route('privacy-policy.publish', $policy))->assertRedirectToRoute('home');
    $this->assertDatabaseHas($policy, ["is_draft" => true]);
    $this->assertDatabaseMissing($policy, ["is_draft" => false]);
});

test('admin can toggle visibility', function() {
    $user = userWithRole('admin');
    $this->actingAs($user);
    $policy = PrivacyPolicy()->hidden()->create();

    $this->assertDatabaseHas($policy, ["visible" => 0]);

    $this->patch(route('privacy-policy.toggleVisibility', $policy))->assertRedirectToRoute('privacy-policy.editAllPublished');

    $this->assertDatabaseHas($policy, ["visible" => 1]);
    $this->assertDatabaseMissing($policy, ["visible" => 0]);
});

test('regular user cannot toggle visibility', function() {
    $user = userWithRole('user');
    $this->actingAs($user);
    $policy = PrivacyPolicy()->hidden()->create();

    $this->assertDatabaseHas($policy, ["visible" => 0]);

    $this->patch(route('privacy-policy.toggleVisibility', $policy))->assertRedirectToRoute('home');

    $this->assertDatabaseHas($policy, ["visible" => 0]);
    $this->assertDatabaseMissing($policy, ["visible" => 1]);
});

test('guest cannot toggle visibility', function() {
    $policy = PrivacyPolicy()->hidden()->create();

    $this->assertDatabaseHas($policy, ["visible" => 0]);

    $this->patch(route('privacy-policy.toggleVisibility', $policy))->assertRedirectToRoute('login');

    $this->assertDatabaseHas($policy, ["visible" => 0]);
    $this->assertDatabaseMissing($policy, ["visible" => 1]);
});

test('admin can create new policy draft', function() {
    $admin = userWithRole('admin');
    $this->actingAs($admin);

    $response = $this->post(route('privacy-policy.store', [
        'content' => 'example content',
        'change_summary' => 'example summary'
    ]))->assertRedirectToRoute('privacy-policy.editAllDrafts');

    $response->assertSessionHas(
        'success',
        'Policy draft created successfully.'
    );

    $this->assertDatabaseHas('privacy_policies', [
        'content' => 'example content',
        'change_summary' => 'example summary'
    ]);
});

test('logged in user cannot create new policy draft', function() {
    $user = userWithRole('user');
    $this->actingAs($user);

    $this->post(route('privacy-policy.store', [
        'content' => 'example content',
        'change_summary' => 'example summary'
    ]))->assertRedirectToRoute('home');

    $this->assertDatabaseMissing('privacy_policies', [
        'content' => 'example content',
        'change_summary' => 'example summary'
    ]);
});

test('guest cannot create new policy draft', function() {
    $this->post(route('privacy-policy.store', [
        'content' => 'example content',
        'change_summary' => 'example summary'
    ]))->assertRedirectToRoute('login');

    $this->assertDatabaseMissing('privacy_policies', [
        'content' => 'example content',
        'change_summary' => 'example summary'
    ]);
});

test('admin can delete policy draft', function() {
    $admin = userWithRole('admin');
    $this->actingAs($admin);

    $policy = createPrivacyPolicy();
    $policyContent = $policy->content;
    $policySummary = $policy->change_summary;

    $this->assertDatabaseHas('privacy_policies', [
        'content' => $policyContent,
        'change_summary' => $policySummary,
    ]);

    $this->delete(route('privacy-policy.destroy', ['privacyPolicy' => $policy]))->assertRedirectToRoute('privacy-policy.editAllDrafts');

    $this->assertDatabaseMissing('privacy_policies', [
        'content' => $policyContent,
        'change_summary' => $policySummary,
    ]);
});

test('admin cannot delete published policy', function() {
    $admin = userWithRole('admin');
    $this->actingAs($admin);

    $policy = createPrivacyPolicy()->publish();
    $policyContent = $policy->content;
    $policySummary = $policy->change_summary;

    $this->assertDatabaseHas('privacy_policies', [
        'content' => $policyContent,
        'change_summary' => $policySummary,
    ]);

    $response = $this->delete(route('privacy-policy.destroy', ['privacyPolicy' => $policy]))->assertRedirectToRoute('privacy-policy.editAllDrafts');
    $response->assertSessionHas('failure', "Don't try to delete already published policies. I'm not even sure how you managed to get here.");

    $this->assertDatabaseHas('privacy_policies', [
        'content' => $policyContent,
        'change_summary' => $policySummary,
    ]);
});

test('logged in user cannot delete policy draft', function() {
    $user = userWithRole('user');
    $this->actingAs($user);

    $policy = createPrivacyPolicy();
    $policyContent = $policy->content;
    $policySummary = $policy->change_summary;

    $this->assertDatabaseHas('privacy_policies', [
        'content' => $policyContent,
        'change_summary' => $policySummary,
    ]);

    $this->delete(route('privacy-policy.destroy', ['privacyPolicy' => $policy]))->assertRedirectToRoute('home');

    $this->assertDatabaseHas('privacy_policies', [
        'content' => $policyContent,
        'change_summary' => $policySummary,
    ]);
});

test('guest cannot delete policy draft', function() {
    $policy = createPrivacyPolicy();
    $policyContent = $policy->content;
    $policySummary = $policy->change_summary;

    $this->assertDatabaseHas('privacy_policies', [
        'content' => $policyContent,
        'change_summary' => $policySummary,
    ]);

    $this->delete(route('privacy-policy.destroy', ['privacyPolicy' => $policy]))->assertRedirectToRoute('login');

    $this->assertDatabaseHas('privacy_policies', [
        'content' => $policyContent,
        'change_summary' => $policySummary,
    ]);

});