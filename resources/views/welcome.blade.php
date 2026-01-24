<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'URL Shortener') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @fluxAppearance
    </head>
    <body class="bg-zinc-50 dark:bg-zinc-950 min-h-screen flex flex-col antialiased">
        {{-- Header --}}
        <header class="w-full border-b border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
                <a href="{{ route('home') }}" class="flex items-center gap-2">
                    <flux:icon name="link" class="w-6 h-6 text-zinc-900 dark:text-white" />
                    <span class="font-semibold text-lg text-zinc-900 dark:text-white">URL Shortener</span>
                </a>

                <nav class="flex items-center gap-3">
                    @auth
                        <flux:button href="{{ route('dashboard') }}" variant="ghost" size="sm">
                            Dashboard
                        </flux:button>
                    @else
                        @if (Route::has('login'))
                            <flux:button href="{{ route('login') }}" variant="ghost" size="sm">
                                Log in
                            </flux:button>
                        @endif
                        @if (Route::has('register'))
                            <flux:button href="{{ route('register') }}" variant="primary" size="sm">
                                Register
                            </flux:button>
                        @endif
                    @endauth
                </nav>
            </div>
        </header>

        {{-- Main Content --}}
        <main class="flex-1 flex items-center justify-center px-4 sm:px-6 py-12">
            <div class="w-full max-w-xl">
                {{-- Hero Section --}}
                <div class="text-center mb-8">
                    <h1 class="text-3xl sm:text-4xl font-bold text-zinc-900 dark:text-white mb-3">
                        Shorten Your Links
                    </h1>
                    <p class="text-zinc-600 dark:text-zinc-400 text-lg">
                        Create short, memorable links in seconds. Track clicks and share anywhere.
                    </p>
                </div>

                {{-- URL Shortener Component --}}
                <livewire:create-short-url />
            </div>
        </main>

        {{-- Footer --}}
        <footer class="border-t border-zinc-200 dark:border-zinc-800 py-6">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center text-sm text-zinc-500 dark:text-zinc-400">
                &copy; {{ date('Y') }} URL Shortener. Built with Laravel.
            </div>
        </footer>

        @fluxScripts
    </body>
</html>
