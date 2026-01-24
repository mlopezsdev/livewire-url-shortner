<?php

use App\Services\UrlShortenerService;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    #[Validate([
        'originalUrl' => ['required', 'url', 'max:2000'],
    ], message: [
        'originalUrl.required' => 'Please enter a URL to shorten.',
        'originalUrl.url' => 'Please enter a valid URL (including http:// or https://).',
        'originalUrl.max' => 'URL cannot exceed 2000 characters.',
    ])]
    public string $originalUrl = '';

    public string $generatedShortUrl = '';

    public string $shortCode = '';

    public string $errorMessage = '';

    public bool $showResult = false;

    /**
     * Validate URL on blur.
     */
    public function updatedOriginalUrl(): void
    {
        $this->errorMessage = '';

        if (empty($this->originalUrl)) {
            return;
        }

        $this->validateOnly('originalUrl');
    }

    /**
     * Shorten the provided URL.
     */
    public function shorten(UrlShortenerService $urlShortenerService): void
    {
        $this->errorMessage = '';
        $this->showResult = false;

        $this->validate();

        try {
            $url = $urlShortenerService->createShortUrl(
                $this->originalUrl,
                auth()->id()
            );

            $this->shortCode = $url->short_code;
            $this->generatedShortUrl = url($this->shortCode);
            $this->showResult = true;

            $this->dispatch('url-generated');
            $this->dispatch('url-created');
        } catch (Exception $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    /**
     * Reset the form to create another URL.
     */
    public function resetForm(): void
    {
        $this->originalUrl = '';
        $this->generatedShortUrl = '';
        $this->shortCode = '';
        $this->errorMessage = '';
        $this->showResult = false;
        $this->resetValidation();
    }
};
?>

<div class="w-full max-w-xl mx-auto">
    @if ($showResult)
        {{-- Result Section --}}
        <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-lg p-8 space-y-6">
            <div class="text-center">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-green-100 dark:bg-green-900/30 mb-4">
                    <flux:icon name="check-circle" class="w-8 h-8 text-green-600 dark:text-green-400" />
                </div>
                <h2 class="text-xl font-semibold text-zinc-900 dark:text-white">URL Shortened!</h2>
                <p class="text-zinc-500 dark:text-zinc-400 mt-1">Your shortened URL is ready to use</p>
            </div>

            <div
                x-data="{ copied: false }"
                class="space-y-3"
            >
                <div class="flex items-center gap-2 p-4 bg-zinc-50 dark:bg-zinc-800 rounded-lg border border-zinc-200 dark:border-zinc-700">
                    <label for="short-url-result" class="sr-only">Your shortened URL</label>
                    <input
                        id="short-url-result"
                        type="text"
                        value="{{ $generatedShortUrl }}"
                        readonly
                        class="flex-1 bg-transparent border-none text-zinc-900 dark:text-white font-mono text-sm focus:outline-none focus:ring-0"
                    />
                    <button
                        type="button"
                        x-on:click="
                            navigator.clipboard.writeText('{{ $generatedShortUrl }}');
                            copied = true;
                            setTimeout(() => copied = false, 2000);
                        "
                        class="inline-flex items-center gap-2 px-4 py-2 bg-zinc-900 dark:bg-white text-white dark:text-zinc-900 rounded-lg font-medium text-sm hover:bg-zinc-800 dark:hover:bg-zinc-100 transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:focus:ring-offset-zinc-900"
                        :aria-label="copied ? 'Copied to clipboard' : 'Copy short URL to clipboard'"
                    >
                        <template x-if="!copied">
                            <span class="flex items-center gap-2">
                                <flux:icon name="clipboard" class="w-4 h-4" />
                                Copy
                            </span>
                        </template>
                        <template x-if="copied">
                            <span class="flex items-center gap-2 text-green-400 dark:text-green-600">
                                <flux:icon name="check" class="w-4 h-4" />
                                Copied!
                            </span>
                        </template>
                    </button>
                </div>

                <p class="text-xs text-zinc-500 dark:text-zinc-400 text-center">
                    Original: <span class="font-mono break-all">{{ Str::limit($originalUrl, 50) }}</span>
                </p>
            </div>

            {{-- Guest Sign-up Prompt --}}
            @guest
                <div class="pt-4 border-t border-zinc-200 dark:border-zinc-700">
                    <div class="text-center space-y-3">
                        <p class="text-sm text-zinc-600 dark:text-zinc-400">
                            <flux:icon name="chart-bar" class="w-4 h-4 inline mr-1" />
                            Want to track clicks and generate QR codes?
                        </p>
                        <div class="flex flex-col sm:flex-row gap-2 justify-center">
                            <flux:button href="{{ route('register') }}" variant="primary" size="sm">
                                Create Free Account
                            </flux:button>
                            <flux:button href="{{ route('login') }}" variant="ghost" size="sm">
                                Sign In
                            </flux:button>
                        </div>
                        <p class="text-xs text-zinc-500 dark:text-zinc-500">
                            Free forever. No credit card required.
                        </p>
                    </div>
                </div>
            @endguest

            <div class="pt-4">
                <flux:button
                    wire:click="resetForm"
                    variant="ghost"
                    class="w-full"
                >
                    Create Another Short URL
                </flux:button>
            </div>
        </div>
    @else
        {{-- Input Form --}}
        <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-lg p-8 space-y-6">
            <div class="text-center">
                <h2 class="text-xl font-semibold text-zinc-900 dark:text-white">Shorten Your URL</h2>
                <p class="text-zinc-500 dark:text-zinc-400 mt-1">Paste your long URL below to create a short link</p>
            </div>

            <form wire:submit="shorten" class="space-y-4">
                <div>
                    <label for="original-url" class="sr-only">URL to shorten</label>
                    <flux:input
                        id="original-url"
                        wire:model.blur="originalUrl"
                        type="url"
                        placeholder="https://example.com/your-long-url"
                        autofocus
                        aria-describedby="url-error"
                    />

                    @error('originalUrl')
                        <p id="url-error" class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">
                            <flux:icon name="exclamation-circle" class="w-4 h-4 inline mr-1" />
                            {{ $message }}
                        </p>
                    @enderror

                    @if ($errorMessage)
                        <p class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">
                            <flux:icon name="exclamation-circle" class="w-4 h-4 inline mr-1" />
                            {{ $errorMessage }}
                        </p>
                    @endif
                </div>

                <flux:button
                    type="submit"
                    variant="primary"
                    class="w-full"
                    wire:loading.attr="disabled"
                    wire:target="shorten"
                >
                    <span wire:loading.remove wire:target="shorten">
                        Shorten URL
                    </span>
                    <span wire:loading wire:target="shorten" class="flex items-center gap-2">
                        <flux:icon name="arrow-path" class="w-4 h-4 animate-spin" />
                        Shortening...
                    </span>
                </flux:button>
            </form>
        </div>
    @endif
</div>
