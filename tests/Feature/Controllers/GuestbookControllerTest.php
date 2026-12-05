<?php

test("index redirects to login for unauthenticated user", function() {
    $this->get(route("guestbooks.index"))->assertRedirect(route("login"));
});

test('index renders with one guestbook', function () {
    $user = userWithRole('user');
    createGuestbook($user);
    $this->actingAs($user);
    
    $this->get(route('guestbooks.index'))->assertOk();
});

test('index renders with multiple guestbooks', function () {
    $user = userWithRole('user');

    createGuestbook($user);
    createGuestbook($user);
    createGuestbook($user);
    createGuestbook($user);
    createGuestbook($user);

    $this->actingAs($user);
    
    $this->get(route('guestbooks.index'))->assertOk();
});

test("guestbook index only renders guestbooks belonging to user", function () {
    $user = userWithRole("user");
    $guestbook = createGuestbook($user);
    $standaloneGuestbook = standaloneGuestbook();
    $this->actingAs($user);

    $response = $this->get(route('guestbooks.index'))->assertOk();
    
    $response->assertViewHas('guestbooks', function ($guestbooks) use ($guestbook, $standaloneGuestbook) {
        return $guestbooks->contains('id', $guestbook->id)
            && ! $guestbooks->contains('id', $standaloneGuestbook->id);
    });
});

test('create form redirects to login for unauthenticated user', function () {
    $this->get(route("guestbooks.create"))->assertRedirect(route("login"));
});

test('unauthenticated user cannot delete guestbooks', function () {
    $guestbook = standaloneGuestbook();

    $this->delete(route('guestbooks.destroy', $guestbook))
        ->assertRedirect(route('login'));

    $this->assertDatabaseHas('guestbooks', [
        'id' => $guestbook->id,
    ]);
});

test('unauthenticated user cannot edit guestbooks', function() {
    $guestbook = standaloneGuestbook();
    $originalName = $guestbook->name;

    $this->patch(route("guestbooks.update", $guestbook), ["name" => "Malicious Update"])->assertRedirect();
    
    $this->assertDatabaseHas('guestbooks', [
        'id' => $guestbook->id,
        'name' => $originalName,
    ]);

    $this->assertDatabaseMissing('guestbooks', [
        'id' => $guestbook->id,
        'name' => 'Malicious Update',
    ]);
});

test("user cannot edit guestbook that does not belong to them", function() {
    $user = userWithRole("user");
    $this->actingAs($user);

    $guestbook = standaloneGuestbook();
    $originalName = $guestbook->name;

    $this->patch(route("guestbooks.update", $guestbook), ["name" => "Malicious Update"])->assertForbidden();
    
    $this->assertDatabaseHas('guestbooks', [
        'id' => $guestbook->id,
        'name' => $originalName,
    ]);

    $this->assertDatabaseMissing('guestbooks', [
        'id' => $guestbook->id,
        'name' => 'Malicious Update',
    ]);
});

test('create form renders for authenticated user', function() {
    $user = userWithRole("user");
    $this->actingAs($user);
    $this->get(route("guestbooks.create"))->assertOk();
});

test('authenticated user can create new guestbook', function() {
    $user = userWithRole("user");
    $this->actingAs($user);

    $this->post(route('guestbooks.store'), [
        "name" => "Testbook",
        "style" => "* {}",
        "description" => "Example Description",
        "requires_approval" => false,
        "author_name" => "Test Author"
    ])
    ->assertRedirect(route('guestbooks.index'))
    ->assertSessionHas('success', 'Guestbook created successfully');
});

test('user cant create guestbook if it would exceed their guestbook limit', function() {
    // check if it fails if the limit is 0
    $user = userWithRole("user");
    $user->max_guestbooks = 1;
    $this->actingAs($user);

    $this->post(route('guestbooks.store'), [
        "name" => "Testbook",
        "style" => "* {}",
        "description" => "Example Description",
        "requires_approval" => false,
        "author_name" => "Test Author"
    ])
    ->assertRedirect(route('guestbooks.index'))
    ->assertSessionHas('success', 'Guestbook created successfully');

    $this->post(route('guestbooks.store'), [
        "name" => "Testbook",
        "style" => "* {}",
        "description" => "Example Description",
        "requires_approval" => false,
        "author_name" => "Test Author"
    ])->assertForbidden();
});

test('show form is stubbed', function() {
    $user = userWithRole("user");
    $guestbook = createGuestbook($user);
    $this->actingAs($user);

    $this->get(route("guestbooks.show", $guestbook))->assertStatus(404);
});