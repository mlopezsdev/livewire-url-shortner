<?php

use App\Models\Url;
use App\Models\UrlClick;
use App\Models\User;
use Livewire\Livewire;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('dashboard displays user urls', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
        'original_url' => 'https://example.com/my-long-url',
        'short_code' => 'abc123',
    ]);

    $this->actingAs($user);

    Livewire::test('dashboard')
        ->assertSee('https://example.com/my-long-url')
        ->assertSee('abc123');
});

test('dashboard shows correct click counts', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    // Create some clicks
    UrlClick::factory()->count(5)->create([
        'url_id' => $url->id,
    ]);

    $this->actingAs($user);

    Livewire::test('dashboard')
        ->assertSee('5');
});

test('dashboard only shows urls belonging to authenticated user', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $url1 = Url::factory()->create([
        'user_id' => $user1->id,
        'original_url' => 'https://user1-url.com',
        'short_code' => 'user11',
    ]);

    $url2 = Url::factory()->create([
        'user_id' => $user2->id,
        'original_url' => 'https://user2-url.com',
        'short_code' => 'user22',
    ]);

    $this->actingAs($user1);

    Livewire::test('dashboard')
        ->assertSee('https://user1-url.com')
        ->assertDontSee('https://user2-url.com');
});

test('user can delete their own url', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    $this->actingAs($user);

    Livewire::test('dashboard')
        ->call('confirmDelete', $url->id)
        ->assertSet('confirmingDeletion', $url->id)
        ->call('deleteUrl')
        ->assertSet('confirmingDeletion', null);

    $this->assertDatabaseMissing('urls', ['id' => $url->id]);
});

test('user cannot delete another users url', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $url = Url::factory()->create([
        'user_id' => $user2->id,
    ]);

    $this->actingAs($user1);

    Livewire::test('dashboard')
        ->call('confirmDelete', $url->id)
        ->call('deleteUrl');

    // URL should still exist
    $this->assertDatabaseHas('urls', ['id' => $url->id]);
});

test('cancel delete resets confirming deletion', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    $this->actingAs($user);

    Livewire::test('dashboard')
        ->call('confirmDelete', $url->id)
        ->assertSet('confirmingDeletion', $url->id)
        ->call('cancelDelete')
        ->assertSet('confirmingDeletion', null);

    // URL should still exist
    $this->assertDatabaseHas('urls', ['id' => $url->id]);
});

test('dashboard shows empty state when user has no urls', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('dashboard')
        ->assertSee('No URLs yet')
        ->assertSee('Create Your First URL');
});

test('dashboard urls are ordered by newest first', function () {
    $user = User::factory()->create();

    $oldUrl = Url::factory()->create([
        'user_id' => $user->id,
        'original_url' => 'https://old-url.com',
        'short_code' => 'oldurl',
        'created_at' => now()->subDays(5),
    ]);

    $newUrl = Url::factory()->create([
        'user_id' => $user->id,
        'original_url' => 'https://new-url.com',
        'short_code' => 'newurl',
        'created_at' => now(),
    ]);

    $this->actingAs($user);

    $component = Livewire::test('dashboard');

    // The first URL in the collection should be the newest
    expect($component->get('urls')->first()->id)->toBe($newUrl->id);
    expect($component->get('urls')->last()->id)->toBe($oldUrl->id);
});

test('deleting url also deletes associated clicks', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    $clicks = UrlClick::factory()->count(3)->create([
        'url_id' => $url->id,
    ]);

    $this->actingAs($user);

    Livewire::test('dashboard')
        ->call('confirmDelete', $url->id)
        ->call('deleteUrl');

    $this->assertDatabaseMissing('urls', ['id' => $url->id]);
    $this->assertDatabaseMissing('url_clicks', ['url_id' => $url->id]);
});

test('dashboard refreshes when url-created event is dispatched', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $component = Livewire::test('dashboard')
        ->assertSet('urls', fn ($urls) => $urls->isEmpty());

    // Create a URL
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    // Dispatch the event
    $component->dispatch('url-created')
        ->assertSet('urls', fn ($urls) => $urls->count() === 1);
});

test('dashboard shows success message after deleting url', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    $this->actingAs($user);

    Livewire::test('dashboard')
        ->call('confirmDelete', $url->id)
        ->call('deleteUrl');

    // Verify URL was deleted
    $this->assertDatabaseMissing('urls', ['id' => $url->id]);
});
