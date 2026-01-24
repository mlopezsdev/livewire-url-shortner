<?php

use App\Models\Url;
use App\Models\UrlClick;
use App\Models\User;
use App\Services\UrlShortenerService;
use Livewire\Livewire;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

describe('UrlShortenerService', function () {
    it('generates a 6 character alphanumeric short code', function () {
        $service = new UrlShortenerService;

        $code = $service->generateShortCode();

        expect($code)
            ->toHaveLength(6)
            ->toMatch('/^[a-zA-Z0-9]{6}$/');
    });

    it('generates unique short codes', function () {
        $service = new UrlShortenerService;

        $codes = collect(range(1, 10))->map(fn () => $service->generateShortCode());

        expect($codes->unique()->count())->toBe(10);
    });

    it('ensures unique short code checks database', function () {
        $service = new UrlShortenerService;

        // Create an existing URL with a known short code
        Url::factory()->create(['short_code' => 'abc123']);

        // Generate multiple codes - none should match the existing one
        $codes = collect(range(1, 5))->map(fn () => $service->ensureUniqueShortCode());

        expect($codes)->each(fn ($code) => $code->not->toBe('abc123'));
    });

    it('creates a short url for valid url', function () {
        $service = new UrlShortenerService;

        $url = $service->createShortUrl('https://example.com/long-path');

        expect($url)
            ->toBeInstanceOf(Url::class)
            ->original_url->toBe('https://example.com/long-path')
            ->short_code->toHaveLength(6)
            ->user_id->toBeNull();
    });

    it('creates a short url with user id when provided', function () {
        $service = new UrlShortenerService;
        $user = User::factory()->create();

        $url = $service->createShortUrl('https://example.com', $user->id);

        expect($url->user_id)->toBe($user->id);
    });

    it('throws exception for empty url', function () {
        $service = new UrlShortenerService;

        $service->createShortUrl('');
    })->throws(InvalidArgumentException::class, 'URL cannot be empty.');

    it('throws exception for url without protocol', function () {
        $service = new UrlShortenerService;

        $service->createShortUrl('example.com');
    })->throws(InvalidArgumentException::class, 'URL must start with http:// or https://');

    it('throws exception for invalid url format', function () {
        $service = new UrlShortenerService;

        $service->createShortUrl('http://');
    })->throws(InvalidArgumentException::class, 'URL format is invalid.');

    it('accepts http urls', function () {
        $service = new UrlShortenerService;

        $url = $service->createShortUrl('http://example.com');

        expect($url->original_url)->toBe('http://example.com');
    });

    it('accepts https urls', function () {
        $service = new UrlShortenerService;

        $url = $service->createShortUrl('https://example.com');

        expect($url->original_url)->toBe('https://example.com');
    });
});

describe('CreateShortUrl Livewire Component', function () {
    it('renders on home page', function () {
        $response = $this->get('/');

        $response->assertSuccessful();
        $response->assertSeeLivewire('create-short-url');
    });

    it('can shorten a valid url as guest', function () {
        Livewire::test('create-short-url')
            ->set('originalUrl', 'https://example.com/test')
            ->call('shorten')
            ->assertSet('showResult', true)
            ->assertNotSet('shortCode', '')
            ->assertDispatched('url-generated');
    });

    it('creates url without user_id for guest', function () {
        Livewire::test('create-short-url')
            ->set('originalUrl', 'https://example.com/guest-test')
            ->call('shorten');

        $url = Url::query()->where('original_url', 'https://example.com/guest-test')->first();

        expect($url)
            ->not->toBeNull()
            ->user_id->toBeNull();
    });

    it('creates url with user_id for authenticated user', function () {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('create-short-url')
            ->set('originalUrl', 'https://example.com/auth-test')
            ->call('shorten');

        $url = Url::query()->where('original_url', 'https://example.com/auth-test')->first();

        expect($url)
            ->not->toBeNull()
            ->user_id->toBe($user->id);
    });

    it('shows error for empty url', function () {
        Livewire::test('create-short-url')
            ->set('originalUrl', '')
            ->call('shorten')
            ->assertHasErrors(['originalUrl' => 'required']);
    });

    it('shows error for invalid url', function () {
        Livewire::test('create-short-url')
            ->set('originalUrl', 'not-a-valid-url')
            ->call('shorten')
            ->assertHasErrors(['originalUrl' => 'url']);
    });

    it('shows error for url exceeding max length', function () {
        $longUrl = 'https://example.com/'.str_repeat('a', 2000);

        Livewire::test('create-short-url')
            ->set('originalUrl', $longUrl)
            ->call('shorten')
            ->assertHasErrors(['originalUrl' => 'max']);
    });

    it('can reset form to create another url', function () {
        Livewire::test('create-short-url')
            ->set('originalUrl', 'https://example.com')
            ->call('shorten')
            ->assertSet('showResult', true)
            ->call('resetForm')
            ->assertSet('showResult', false)
            ->assertSet('originalUrl', '')
            ->assertSet('shortCode', '')
            ->assertSet('generatedShortUrl', '');
    });
});

