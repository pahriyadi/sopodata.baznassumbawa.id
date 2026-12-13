@props([
    'show' => 'open',
    'title' => 'Detail',
    'subtitle' => null,
    'maxWidth' => 'max-w-xl',
])

<template x-teleport="body">
    <div x-show="{{ $show }}" x-cloak @keydown.escape.window="{{ $show }} = null" class="fixed inset-0 z-[999] overflow-hidden" style="display:none;">
        <!-- Backdrop -->
        <div x-show="{{ $show }}"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="{{ $show }} = null"
            class="fixed inset-0 bg-slate-900/55 backdrop-blur-[1px]"></div>

        <!-- Right Panel -->
        <div class="fixed inset-y-0 right-0 flex max-w-full pl-10">
            <div x-show="{{ $show }}"
                x-transition:enter="transform transition ease-out duration-250"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transform transition ease-in duration-200"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="w-screen {{ $maxWidth }} flex flex-col bg-white shadow-2xl border-l border-slate-200">
                <!-- Header -->
                <div class="flex shrink-0 items-start justify-between border-b border-slate-200 bg-slate-50 px-6 py-4">
                    <div class="min-w-0 pr-3">
                        <h3 class="text-sm font-bold text-slate-900 truncate">{{ $title }}</h3>
                        @if ($subtitle)
                            <p class="mt-0.5 text-xs text-slate-500 truncate">{{ $subtitle }}</p>
                        @endif
                        {{ $headerExtra ?? '' }}
                    </div>
                    <button type="button" @click="{{ $show }} = null" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200 hover:text-slate-700">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>

                <!-- Scrollable Body -->
                <div class="flex-1 overflow-y-auto p-6">
                    {{ $slot }}
                </div>

                @isset($footer)
                    <div class="flex shrink-0 items-center justify-between border-t border-slate-200 bg-slate-50 px-6 py-3.5">
                        {{ $footer }}
                    </div>
                @endisset
            </div>
        </div>
    </div>
</template>
