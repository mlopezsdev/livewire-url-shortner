<?php

use App\Models\Url;
use App\Services\QrCodeService;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public Collection $urls;

    public ?int $confirmingDeletion = null;

    public ?int $showingQrCode = null;

    public string $qrCodeSvg = '';

    public string $qrCodeUrl = '';

    public string $qrCodeShortCode = '';

    /**
     * Load all URLs belonging to the authenticated user.
     */
    public function mount(): void
    {
        $this->loadUrls();
    }

    /**
     * Load URLs from database.
     */
    public function loadUrls(): void
    {
        $this->urls = auth()->user()->urls()
            ->withCount('clicks')
            ->latest()
            ->get();
    }

    /**
     * Refresh URLs when a new URL is created.
     */
    #[On('url-created')]
    public function refreshUrls(): void
    {
        $this->loadUrls();
    }

    /**
     * Set the URL ID for deletion confirmation.
     */
    public function confirmDelete(int $urlId): void
    {
        $this->confirmingDeletion = $urlId;
    }

    /**
     * Delete the URL after confirmation.
     */
    public function deleteUrl(): void
    {
        if (! $this->confirmingDeletion) {
            return;
        }

        $url = Url::find($this->confirmingDeletion);

        if (! $url) {
            session()->flash('error', 'URL not found.');
            $this->confirmingDeletion = null;

            return;
        }

        // Verify the URL belongs to the authenticated user
        if ($url->user_id !== auth()->id()) {
            session()->flash('error', 'You are not authorized to delete this URL.');
            $this->confirmingDeletion = null;

            return;
        }

        $url->delete();

        session()->flash('success', 'URL deleted successfully.');
        $this->confirmingDeletion = null;
        $this->loadUrls();
    }

    /**
     * Cancel the deletion.
     */
    public function cancelDelete(): void
    {
        $this->confirmingDeletion = null;
    }

    /**
     * Show QR code modal for the given URL.
     */
    public function showQrCode(int $urlId): void
    {
        $url = Url::find($urlId);

        if (! $url) {
            session()->flash('error', 'URL not found.');

            return;
        }

        if ($url->user_id !== auth()->id()) {
            session()->flash('error', 'You are not authorized to generate QR code for this URL.');

            return;
        }

        $qrCodeService = app(QrCodeService::class);

        $this->qrCodeSvg = $qrCodeService->generateQrCodeForUrl($url);
        $this->qrCodeUrl = $qrCodeService->buildQrUrl($url);
        $this->qrCodeShortCode = $url->short_code;
        $this->showingQrCode = $urlId;
    }

    /**
     * Close the QR code modal.
     */
    public function closeQrCode(): void
    {
        $this->showingQrCode = null;
        $this->qrCodeSvg = '';
        $this->qrCodeUrl = '';
        $this->qrCodeShortCode = '';
    }

    /**
     * Get the full short URL for a given short code.
     */
    public function getFullUrl(string $shortCode): string
    {
        return url($shortCode);
    }
}; ?>

