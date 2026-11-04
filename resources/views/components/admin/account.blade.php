<div class="relative p-3">
    <button type="button" @click="account = !account" aria-haspopup="dialog" :aria-expanded="account"
            class="flex w-full items-center rounded-lg text-left transition-colors hover:bg-slate-100"
            :class="[collapsed ? 'justify-center py-2' : 'gap-3 px-2 py-2', account && 'bg-slate-100']">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-brand-600 text-xs font-semibold text-white">SA</span>
        <span x-show="!collapsed" class="min-w-0 flex-1">
            <span class="block truncate text-sm font-semibold text-slate-900">Super Admin</span>
            <span class="block truncate text-xs text-slate-500">Platform administrator</span>
        </span>
        <x-lucide-chevrons-up-down x-show="!collapsed" class="h-4 w-4 shrink-0 text-slate-400" />
    </button>

    <div x-show="account" x-cloak x-transition.opacity.duration.150ms>
        <button type="button" aria-label="Close account menu" @click="account = false" class="fixed inset-0 z-40 cursor-default"></button>
        <div role="dialog" aria-label="Account"
             class="absolute bottom-3 left-full z-50 ml-3 flex max-h-[calc(100vh-1.5rem)] w-[22rem] flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl lg:bottom-full lg:left-3 lg:ml-0 lg:mb-2">
            <div class="overflow-y-auto">
                <div class="flex items-start gap-4 bg-slate-50 p-5">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-md bg-brand-600 text-lg font-semibold text-white">SA</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-base font-bold text-slate-900">Super Admin</p>
                        <p class="truncate text-sm text-slate-500">Platform administrator</p>
                        <p class="mt-1 truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                    </div>
                </div>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 border-t border-slate-100 p-4">
                    <div class="min-w-0">
                        <dt class="text-[0.68rem] font-semibold uppercase tracking-wider text-slate-400">Role</dt>
                        <dd class="mt-0.5 truncate text-sm font-medium text-slate-800">Administrator</dd>
                    </div>
                </dl>
                <div class="flex items-center justify-between gap-3 border-t border-slate-100 p-4">
                    <p class="text-[0.68rem] font-semibold uppercase tracking-wider text-slate-400">Appearance</p>
                    <div class="grid grid-cols-2 gap-1 rounded-lg bg-slate-100 p-1">
                        @foreach (['light' => 'sun', 'dark' => 'moon'] as $mode => $icon)
                            <button type="button" @click="setTheme('{{ $mode }}')" :aria-pressed="theme === '{{ $mode }}'" aria-label="{{ $mode }} mode"
                                    class="flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold capitalize transition-colors"
                                    :class="theme === '{{ $mode }}' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-900'">
                                <x-dynamic-component :component="'lucide-'.$icon" class="h-3.5 w-3.5" />
                                {{ $mode }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 bg-slate-50 p-3">
                @csrf
                <button type="submit" class="flex h-10 w-full items-center justify-center gap-2 rounded-md border border-rose-200 bg-white text-sm font-semibold text-rose-600 hover:bg-rose-50">
                    <x-lucide-log-out class="h-4 w-4" />
                    Log out
                </button>
            </form>
        </div>
    </div>
</div>
