<?php

namespace App\Services;

use App\Models\Url;
use InvalidArgumentException;
use RuntimeException;

class UrlShortenerService
{
    /**
     * Characters used for generating short codes.
     */
    private const CHARACTERS = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

    /**
     * Length of the generated short code.
     */
    private const CODE_LENGTH = 6;

    /**
     * Maximum attempts to generate a unique short code.
     */
    private const MAX_ATTEMPTS = 5;

    /**
     * Generate a random 6-character alphanumeric short code.
     */
    public function generateShortCode(): string
    {
        $code = '';
        $charactersLength = strlen(self::CHARACTERS);

        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $code .= self::CHARACTERS[random_int(0, $charactersLength - 1)];
        }

        return $code;
    }

    /**
     * Generate a unique short code that doesn't exist in the database.
     *
     * @throws RuntimeException if unable to generate a unique code after max attempts
     */
    public function ensureUniqueShortCode(): string
    {
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $code = $this->generateShortCode();

            if (! Url::query()->where('short_code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException(
            'Unable to generate a unique short code after '.self::MAX_ATTEMPTS.' attempts.'
        );
    }

    /**
     * Create a shortened URL.
     *
     * @throws InvalidArgumentException if the URL is invalid
     * @throws RuntimeException if unable to generate a unique short code
     */
    public function createShortUrl(string $originalUrl, ?int $userId = null): Url
    {
        $this->validateUrl($originalUrl);

        $shortCode = $this->ensureUniqueShortCode();

        return Url::query()->create([
            'original_url' => $originalUrl,
            'short_code' => $shortCode,
            'user_id' => $userId,
        ]);
    }

    /**
     * Validate that the URL is in a valid format.
     *
     * @throws InvalidArgumentException if the URL is invalid
     */
    private function validateUrl(string $url): void
    {
        if (empty($url)) {
            throw new InvalidArgumentException('URL cannot be empty.');
        }

        if (! preg_match('/^https?:\/\//i', $url)) {
            throw new InvalidArgumentException('URL must start with http:// or https://');
        }

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('URL format is invalid.');
        }
    }
}
