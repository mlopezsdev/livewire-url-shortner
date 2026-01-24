@props([
    'sidebar' => false,
])

@if($sidebar)
    <flux:sidebar.brand name="Sniplink" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center rounded-md bg-accent-content text-accent-foreground">
            <flux:icon name="link" class="size-5 text-white dark:text-black" />
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand name="Sniplink" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center rounded-md bg-accent-content text-accent-foreground">
            <flux:icon name="link" class="size-5 text-white dark:text-black" />
        </x-slot>
    </flux:brand>
@endif
