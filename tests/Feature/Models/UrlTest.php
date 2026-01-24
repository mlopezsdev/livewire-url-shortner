<?php

use App\Models\Url;
use App\Models\UrlClick;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('can create a url without a user', function () {
    $url = Url::create([
        'original_url' => 'https://example.com',
        'short_code' => 'abc123',
    ]);

    expect($url)->toBeInstanceOf(Url::class)
        ->and($url->original_url)->toBe('https://example.com')
        ->and($url->short_code)->toBe('abc123')
        ->and($url->user_id)->toBeNull();
});

test('can create a url with a user', function () {
    $user = User::factory()->create();

    $url = Url::create([
        'user_id' => $user->id,
        'original_url' => 'https://example.com',
        'short_code' => 'xyz789',
    ]);

    expect($url->user_id)->toBe($user->id)
        ->and($url->user)->toBeInstanceOf(User::class)
        ->and($url->user->id)->toBe($user->id);
});

test('can create a url using factory', function () {
    $url = Url::factory()->create();

    expect($url)->toBeInstanceOf(Url::class)
        ->and($url->original_url)->not->toBeEmpty()
        ->and($url->short_code)->not->toBeEmpty();
});

test('can create a url with user using factory', function () {
    $url = Url::factory()->forUser()->create();

    expect($url->user)->toBeInstanceOf(User::class);
});

test('url belongs to user relationship', function () {
    $user = User::factory()->create();
    $url = Url::factory()->forUser($user)->create();

    expect($url->user->id)->toBe($user->id);
});

test('user has many urls relationship', function () {
    $user = User::factory()->create();
    Url::factory()->forUser($user)->count(3)->create();

    expect($user->urls)->toHaveCount(3);
});

test('can create a url click', function () {
    $url = Url::factory()->create();

    $click = UrlClick::create([
        'url_id' => $url->id,
        'clicked_at' => now(),
    ]);

    $click->refresh();

    expect($click)->toBeInstanceOf(UrlClick::class)
        ->and($click->url_id)->toBe($url->id)
        ->and($click->is_qr_scan)->toBeFalse();
});

test('can create a url click using factory', function () {
    $click = UrlClick::factory()->create();

    expect($click)->toBeInstanceOf(UrlClick::class)
        ->and($click->url)->toBeInstanceOf(Url::class);
});

test('url click belongs to url relationship', function () {
    $url = Url::factory()->create();
    $click = UrlClick::factory()->create(['url_id' => $url->id]);

    expect($click->url->id)->toBe($url->id);
});

test('url has many clicks relationship', function () {
    $url = Url::factory()->create();
    UrlClick::factory()->count(5)->create(['url_id' => $url->id]);

    expect($url->clicks)->toHaveCount(5);
});

test('get clicks count method returns correct count', function () {
    $url = Url::factory()->create();
    UrlClick::factory()->count(3)->create(['url_id' => $url->id]);

    expect($url->getClicksCount())->toBe(3);
});

test('get qr scans count method returns correct count', function () {
    $url = Url::factory()->create();
    UrlClick::factory()->count(2)->create(['url_id' => $url->id]);
    UrlClick::factory()->qrScan()->count(3)->create(['url_id' => $url->id]);

    expect($url->getQrScansCount())->toBe(3)
        ->and($url->getClicksCount())->toBe(5);
});

test('url click casts is_qr_scan to boolean', function () {
    $click = UrlClick::factory()->qrScan()->create();

    expect($click->is_qr_scan)->toBeTrue()
        ->and($click->is_qr_scan)->toBeBool();
});

test('url click casts clicked_at to datetime', function () {
    $click = UrlClick::factory()->create();

    expect($click->clicked_at)->toBeInstanceOf(\DateTimeInterface::class);
});

test('deleting url cascades to clicks', function () {
    $url = Url::factory()->create();
    UrlClick::factory()->count(3)->create(['url_id' => $url->id]);

    expect(UrlClick::where('url_id', $url->id)->count())->toBe(3);

    $url->delete();

    expect(UrlClick::where('url_id', $url->id)->count())->toBe(0);
});

test('deleting user sets url user_id to null', function () {
    $user = User::factory()->create();
    $url = Url::factory()->forUser($user)->create();

    expect($url->user_id)->toBe($user->id);

    $user->delete();
    $url->refresh();

    expect($url->user_id)->toBeNull();
});
