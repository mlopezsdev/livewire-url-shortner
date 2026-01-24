<?php

use App\Models\Url;
use App\Models\UrlClick;
use App\Services\QrCodeService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

new
#[Layout('layouts.app', ['title' => 'URL Analytics'])]
class extends Component
{
    public ?Url $url = null;

    public int $urlId;

    public int $totalClicks = 0;

    public int $regularClicks = 0;

    public int $qrScans = 0;

    public Collection $recentClicks;

    /** @var array<int, array{date: string, day_name: string, total: int, regular: int, qr: int}> */
    public array $clicksPerDay = [];

    public bool $confirmingDeletion = false;

    public bool $showQrCodeModal = false;

    public string $qrCodeSvg = '';

    /**
     * Load the URL and verify ownership.
     */
    public function mount(int $urlId): void
    {
        $this->urlId = $urlId;
        $this->recentClicks = collect();

        $url = Url::find($urlId);

        if (! $url) {
            abort(404);
        }

        if ($url->user_id !== auth()->id()) {
            abort(403);
        }

        $this->url = $url;
        $this->loadAnalytics();
    }

    /**
     * Load all analytics data.
     */
    public function loadAnalytics(): void
    {
        if (! $this->url) {
            return;
        }

        $this->totalClicks = $this->url->getClicksCount();
        $this->regularClicks = $this->url->getRegularClicksCount();
        $this->qrScans = $this->url->getQrScansCount();

        $this->recentClicks = $this->url->clicks()
            ->latest('clicked_at')
            ->limit(50)
            ->get();

        $this->loadClicksPerDay();
    }

    /**
     * Load clicks grouped by day for the last 7 days.
     */
    protected function loadClicksPerDay(): void
    {
        $this->clicksPerDay = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $dateString = $date->toDateString();

            $dayClicks = $this->url->clicks()
                ->whereDate('clicked_at', $dateString)
                ->get();

            $this->clicksPerDay[] = [
                'date' => $date->format('M j'),
                'day_name' => $date->format('l'),
                'total' => $dayClicks->count(),
                'regular' => $dayClicks->where('is_qr_scan', false)->count(),
                'qr' => $dayClicks->where('is_qr_scan', true)->count(),
            ];
        }
    }

    /**
     * Get the full short URL.
     */
    public function getFullUrl(): string
    {
        return url($this->url->short_code);
    }

    /**
     * Get the click percentages.
     *
     * @return array{regular: float, qr: float}
     */
    public function getPercentages(): array
    {
        return $this->url->getClicksPercentage();
    }

    /**
     * Confirm URL deletion.
     */
    public function confirmDelete(): void
    {
        $this->confirmingDeletion = true;
    }

    /**
     * Cancel deletion.
     */
    public function cancelDelete(): void
    {
        $this->confirmingDeletion = false;
    }

    /**
     * Delete the URL and redirect to dashboard.
     */
    public function deleteUrl(): void
    {
        if (! $this->url) {
            return;
        }

        if ($this->url->user_id !== auth()->id()) {
            session()->flash('error', 'You are not authorized to delete this URL.');

            return;
        }

        $this->url->delete();

        session()->flash('success', 'URL deleted successfully.');

        $this->redirect(route('dashboard'), navigate: true);
    }

    /**
     * Generate and show QR code for the current URL.
     */
    public function generateQrCode(): void
    {
        if (! $this->url) {
            return;
        }

        $qrCodeService = app(QrCodeService::class);
        $this->qrCodeSvg = $qrCodeService->generateQrCodeForUrl($this->url);
        $this->showQrCodeModal = true;
    }

    /**
     * Close the QR code modal.
     */
    public function closeQrModal(): void
    {
        $this->showQrCodeModal = false;
        $this->qrCodeSvg = '';
    }

    /**
     * Get the QR tracking URL.
     */
    public function getQrUrl(): string
    {
        if (! $this->url) {
            return '';
        }

        return url($this->url->short_code).'?qr=1';
    }
}; ?>

