<?php

test('index redirects to login for unauthenticated user', function () {
    $this->get(route('guestbooks.index'))->assertRedirect(route('login'));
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

test('guestbook index only renders guestbooks belonging to user', function () {
    $user = userWithRole('user');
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
    $this->get(route('guestbooks.create'))->assertRedirectToRoute('login');
});

test('unauthenticated user cannot delete guestbooks', function () {
    $guestbook = standaloneGuestbook();

    $this->delete(route('guestbooks.destroy', $guestbook))
        ->assertRedirect(route('login'));

    $this->assertDatabaseHas('guestbooks', [
        'id' => $guestbook->id,
    ]);
});

test('edit form redirects to login for unauthenticated user', function () {
    $guestbook = standaloneGuestbook();
    $this->get(route('guestbooks.update', $guestbook))->assertRedirectToRoute('login');
});

test('delete form redirects to login for unauthenticated user', function () {
    $guestbook = standaloneGuestbook();
    $this->get(route('guestbooks.delete', $guestbook))->assertRedirectToRoute('login');
});

test('unauthenticated user cannot edit guestbooks', function () {
    $guestbook = standaloneGuestbook();
    $originalName = $guestbook->name;

    $this->patch(route('guestbooks.update', $guestbook), ['name' => 'Malicious Update'])->assertRedirect();

    $this->assertDatabaseHas('guestbooks', [
        'id' => $guestbook->id,
        'name' => $originalName,
    ]);

    $this->assertDatabaseMissing('guestbooks', [
        'id' => $guestbook->id,
        'name' => 'Malicious Update',
    ]);
});

test('user cannot view edit form for guestbook that does not belong to them', function () {
    $user = userWithRole('user');
    $this->actingAs($user);

    $guestbook = standaloneGuestbook();
    $this->get(route('guestbooks.edit', $guestbook))->assertForbidden();
});

test('guestbook edit form renders for authenticated user', function () {
    $user = userWithRole('user');
    $this->actingAs($user);
    $guestbook = createGuestbook($user);

    $this->get(route('guestbooks.edit', $guestbook))->assertOk();
});

test('user cannot edit guestbook that does not belong to them', function () {
    $user = userWithRole('user');
    $this->actingAs($user);

    $guestbook = standaloneGuestbook();
    $originalName = $guestbook->name;

    $this->patch(route('guestbooks.update', $guestbook), ['name' => 'Malicious Update'])->assertForbidden();

    $this->assertDatabaseHas('guestbooks', [
        'id' => $guestbook->id,
        'name' => $originalName,
    ]);

    $this->assertDatabaseMissing('guestbooks', [
        'id' => $guestbook->id,
        'name' => 'Malicious Update',
    ]);
});

test('authenticated user can update guestbook', function () {
    $user = userWithRole('user');
    $this->actingAs($user);

    $guestbook = createGuestbook($user);
    $original_attributes = [
        'name' => $guestbook->name,
        'style' => $guestbook->style,
        'description' => $guestbook->description,
        'requires_approval' => $guestbook->requires_approval,
        'author_name' => $guestbook->author_name,
    ];

    $new_attributes = [
        'name' => 'updated name',
        'style' => '.test {color: black;}',
        'description' => 'An updated description',
        'requires_approval' => true,
        'author_name' => 'updated author',
    ];

    $this->patch(route('guestbooks.update', $guestbook), $new_attributes)->assertRedirectToRoute('guestbooks.edit', $guestbook);

    $this->assertDatabaseHas('guestbooks', [
        'id' => $guestbook->id,
        ...$new_attributes,
    ]);

    $this->assertDatabaseMissing('guestbooks', [
        'id' => $guestbook->id,
        ...$original_attributes,
    ]);
});

test('create form renders for authenticated user', function () {
    $user = userWithRole('user');
    $this->actingAs($user);
    $this->get(route('guestbooks.create'))->assertOk();
});

test('delete form renders for authenticated user', function () {
    $user = userWithRole('user');
    $guestbook = createGuestbook($user);
    $this->actingAs($user);

    $this->get(route('guestbooks.delete', $guestbook))->assertOk();
});

test('user cannot view delete form of guestbooks they do not own', function () {
    $user = userWithRole('user');
    $guestbook = standaloneGuestbook();
    $this->actingAs($user);

    $this->get(route('guestbooks.delete', $guestbook))->assertForbidden();
});

test('user cannot delete guestbook they do not own', function () {
    $user = userWithRole('user');
    $guestbook = standaloneGuestbook();
    $this->actingAs($user);

    $this->delete(route('guestbooks.destroy', $guestbook))->assertForbidden();
});

test('authenticated user can delete guestbook', function () {
    $user = userWithRole('user');
    $guestbook = createGuestbook($user);
    $this->actingAs($user);

    $this->delete(route('guestbooks.destroy', $guestbook))
        ->assertRedirect(route('guestbooks.index'))
        ->assertSessionHas('success', 'Guestbook deleted successfully');
});

test('authenticated user can create new guestbook', function () {
    $user = userWithRole('user');
    $this->actingAs($user);

    $this->post(route('guestbooks.store'), [
        'name' => 'Testbook',
        'style' => '* {}',
        'description' => 'Example Description',
        'requires_approval' => false,
        'author_name' => 'Test Author',
    ])
        ->assertRedirect(route('guestbooks.index'))
        ->assertSessionHas('success', 'Guestbook created successfully');
});

test('user cant create guestbook if it would exceed their guestbook limit', function () {
    // check if it fails if the limit is 0
    $user = userWithRole('user');
    $user->max_guestbooks = 1;
    $this->actingAs($user);

    $this->post(route('guestbooks.store'), [
        'name' => 'Testbook',
        'style' => '* {}',
        'description' => 'Example Description',
        'requires_approval' => false,
        'author_name' => 'Test Author',
    ])
        ->assertRedirect(route('guestbooks.index'))
        ->assertSessionHas('success', 'Guestbook created successfully');

    $this->post(route('guestbooks.store'), [
        'name' => 'Testbook',
        'style' => '* {}',
        'description' => 'Example Description',
        'requires_approval' => false,
        'author_name' => 'Test Author',
    ])->assertForbidden();
});

test('show form is stubbed', function () {
    $user = userWithRole('user');
    $guestbook = createGuestbook($user);
    $this->actingAs($user);

    $this->get(route('guestbooks.show', $guestbook))->assertStatus(404);
});