describe('Redirect Controller', function () {
    it('redirects to original url', function () {
        $url = Url::factory()->create([
            'original_url' => 'https://example.com/destination',
            'short_code' => 'abc123',
        ]);

        $response = $this->get('/abc123');

        $response->assertRedirect('https://example.com/destination');
        $response->assertStatus(302);
    });

    it('returns 404 for non-existent short code', function () {
        $response = $this->get('/nocode');

        $response->assertNotFound();
    });

    it('logs click when redirecting', function () {
        $url = Url::factory()->create(['short_code' => 'test12']);

        $this->get('/test12');

        expect(UrlClick::query()->where('url_id', $url->id)->count())->toBe(1);

        $click = UrlClick::query()->where('url_id', $url->id)->first();
        expect($click)
            ->ip_address->not->toBeNull()
            ->user_agent->not->toBeNull()
            ->is_qr_scan->toBeFalse()
            ->clicked_at->not->toBeNull();
    });

    it('tracks qr scan when qr parameter is present', function () {
        $url = Url::factory()->create(['short_code' => 'qrtest']);

        $this->get('/qrtest?qr=1');

        $click = UrlClick::query()->where('url_id', $url->id)->first();
        expect($click->is_qr_scan)->toBeTrue();
    });

    it('does not track as qr scan when qr parameter is absent', function () {
        $url = Url::factory()->create(['short_code' => 'noqrts']);

        $this->get('/noqrts');

        $click = UrlClick::query()->where('url_id', $url->id)->first();
        expect($click->is_qr_scan)->toBeFalse();
    });

    it('does not track as qr scan when qr parameter is not 1', function () {
        $url = Url::factory()->create(['short_code' => 'qr0tst']);

        $this->get('/qr0tst?qr=0');

        $click = UrlClick::query()->where('url_id', $url->id)->first();
        expect($click->is_qr_scan)->toBeFalse();
    });

    it('logs multiple clicks', function () {
        $url = Url::factory()->create(['short_code' => 'multi1']);

        $this->get('/multi1');
        $this->get('/multi1');
        $this->get('/multi1');

        expect(UrlClick::query()->where('url_id', $url->id)->count())->toBe(3);
    });
});

describe('Short Code Route Constraint', function () {
    it('matches 6 character alphanumeric codes', function () {
        $url = Url::factory()->create(['short_code' => 'Abc123']);

        $response = $this->get('/Abc123');

        $response->assertRedirect();
    });

    it('does not match codes shorter than 6 characters', function () {
        $response = $this->get('/abc12');

        $response->assertNotFound();
    });

    it('does not match codes longer than 6 characters', function () {
        $response = $this->get('/abc1234');

        $response->assertNotFound();
    });

    it('does not conflict with dashboard route', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertSuccessful();
        $response->assertSeeLivewire('dashboard');
    });
});