<div class="space-y-6">
    {{-- Header Section --}}
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div class="space-y-2">
            <div class="flex items-center gap-3">
                <flux:button href="{{ route('dashboard') }}" variant="ghost" size="sm" icon="arrow-left">
                    Back to Dashboard
                </flux:button>
            </div>
            <flux:heading size="xl">URL Analytics</flux:heading>
        </div>
        <div>
            <flux:button wire:click="generateQrCode" variant="primary" icon="qr-code">
                Generate QR Code
            </flux:button>
        </div>
    </div>

    {{-- URL Info Card --}}
    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6">
        <div class="space-y-4">
            {{-- Short URL --}}
            <div x-data="{ copied: false }">
                <label class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 uppercase tracking-wider mb-1">Short URL</label>
                <div class="flex items-center gap-3">
                    <a
                        href="{{ $this->getFullUrl() }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-lg font-mono text-blue-600 dark:text-blue-400 hover:underline"
                    >
                        {{ $this->getFullUrl() }}
                    </a>
                    <button
                        type="button"
                        x-on:click="
                            navigator.clipboard.writeText('{{ $this->getFullUrl() }}');
                            copied = true;
                            setTimeout(() => copied = false, 2000);
                        "
                        class="p-2 rounded-lg hover:bg-zinc-100 dark:hover:bg-zinc-700 transition-colors"
                        title="Copy to clipboard"
                    >
                        <template x-if="!copied">
                            <flux:icon name="clipboard" class="w-5 h-5 text-zinc-500 dark:text-zinc-400" />
                        </template>
                        <template x-if="copied">
                            <flux:icon name="check" class="w-5 h-5 text-green-500" />
                        </template>
                    </button>
                </div>
            </div>

            {{-- Original URL --}}
            <div>
                <label class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 uppercase tracking-wider mb-1">Original URL</label>
                <a
                    href="{{ $url->original_url }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-sm text-zinc-700 dark:text-zinc-300 hover:text-blue-600 dark:hover:text-blue-400 break-all"
                    title="{{ $url->original_url }}"
                >
                    {{ Str::limit($url->original_url, 100) }}
                </a>
            </div>

            {{-- Created Date --}}
            <div>
                <label class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 uppercase tracking-wider mb-1">Created</label>
                <p class="text-sm text-zinc-700 dark:text-zinc-300">
                    {{ $url->created_at->format('F j, Y \a\t g:i A') }}
                </p>
            </div>
        </div>
    </div>

    {{-- Stats Cards --}}
    @php
        $percentages = $this->getPercentages();
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        {{-- Total Clicks --}}
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6">
            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800">
                    <flux:icon name="cursor-arrow-rays" class="w-6 h-6 text-zinc-600 dark:text-zinc-400" />
                </div>
                <div>
                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Total Clicks</p>
                    <p class="text-2xl font-bold text-zinc-900 dark:text-zinc-100">{{ number_format($totalClicks) }}</p>
                </div>
            </div>
        </div>

        {{-- Regular Clicks --}}
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6">
            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-blue-100 dark:bg-blue-900/30">
                    <flux:icon name="link" class="w-6 h-6 text-blue-600 dark:text-blue-400" />
                </div>
                <div>
                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Regular Clicks</p>
                    <p class="text-2xl font-bold text-zinc-900 dark:text-zinc-100">
                        {{ number_format($regularClicks) }}
                        @if ($totalClicks > 0)
                            <span class="text-sm font-normal text-zinc-500 dark:text-zinc-400">({{ $percentages['regular'] }}%)</span>
                        @endif
                    </p>
                </div>
            </div>
        </div>

        {{-- QR Scans --}}
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6">
            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-green-100 dark:bg-green-900/30">
                    <flux:icon name="qr-code" class="w-6 h-6 text-green-600 dark:text-green-400" />
                </div>
                <div>
                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">QR Code Scans</p>
                    <p class="text-2xl font-bold text-zinc-900 dark:text-zinc-100">
                        {{ number_format($qrScans) }}
                        @if ($totalClicks > 0)
                            <span class="text-sm font-normal text-zinc-500 dark:text-zinc-400">({{ $percentages['qr'] }}%)</span>
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Daily Breakdown --}}
    @if ($totalClicks > 0)
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 overflow-hidden">
            <div class="px-6 py-4 border-b border-zinc-200 dark:border-zinc-700">
                <flux:heading size="lg">Last 7 Days</flux:heading>
            </div>
            <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($clicksPerDay as $day)
                    <div class="px-6 py-3 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100 w-24">{{ $day['day_name'] }}</span>
                            <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ $day['date'] }}</span>
                        </div>
                        <div class="flex items-center gap-4 text-sm">
                            <span class="text-zinc-900 dark:text-zinc-100 font-medium">{{ $day['total'] }} {{ Str::plural('click', $day['total']) }}</span>
                            @if ($day['total'] > 0)
                                <span class="text-zinc-500 dark:text-zinc-400">
                                    ({{ $day['regular'] }} regular, {{ $day['qr'] }} QR)
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Recent Clicks Table --}}
    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 overflow-hidden">
        <div class="px-6 py-4 border-b border-zinc-200 dark:border-zinc-700">
            <flux:heading size="lg">Recent Clicks</flux:heading>
            <flux:text class="mt-1">Last 50 clicks on this URL</flux:text>
        </div>

        @if ($recentClicks->isEmpty())
            {{-- Empty State --}}
            <div class="flex flex-col items-center justify-center py-12 px-4">
                <div class="w-16 h-16 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center mb-4">
                    <flux:icon name="cursor-arrow-rays" class="w-8 h-8 text-zinc-400 dark:text-zinc-500" />
                </div>
                <flux:heading size="lg" class="text-center">No clicks yet</flux:heading>
                <flux:text class="mt-2 text-center max-w-sm">
                    Share your short URL to start tracking clicks!
                </flux:text>
            </div>
        @else
            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-zinc-50 dark:bg-zinc-800/50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Date & Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Time Ago</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">IP Address</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Device</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @foreach ($recentClicks as $click)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                <td class="px-6 py-4">
                                    @if ($click->is_qr_scan)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">
                                            <flux:icon name="qr-code" class="w-3.5 h-3.5" />
                                            QR Scan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400">
                                            <flux:icon name="link" class="w-3.5 h-3.5" />
                                            Click
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-zinc-900 dark:text-zinc-100">
                                    {{ $click->clicked_at->format('M j, Y \a\t g:i A') }}
                                </td>
                                <td class="px-6 py-4 text-sm text-zinc-500 dark:text-zinc-400">
                                    {{ $click->clicked_at->diffForHumans() }}
                                </td>
                                <td class="px-6 py-4 text-sm font-mono text-zinc-500 dark:text-zinc-400">
                                    {{ Str::limit($click->ip_address, 15) }}
                                </td>
                                <td class="px-6 py-4 text-sm text-zinc-500 dark:text-zinc-400">
                                    <span title="{{ $click->user_agent }}">
                                        {{ Str::limit($click->user_agent, 40) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="md:hidden divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($recentClicks as $click)
                    <div class="p-4 space-y-2">
                        <div class="flex items-center justify-between">
                            @if ($click->is_qr_scan)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">
                                    <flux:icon name="qr-code" class="w-3.5 h-3.5" />
                                    QR Scan
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400">
                                    <flux:icon name="link" class="w-3.5 h-3.5" />
                                    Click
                                </span>
                            @endif
                            <span class="text-sm text-zinc-500 dark:text-zinc-400">
                                {{ $click->clicked_at->diffForHumans() }}
                            </span>
                        </div>
                        <p class="text-sm text-zinc-700 dark:text-zinc-300">
                            {{ $click->clicked_at->format('M j, Y \a\t g:i A') }}
                        </p>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 font-mono">
                            IP: {{ Str::limit($click->ip_address, 15) }}
                        </p>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Action Buttons --}}
    <div class="flex flex-col sm:flex-row gap-3 sm:justify-between">
        <flux:button href="{{ route('dashboard') }}" variant="ghost" icon="arrow-left">
            Back to Dashboard
        </flux:button>
        <flux:button wire:click="confirmDelete" variant="danger" icon="trash">
            Delete URL
        </flux:button>
    </div>

    {{-- QR Code Modal --}}
    @if ($showQrCodeModal)
        <div
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-labelledby="qr-modal-title"
            role="dialog"
            aria-modal="true"
        >
            <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                {{-- Background overlay --}}
                <div
                    class="fixed inset-0 bg-zinc-900/75 transition-opacity"
                    wire:click="closeQrModal"
                ></div>

                {{-- Modal panel --}}
                <div class="relative inline-block transform overflow-hidden rounded-xl bg-white dark:bg-zinc-900 text-left align-bottom shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-md sm:align-middle">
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
                                    {{ $this->getFullUrl() }}
                                </p>
                            </div>

                            {{-- QR Code Image --}}
                            <div class="mt-4 flex justify-center">
                                <div class="p-4 bg-white rounded-lg">
                                    {!! $qrCodeSvg !!}
                                </div>
                            </div>

                            {{-- Current QR Scan Count --}}
                            <div class="mt-4 p-3 rounded-lg bg-green-50 dark:bg-green-900/20">
                                <p class="text-sm text-green-700 dark:text-green-400">
                                    <flux:icon name="qr-code" class="w-4 h-4 inline mr-1" />
                                    {{ number_format($qrScans) }} QR {{ Str::plural('scan', $qrScans) }} so far
                                </p>
                            </div>

                            {{-- Info Text --}}
                            <flux:text class="mt-4 text-xs">
                                QR code scans are tracked separately from regular clicks
                            </flux:text>
                        </div>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:justify-center gap-3 px-6 py-4 bg-zinc-50 dark:bg-zinc-800/50">
                        <flux:button
                            href="{{ route('url.qr.download', $urlId) }}"
                            variant="primary"
                            icon="arrow-down-tray"
                        >
                            Download PNG
                        </flux:button>
                        <flux:button wire:click="closeQrModal" variant="ghost">
                            Close
                        </flux:button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Delete Confirmation Modal --}}
    @if ($confirmingDeletion)
        <div
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-labelledby="modal-title"
            role="dialog"
            aria-modal="true"
        >
            <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                {{-- Background overlay --}}
                <div
                    class="fixed inset-0 bg-zinc-900/75 transition-opacity"
                    wire:click="cancelDelete"
                ></div>

                {{-- Modal panel --}}
                <div class="relative inline-block transform overflow-hidden rounded-xl bg-white dark:bg-zinc-900 text-left align-bottom shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg sm:align-middle">
                    <div class="px-6 py-6">
                        <div class="flex items-start gap-4">
                            <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-red-100 dark:bg-red-900/30">
                                <flux:icon name="exclamation-triangle" class="h-6 w-6 text-red-600 dark:text-red-400" />
                            </div>
                            <div class="flex-1">
                                <flux:heading size="lg">Delete URL</flux:heading>
                                <flux:text class="mt-2">
                                    Are you sure you want to delete this URL? This will permanently remove the URL and all associated click analytics. This action cannot be undone.
                                </flux:text>
                                <div class="mt-3 p-3 rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                    <p class="text-sm font-mono text-zinc-600 dark:text-zinc-300 break-all">
                                        {{ $this->getFullUrl() }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 px-6 py-4 bg-zinc-50 dark:bg-zinc-800/50">
                        <flux:button wire:click="cancelDelete" variant="ghost">
                            Cancel
                        </flux:button>
                        <flux:button wire:click="deleteUrl" variant="danger">
                            Delete URL
                        </flux:button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