<div class="space-y-6">
    {{-- Flash Messages --}}
    @if (session('success'))
        <div
            x-data="{ show: true }"
            x-show="show"
            x-init="setTimeout(() => show = false, 3000)"
            x-transition:leave="transition ease-in duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="rounded-lg bg-green-50 dark:bg-green-900/20 p-4 border border-green-200 dark:border-green-800"
        >
            <div class="flex items-center gap-3">
                <flux:icon name="check-circle" class="w-5 h-5 text-green-600 dark:text-green-400" />
                <p class="text-sm font-medium text-green-800 dark:text-green-200">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    @if (session('error'))
        <div
            x-data="{ show: true }"
            x-show="show"
            x-init="setTimeout(() => show = false, 3000)"
            x-transition:leave="transition ease-in duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="rounded-lg bg-red-50 dark:bg-red-900/20 p-4 border border-red-200 dark:border-red-800"
        >
            <div class="flex items-center gap-3">
                <flux:icon name="x-circle" class="w-5 h-5 text-red-600 dark:text-red-400" />
                <p class="text-sm font-medium text-red-800 dark:text-red-200">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    {{-- Header Section --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <flux:heading size="xl">My URLs</flux:heading>
            <flux:text class="mt-1">
                You have {{ $urls->count() }} shortened {{ Str::plural('URL', $urls->count()) }}
            </flux:text>
        </div>
        <flux:button href="{{ route('home') }}" variant="primary" icon="plus">
            Create New URL
        </flux:button>
    </div>

    {{-- URLs Table/List --}}
    @if ($urls->isEmpty())
        {{-- Empty State --}}
        <div class="flex flex-col items-center justify-center py-16 px-4 rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-900/50">
            <div class="w-16 h-16 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center mb-4">
                <flux:icon name="link" class="w-8 h-8 text-zinc-400 dark:text-zinc-500" />
            </div>
            <flux:heading size="lg" class="text-center">No URLs yet</flux:heading>
            <flux:text class="mt-2 text-center max-w-sm">
                You haven't created any short URLs yet. Create your first one to get started!
            </flux:text>
            <div class="mt-6">
                <flux:button href="{{ route('home') }}" variant="primary" icon="plus">
                    Create Your First URL
                </flux:button>
            </div>
        </div>
    @else
        {{-- URLs Table --}}
        <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900">
            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-zinc-50 dark:bg-zinc-800/50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Original URL</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Short URL</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Clicks</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Created</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @foreach ($urls as $url)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="max-w-xs">
                                        <a
                                            href="{{ $url->original_url }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-sm text-zinc-900 dark:text-zinc-100 hover:text-blue-600 dark:hover:text-blue-400 truncate block"
                                            title="{{ $url->original_url }}"
                                        >
                                            {{ Str::limit($url->original_url, 50) }}
                                        </a>
                                    </div>
                                </td>
                                <td class="px-6 py-4" x-data="{ copied: false }">
                                    <div class="flex items-center gap-2">
                                        <a
                                            href="{{ url($url->short_code) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-sm font-mono text-blue-600 dark:text-blue-400 hover:underline"
                                        >
                                            {{ url($url->short_code) }}
                                        </a>
                                        <button
                                            type="button"
                                            x-on:click="
                                                navigator.clipboard.writeText('{{ url($url->short_code) }}');
                                                copied = true;
                                                setTimeout(() => copied = false, 2000);
                                            "
                                            class="p-1 rounded hover:bg-zinc-100 dark:hover:bg-zinc-700 transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:focus:ring-offset-zinc-900"
                                            :aria-label="copied ? 'Copied to clipboard' : 'Copy short URL to clipboard'"
                                        >
                                            <template x-if="!copied">
                                                <flux:icon name="clipboard" class="w-4 h-4 text-zinc-500 dark:text-zinc-400" />
                                            </template>
                                            <template x-if="copied">
                                                <flux:icon name="check" class="w-4 h-4 text-green-500" />
                                            </template>
                                            <span class="sr-only" x-text="copied ? 'Copied!' : 'Copy to clipboard'"></span>
                                        </button>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-zinc-100 dark:bg-zinc-800 text-zinc-800 dark:text-zinc-200">
                                        {{ number_format($url->clicks_count) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-zinc-500 dark:text-zinc-400">
                                    {{ $url->created_at->diffForHumans() }}
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <flux:button
                                            wire:click="showQrCode({{ $url->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="showQrCode({{ $url->id }})"
                                            variant="ghost"
                                            size="sm"
                                            class="text-zinc-600 hover:text-zinc-700 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:text-zinc-300 dark:hover:bg-zinc-800"
                                            aria-label="Generate QR Code for {{ Str::limit($url->original_url, 30) }}"
                                        >
                                            <flux:icon wire:loading.remove wire:target="showQrCode({{ $url->id }})" name="qr-code" class="w-4 h-4" />
                                            <flux:icon wire:loading wire:target="showQrCode({{ $url->id }})" name="arrow-path" class="w-4 h-4 animate-spin" />
                                        </flux:button>
                                        <flux:button
                                            href="{{ route('url.analytics', $url->id) }}"
                                            variant="ghost"
                                            size="sm"
                                            class="text-zinc-600 hover:text-zinc-700 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:text-zinc-300 dark:hover:bg-zinc-800"
                                            aria-label="View Analytics for {{ Str::limit($url->original_url, 30) }}"
                                        >
                                            <flux:icon name="chart-bar" class="w-4 h-4" />
                                        </flux:button>
                                        <flux:button
                                            wire:click="confirmDelete({{ $url->id }})"
                                            variant="ghost"
                                            size="sm"
                                            class="text-red-600 hover:text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:text-red-300 dark:hover:bg-red-900/20"
                                            aria-label="Delete URL {{ Str::limit($url->original_url, 30) }}"
                                        >
                                            <flux:icon name="trash" class="w-4 h-4" />
                                        </flux:button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="md:hidden divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($urls as $url)
                    <div class="p-4 space-y-3" x-data="{ copied: false }">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex-1 min-w-0">
                                <a
                                    href="{{ $url->original_url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-sm text-zinc-900 dark:text-zinc-100 hover:text-blue-600 dark:hover:text-blue-400 truncate block"
                                    title="{{ $url->original_url }}"
                                >
                                    {{ Str::limit($url->original_url, 40) }}
                                </a>
                            </div>
                            <div class="flex items-center gap-1">
                                <flux:button
                                    wire:click="showQrCode({{ $url->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="showQrCode({{ $url->id }})"
                                    variant="ghost"
                                    size="sm"
                                    class="text-zinc-600 hover:text-zinc-700 dark:text-zinc-400"
                                    aria-label="Generate QR Code"
                                >
                                    <flux:icon wire:loading.remove wire:target="showQrCode({{ $url->id }})" name="qr-code" class="w-4 h-4" />
                                    <flux:icon wire:loading wire:target="showQrCode({{ $url->id }})" name="arrow-path" class="w-4 h-4 animate-spin" />
                                </flux:button>
                                <flux:button
                                    href="{{ route('url.analytics', $url->id) }}"
                                    variant="ghost"
                                    size="sm"
                                    class="text-zinc-600 hover:text-zinc-700 dark:text-zinc-400"
                                    aria-label="View Analytics"
                                >
                                    <flux:icon name="chart-bar" class="w-4 h-4" />
                                </flux:button>
                                <flux:button
                                    wire:click="confirmDelete({{ $url->id }})"
                                    variant="ghost"
                                    size="sm"
                                    class="text-red-600 hover:text-red-700 dark:text-red-400"
                                    aria-label="Delete URL"
                                >
                                    <flux:icon name="trash" class="w-4 h-4" />
                                </flux:button>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <a
                                href="{{ url($url->short_code) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-sm font-mono text-blue-600 dark:text-blue-400 hover:underline truncate"
                            >
                                {{ url($url->short_code) }}
                            </a>
                            <button
                                type="button"
                                x-on:click="
                                    navigator.clipboard.writeText('{{ url($url->short_code) }}');
                                    copied = true;
                                    setTimeout(() => copied = false, 2000);
                                "
                                class="p-1 rounded hover:bg-zinc-100 dark:hover:bg-zinc-700 transition-colors flex-shrink-0 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:focus:ring-offset-zinc-900"
                                :aria-label="copied ? 'Copied to clipboard' : 'Copy short URL to clipboard'"
                            >
                                <template x-if="!copied">
                                    <flux:icon name="clipboard" class="w-4 h-4 text-zinc-500 dark:text-zinc-400" />
                                </template>
                                <template x-if="copied">
                                    <flux:icon name="check" class="w-4 h-4 text-green-500" />
                                </template>
                                <span class="sr-only" x-text="copied ? 'Copied!' : 'Copy to clipboard'"></span>
                            </button>
                        </div>

                        <div class="flex items-center gap-4 text-xs text-zinc-500 dark:text-zinc-400">
                            <span class="inline-flex items-center gap-1">
                                <flux:icon name="cursor-arrow-rays" class="w-3.5 h-3.5" />
                                {{ number_format($url->clicks_count) }} {{ Str::plural('click', $url->clicks_count) }}
                            </span>
                            <span>{{ $url->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- QR Code Modal --}}
    @if ($showingQrCode)
        <div
            x-data="{ open: true }"
            x-show="open"
            x-on:keydown.escape.window="$wire.closeQrCode()"
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-labelledby="qr-modal-title"
            role="dialog"
            aria-modal="true"
        >
            <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                {{-- Background overlay --}}
                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="fixed inset-0 bg-zinc-900/75"
                    wire:click="closeQrCode"
                    aria-hidden="true"
                ></div>

                {{-- Modal panel --}}
                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative inline-block transform overflow-hidden rounded-xl bg-white dark:bg-zinc-900 text-left align-bottom shadow-xl sm:my-8 sm:w-full sm:max-w-md sm:align-middle"
                >
                    <div class="px-6 py-6">
                        <div class="text-center">
                            <div class="flex h-12 w-12 mx-auto items-center justify-center rounded-full bg-green-100 dark:bg-green-900/30 mb-4">
                                <flux:icon name="qr-code" class="h-6 w-6 text-green-600 dark:text-green-400" />
                            </div>
                            <flux:heading size="lg" id="qr-modal-title">QR Code</flux:heading>
                            <flux:text class="mt-2">
                                Scan this QR code to open the shortened URL
                            </flux:text>

                            {{-- Short URL Display --}}
                            <div class="mt-4 p-3 rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                <p class="text-sm font-mono text-blue-600 dark:text-blue-400 break-all">
                                    {{ url($qrCodeShortCode) }}
                                </p>
                            </div>

                            {{-- QR Code Image --}}
                            <div class="mt-4 flex justify-center">
                                <div class="p-4 bg-white rounded-lg">
                                    {!! $qrCodeSvg !!}
                                </div>
                            </div>

                            {{-- Info Text --}}
                            <flux:text class="mt-4 text-xs">
                                QR code scans are tracked separately from regular clicks
                            </flux:text>
                        </div>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:justify-center gap-3 px-6 py-4 bg-zinc-50 dark:bg-zinc-800/50">
                        <flux:button
                            href="{{ route('url.qr.download', $showingQrCode) }}"
                            variant="primary"
                            icon="arrow-down-tray"
                        >
                            Download PNG
                        </flux:button>
                        <flux:button wire:click="closeQrCode" variant="ghost">
                            Close
                        </flux:button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Delete Confirmation Modal --}}
    @if ($confirmingDeletion)
        @php
            $urlToDelete = $urls->firstWhere('id', $confirmingDeletion);
        @endphp
        <div
            x-data="{ open: true }"
            x-show="open"
            x-on:keydown.escape.window="$wire.cancelDelete()"
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-labelledby="delete-modal-title"
            role="dialog"
            aria-modal="true"
        >
            <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                {{-- Background overlay --}}
                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="fixed inset-0 bg-zinc-900/75"
                    wire:click="cancelDelete"
                    aria-hidden="true"
                ></div>

                {{-- Modal panel --}}
                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative inline-block transform overflow-hidden rounded-xl bg-white dark:bg-zinc-900 text-left align-bottom shadow-xl sm:my-8 sm:w-full sm:max-w-lg sm:align-middle"
                >
                    <div class="px-6 py-6">
                        <div class="flex items-start gap-4">
                            <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-red-100 dark:bg-red-900/30">
                                <flux:icon name="exclamation-triangle" class="h-6 w-6 text-red-600 dark:text-red-400" />
                            </div>
                            <div class="flex-1">
                                <flux:heading size="lg" id="delete-modal-title">Delete URL</flux:heading>
                                <flux:text class="mt-2">
                                    Are you sure you want to delete this URL? This action cannot be undone.
                                </flux:text>
                                @if ($urlToDelete)
                                    <div class="mt-3 p-3 rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                        <p class="text-sm font-mono text-zinc-600 dark:text-zinc-300 break-all">
                                            {{ url($urlToDelete->short_code) }}
                                        </p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 px-6 py-4 bg-zinc-50 dark:bg-zinc-800/50">
                        <flux:button wire:click="cancelDelete" variant="ghost" wire:loading.attr="disabled" wire:target="deleteUrl">
                            Cancel
                        </flux:button>
                        <flux:button wire:click="deleteUrl" variant="danger" wire:loading.attr="disabled" wire:target="deleteUrl">
                            <span wire:loading.remove wire:target="deleteUrl">Delete URL</span>
                            <span wire:loading wire:target="deleteUrl" class="flex items-center gap-2">
                                <flux:icon name="arrow-path" class="w-4 h-4 animate-spin" />
                                Deleting...
                            </span>
                        </flux:button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
