<?php

use App\Models\PrivacyPolicy;

function createPrivacyPolicy(array $attributes = []): PrivacyPolicy
{
    return PrivacyPolicy::factory()->create($attributes);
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

test('privacy policy edit all drafts page renders for admin', function () {
    $user = userWithRole('admin');
    $this->actingAs($user)->get(route('privacy-policy.editAllDrafts'))->assertOk();
});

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