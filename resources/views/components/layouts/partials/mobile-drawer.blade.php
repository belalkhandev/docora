@props(['items', 'breakpoint' => 'md', 'bookHref' => null, 'bookLabel' => null])

@inject('locales', 'App\Modules\Locale\Services\LocaleService')
@php
    $hideFrom = ['md' => 'md:hidden', 'lg' => 'lg:hidden'][$breakpoint];
    $minWidth = ['md' => 768, 'lg' => 1024][$breakpoint];
    $focus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600';
    $row = "flex min-h-12 w-full items-center justify-between gap-3 py-2 text-left text-base font-semibold text-slate-800 hover:text-brand-700 {$focus}";
    $pill = "flex min-h-11 items-center justify-center gap-2 break-words rounded-md border px-3 py-2 text-center text-sm font-semibold {$focus}";
    $outline = "{$pill} border-slate-300 bg-white text-slate-800 hover:bg-slate-50";
    $current = app()->getLocale();
@endphp

<div x-data="overlay({ minWidth: {{ $minWidth }} })" @drawer-open.window="show($event)" @keydown.escape.window.capture="escape()" @resize.window="resized()" @keydown="trap($event)" class="{{ $hideFrom }}">
    <div x-show="open" x-cloak class="fixed inset-0 z-[75]" role="dialog" aria-modal="true" aria-label="{{ ui('header.menu') }}">
        <div x-show="open" @click="hide()" x-transition:enter="transition-opacity duration-200 ease-out" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition-opacity duration-200 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="absolute inset-0 bg-slate-950/55" aria-hidden="true"></div>

        <div x-show="open" x-ref="panel" x-transition:enter="transition-transform duration-300 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition-transform duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full" class="absolute inset-y-0 right-0 flex w-[min(22rem,88vw)] flex-col bg-paper shadow-2xl">
            <div class="flex h-16 shrink-0 items-center justify-between border-b border-slate-200 pl-5 pr-3">
                <p class="font-display text-lg font-bold text-slate-900">{{ ui('header.menu') }}</p>
                <button x-ref="close" type="button" @click="hide()" aria-label="{{ ui('assistant.close') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-md text-slate-700 transition-colors hover:bg-slate-100 {{ $focus }}">
                    <x-lucide-x class="h-5 w-5" />
                </button>
            </div>

            <div data-lenis-prevent @click="if ($event.target.closest('a')) hide()" class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
                <nav class="px-5">
                    <ul class="divide-y divide-slate-200">
                        @foreach ($items as $item)
                            <li>
                                @if (! empty($item['children']))
                                    <div x-data="{ expanded: false }">
                                        <button type="button" @click="expanded = ! expanded" :aria-expanded="expanded" class="{{ $row }}">
                                            {{ $item['label'] }}
                                            <x-lucide-chevron-down class="h-5 w-5 shrink-0 text-slate-400 transition-transform duration-200" ::class="expanded && 'rotate-180'" />
                                        </button>
                                        <div x-show="expanded" x-cloak x-transition.opacity.duration.150ms class="pb-3">
                                            <ul @class(['grid gap-x-2', 'grid-cols-2' => ($item['columns'] ?? 2) === 2, 'grid-cols-1' => ($item['columns'] ?? 2) === 1])>
                                                @foreach ($item['children'] as $child)
                                                    <li>
                                                        <a href="{{ $child['href'] }}" class="flex min-h-11 items-center gap-2.5 break-words rounded-md px-2 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-700 {{ $focus }}">
                                                            @if (! empty($child['icon']))
                                                                <x-dynamic-component :component="'lucide-'.$child['icon']" class="h-4 w-4 shrink-0 text-brand-600" />
                                                            @endif
                                                            {{ $child['label'] }}
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                            @if (! empty($item['footer']))
                                                <a href="{{ $item['footer']['href'] }}" class="mt-1 flex min-h-11 items-center gap-2 px-2 text-sm font-semibold text-brand-700 hover:text-brand-800 {{ $focus }}">
                                                    {{ $item['footer']['label'] }}
                                                    <x-lucide-arrow-right class="h-4 w-4" />
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <a href="{{ $item['href'] }}" class="{{ $row }}">
                                        {{ $item['label'] }}
                                        <x-lucide-chevron-right class="h-4 w-4 shrink-0 text-slate-400" />
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <div class="mt-2 space-y-5 border-t border-slate-200 px-5 pb-6 pt-5">
                    <div>
                        <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.14em] text-slate-500">
                            <x-lucide-languages class="h-4 w-4" />
                            {{ ui('header.language') }}
                        </p>
                        <div class="mt-3 grid grid-cols-2 gap-3">
                            @foreach (config('docora.locales') as $code => $meta)
                                @if ($code === $current)
                                    <span aria-current="true" lang="{{ $code }}" class="{{ $pill }} border-brand-600 bg-brand-50 text-brand-700">
                                        <x-lucide-check class="h-4 w-4" stroke-width="2.5" />
                                        {{ $meta['name'] }}
                                    </span>
                                @else
                                    <a href="{{ $locales->switchUrl($code) }}" lang="{{ $code }}" rel="nofollow" class="{{ $outline }}">{{ $meta['name'] }}</a>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        @if (session()->has(\App\Modules\Portal\Http\Middleware\EnsurePatientSession::KEY))
                            <a href="{{ url('/patient') }}" class="{{ $outline }}">{{ ui('header.myHealth') }}</a>
                        @else
                            <a href="{{ url('/patient/login') }}" class="{{ $outline }}">{{ ui('header.loginAsPatient') }}</a>
                        @endif
                        @auth
                            <a href="{{ auth()->user()->role->homePath() }}" class="{{ $outline }}">{{ auth()->user()->name }}</a>
                        @else
                            <a href="{{ locale_route('login') }}" class="{{ $outline }}">{{ ui('header.loginAsDoctor') }}</a>
                        @endauth
                    </div>
                </div>
            </div>

            @if ($bookHref)
                <div class="shrink-0 border-t border-slate-200 p-4">
                    <x-ui.button :href="$bookHref" @click="hide()" class="h-12 w-full">{{ $bookLabel }}</x-ui.button>
                </div>
            @endif
        </div>
    </div>
</div>
