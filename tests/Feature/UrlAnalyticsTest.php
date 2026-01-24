<?php

use App\Models\Url;
use App\Models\UrlClick;
use App\Models\User;
use Livewire\Livewire;

test('guests are redirected to login when accessing analytics', function () {
    $url = Url::factory()->create();

    $response = $this->get(route('url.analytics', $url->id));

    $response->assertRedirect(route('login'));
});

test('authenticated users can view their own url analytics', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    $this->actingAs($user);

    $response = $this->get(route('url.analytics', $url->id));

    $response->assertOk();
});

test('users cannot view analytics for urls they do not own', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $url = Url::factory()->create([
        'user_id' => $user2->id,
    ]);

    $this->actingAs($user1);

    $response = $this->get(route('url.analytics', $url->id));

    $response->assertForbidden();
});

test('analytics displays correct total click count', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    UrlClick::factory()->count(10)->create([
        'url_id' => $url->id,
        'is_qr_scan' => false,
    ]);

    $this->actingAs($user);

    Livewire::test('url-analytics', ['urlId' => $url->id])
        ->assertSet('totalClicks', 10)
        ->assertSee('10');
});

test('analytics displays correct regular clicks and qr scans counts', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    UrlClick::factory()->count(7)->create([
        'url_id' => $url->id,
        'is_qr_scan' => false,
    ]);

    UrlClick::factory()->count(3)->qrScan()->create([
        'url_id' => $url->id,
    ]);

    $this->actingAs($user);

    Livewire::test('url-analytics', ['urlId' => $url->id])
        ->assertSet('totalClicks', 10)
        ->assertSet('regularClicks', 7)
        ->assertSet('qrScans', 3);
});

test('analytics displays correct percentages', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    UrlClick::factory()->count(8)->create([
        'url_id' => $url->id,
        'is_qr_scan' => false,
    ]);

    UrlClick::factory()->count(2)->qrScan()->create([
        'url_id' => $url->id,
    ]);

    $this->actingAs($user);

    $component = Livewire::test('url-analytics', ['urlId' => $url->id]);

    $percentages = $component->call('getPercentages');

    expect($component->get('url')->getClicksPercentage())->toBe([
        'regular' => 80.0,
        'qr' => 20.0,
    ]);
});

test('analytics displays recent clicks ordered by most recent', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    $oldClick = UrlClick::factory()->create([
        'url_id' => $url->id,
        'clicked_at' => now()->subDays(5),
    ]);

    $newClick = UrlClick::factory()->create([
        'url_id' => $url->id,
        'clicked_at' => now(),
    ]);

    $this->actingAs($user);

    $component = Livewire::test('url-analytics', ['urlId' => $url->id]);

    $recentClicks = $component->get('recentClicks');

    expect($recentClicks->first()->id)->toBe($newClick->id);
    expect($recentClicks->last()->id)->toBe($oldClick->id);
});

test('analytics shows empty state when url has no clicks', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    $this->actingAs($user);

    Livewire::test('url-analytics', ['urlId' => $url->id])
        ->assertSet('totalClicks', 0)
        ->assertSet('regularClicks', 0)
        ->assertSet('qrScans', 0)
        ->assertSee('No clicks yet')
        ->assertSee('Share your short URL to start tracking clicks!');
});

test('analytics displays short url and original url', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
        'original_url' => 'https://example.com/very-long-url-path',
        'short_code' => 'abc123',
    ]);

    $this->actingAs($user);

    Livewire::test('url-analytics', ['urlId' => $url->id])
        ->assertSee('abc123')
        ->assertSee('https://example.com/very-long-url-path');
});

test('user can delete url from analytics page', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    $this->actingAs($user);

    Livewire::test('url-analytics', ['urlId' => $url->id])
        ->call('confirmDelete')
        ->assertSet('confirmingDeletion', true)
        ->call('deleteUrl')
        ->assertRedirect(route('dashboard'));

    $this->assertDatabaseMissing('urls', ['id' => $url->id]);
});

test('cancel delete resets confirming deletion state', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    $this->actingAs($user);

    Livewire::test('url-analytics', ['urlId' => $url->id])
        ->call('confirmDelete')
        ->assertSet('confirmingDeletion', true)
        ->call('cancelDelete')
        ->assertSet('confirmingDeletion', false);

    $this->assertDatabaseHas('urls', ['id' => $url->id]);
});

test('deleting url also deletes associated clicks', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    UrlClick::factory()->count(5)->create([
        'url_id' => $url->id,
    ]);

    $this->actingAs($user);

    Livewire::test('url-analytics', ['urlId' => $url->id])
        ->call('confirmDelete')
        ->call('deleteUrl');

    $this->assertDatabaseMissing('urls', ['id' => $url->id]);
    $this->assertDatabaseMissing('url_clicks', ['url_id' => $url->id]);
});

test('analytics returns 404 for non-existent url', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->get(route('url.analytics', 99999));

    $response->assertNotFound();
});

test('analytics displays click type badges correctly', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    UrlClick::factory()->create([
        'url_id' => $url->id,
        'is_qr_scan' => false,
    ]);

    UrlClick::factory()->qrScan()->create([
        'url_id' => $url->id,
    ]);

    $this->actingAs($user);

    Livewire::test('url-analytics', ['urlId' => $url->id])
        ->assertSee('Click')
        ->assertSee('QR Scan');
});

test('analytics loads clicks per day for last 7 days', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    // Create clicks for today
    UrlClick::factory()->count(3)->create([
        'url_id' => $url->id,
        'clicked_at' => now(),
    ]);

    // Create clicks for yesterday
    UrlClick::factory()->count(2)->create([
        'url_id' => $url->id,
        'clicked_at' => now()->subDay(),
    ]);

    $this->actingAs($user);

    $component = Livewire::test('url-analytics', ['urlId' => $url->id]);

    $clicksPerDay = $component->get('clicksPerDay');

    expect($clicksPerDay)->toHaveCount(7);
    expect($clicksPerDay[6]['total'])->toBe(3); // Today (last in array)
    expect($clicksPerDay[5]['total'])->toBe(2); // Yesterday
});

test('dashboard shows analytics link for each url', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    $this->actingAs($user);

    Livewire::test('dashboard')
        ->assertSee(route('url.analytics', $url->id));
});

test('url model returns correct regular clicks count', function () {
    $url = Url::factory()->create();

    UrlClick::factory()->count(5)->create([
        'url_id' => $url->id,
        'is_qr_scan' => false,
    ]);

    UrlClick::factory()->count(3)->qrScan()->create([
        'url_id' => $url->id,
    ]);

    expect($url->getRegularClicksCount())->toBe(5);
});

test('url model returns correct percentages with zero clicks', function () {
    $url = Url::factory()->create();

    $percentages = $url->getClicksPercentage();

    expect($percentages)->toBe([
        'regular' => 0,
        'qr' => 0,
    ]);
});
