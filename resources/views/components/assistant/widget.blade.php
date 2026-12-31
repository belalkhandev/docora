@inject('assistantSettings', 'App\Modules\Ai\Assistant\AiSettings')

@if ($assistantSettings->enabled() && $assistantSettings->configured())
    @php
        $locale = app()->getLocale();
        $public = $assistantSettings->publicConfig($locale);
        $config = [
            ...$public,
            'locale' => $locale,
            'endpoints' => [
                'chat' => url('/api/v1/assistant/chat'),
                'tool' => url('/api/v1/assistant/tools/call'),
                'live' => url('/api/v1/assistant/live-token'),
                'loginSend' => url('/api/v1/assistant/login/send'),
                'loginVerify' => url('/api/v1/assistant/login/verify'),
            ],
            'text_ui' => ui('assistant'),
            'authenticated' => \App\Modules\Ai\Http\Middleware\RequireAssistantLogin::allows(request()),
        ];
    @endphp

    <div x-data="assistantWidget(@js($config))" x-cloak @assistant-open.window="show($event.detail?.voice ?? false)" @keydown.escape.window="open && close()" class="print:hidden">
        <button type="button" x-show="!open" @click="show()" class="ask-ai-button fixed bottom-5 right-5 z-[60] flex h-14 items-center gap-2.5 rounded-full bg-brand-600 pl-4 pr-5 text-sm font-semibold text-white shadow-xl shadow-brand-900/25 transition-all hover:-translate-y-0.5 hover:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600" aria-label="{{ ui('assistant.launcher') }}">
            <span class="relative flex h-7 w-7 items-center justify-center rounded-full bg-white/15">
                <x-lucide-sparkles class="h-4 w-4" />
                <span class="absolute -right-0.5 -top-0.5 h-2.5 w-2.5 rounded-full border-2 border-brand-600 bg-emerald-400"></span>
            </span>
            {{ ui('assistant.launcher') }}
        </button>

        <section x-show="open" x-transition.opacity.duration.150ms role="dialog" aria-label="{{ $public['name'] }}" class="fixed inset-0 z-[70] flex flex-col overflow-hidden bg-white sm:inset-auto sm:bottom-5 sm:right-5 sm:h-[min(42rem,calc(100vh-2.5rem))] sm:w-[26rem] sm:rounded-2xl sm:border sm:border-slate-200 sm:shadow-2xl sm:shadow-brand-900/20">
            <header class="relative flex items-center gap-3 bg-gradient-to-br from-brand-700 to-brand-900 px-4 py-3.5 text-white">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/15 ring-1 ring-white/20"><x-lucide-sparkles class="h-5 w-5" /></span>
                <div class="min-w-0 flex-1">
                    <p class="truncate font-display text-base font-bold leading-tight">{{ $public['name'] }}</p>
                    <p class="flex items-center gap-1.5 truncate text-xs text-brand-100">
                        <span class="h-1.5 w-1.5 shrink-0 rounded-full" :class="voiceState === 'idle' ? 'bg-emerald-400' : 'animate-pulse bg-amber-300'"></span>
                        <span x-text="locked ? @js(ui('assistant.loginTitle')) : statusText"></span>
                    </p>
                </div>
                <button type="button" x-show="!locked" @click="reset()" title="{{ ui('assistant.newChat') }}" aria-label="{{ ui('assistant.newChat') }}" class="flex h-9 w-9 items-center justify-center rounded-full text-white/80 transition-colors hover:bg-white/10 hover:text-white"><x-lucide-rotate-ccw class="h-4 w-4" /></button>
                <button type="button" @click="close()" title="{{ ui('assistant.close') }}" aria-label="{{ ui('assistant.close') }}" class="flex h-9 w-9 items-center justify-center rounded-full text-white/80 transition-colors hover:bg-white/10 hover:text-white"><x-lucide-x class="h-5 w-5" /></button>
            </header>

            <div x-ref="scroller" x-show="!locked" data-lenis-prevent class="thin-scroll flex-1 space-y-4 overflow-y-auto bg-slate-50 px-4 py-4" aria-live="polite">
                <template x-for="message in messages" :key="message.id">
                    <div :class="message.role === 'user' ? 'flex justify-end' : 'flex flex-col items-start gap-2'">
                        <div x-text="message.text" class="max-w-[88%] whitespace-pre-wrap break-words rounded-2xl px-3.5 py-2.5 text-sm leading-6" :class="message.role === 'user' ? 'rounded-br-md bg-brand-600 text-white' : (message.error ? 'rounded-bl-md bg-rose-50 text-rose-700' : 'rounded-bl-md border border-slate-200 bg-white text-slate-800')"></div>

                        <template x-if="message.cards && message.cards.length">
                            <div class="w-full space-y-2">
                                <template x-for="card in message.cards" :key="card.slug">
                                    <article class="flex gap-3 rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                                        <a :href="card.profile_url" @click.prevent="go(card.profile_url)" class="shrink-0" tabindex="-1" aria-hidden="true">
                                            <img x-show="card.photo_url" :src="card.photo_url" :alt="card.name" referrerpolicy="no-referrer" loading="lazy" class="h-16 w-16 rounded-lg bg-brand-50 object-cover object-top">
                                            <span x-show="!card.photo_url" class="flex h-16 w-16 items-center justify-center rounded-lg bg-brand-100 font-display text-lg font-bold text-brand-800" x-text="initials(card.name)"></span>
                                        </a>
                                        <div class="min-w-0 flex-1">
                                            <a :href="card.profile_url" @click.prevent="go(card.profile_url)" class="block truncate font-display text-sm font-bold text-slate-900 hover:text-brand-700" x-text="card.name"></a>
                                            <p class="truncate text-xs font-semibold text-brand-700" x-text="card.specialty"></p>
                                            <p class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-slate-500">
                                                <span x-show="card.rating !== null" class="inline-flex items-center gap-0.5 font-semibold text-slate-700"><x-lucide-star class="h-3 w-3 fill-accent-500 text-accent-500" /><span x-text="num(card.rating, 1)"></span></span>
                                                <span x-show="card.fee" x-text="card.fee"></span>
                                                <span x-show="card.distance_km !== null" x-text="num(card.distance_km, 1) + ' km'"></span>
                                            </p>
                                            <p x-show="card.areas && card.areas.length" class="truncate text-xs text-slate-500" x-text="(card.areas || []).join(' · ')"></p>
                                            <p x-show="card.visiting_hours && card.visiting_hours.length" class="truncate text-xs text-slate-500" x-text="(card.visiting_hours || [])[0]"></p>
                                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                                <button type="button" @click="go(card.profile_url)" class="inline-flex h-8 items-center rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition-colors hover:border-brand-600 hover:text-brand-700">{{ ui('assistant.viewProfile') }}</button>
                                                <button type="button" x-show="card.booking_url" @click="go(card.booking_url)" class="inline-flex h-8 items-center rounded-md bg-brand-600 px-3 text-xs font-semibold text-white transition-colors hover:bg-brand-700">{{ ui('assistant.book') }}</button>
                                                <a x-show="card.call_phone" :href="'tel:' + (card.call_phone || '').replace(/\s+/g, '')" class="inline-flex h-8 items-center gap-1 rounded-md bg-brand-600 px-3 text-xs font-semibold text-white transition-colors hover:bg-brand-700"><x-lucide-phone class="h-3.5 w-3.5" />{{ ui('doctorSite.chambers.call') }}</a>
                                                <span x-show="!card.booking_url && !card.call_phone" class="text-[0.7rem] text-slate-400">{{ ui('assistant.notAccepting') }}</span>
                                            </div>
                                        </div>
                                    </article>
                                </template>
                            </div>
                        </template>
                    </div>
                </template>

                <div x-show="busy" class="flex items-center gap-1.5 rounded-2xl rounded-bl-md border border-slate-200 bg-white px-4 py-3 w-fit" aria-label="{{ ui('assistant.thinking') }}">
                    <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-slate-400 [animation-delay:-0.3s]"></span>
                    <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-slate-400 [animation-delay:-0.15s]"></span>
                    <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-slate-400"></span>
                </div>

                <div x-show="messages.length <= 1 && !busy && textOn && !locked" class="flex flex-wrap gap-2 pt-1">
                    @foreach (ui('assistant.suggestions') as $suggestion)
                        <button type="button" @click="send(@js($suggestion))" class="rounded-full border border-brand-200 bg-white px-3 py-1.5 text-left text-xs font-medium text-brand-700 transition-colors hover:border-brand-600 hover:bg-brand-50">{{ $suggestion }}</button>
                    @endforeach
                    <button type="button" @click="shareLocation()" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 transition-colors hover:border-brand-600 hover:text-brand-700"><x-lucide-map-pin class="h-3.5 w-3.5" />{{ ui('assistant.useLocation') }}</button>
                </div>
            </div>

            <div x-show="voiceState !== 'idle'" x-cloak class="border-t border-slate-200 bg-white px-4 py-5 text-center">
                <button type="button" @click="stopVoice()" class="group relative mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-brand-600 text-white shadow-lg shadow-brand-900/25 transition-transform focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600" :style="`transform: scale(${1 + level * 0.35})`" aria-label="{{ ui('assistant.endVoice') }}">
                    <span class="absolute inset-0 rounded-full bg-brand-500/30" :class="voiceState === 'speaking' ? 'animate-ping' : ''"></span>
                    <x-lucide-mic x-show="voiceState !== 'speaking'" class="relative h-8 w-8" />
                    <x-lucide-audio-lines x-show="voiceState === 'speaking'" class="relative h-8 w-8" />
                </button>
                <p class="mt-3 text-sm font-semibold text-slate-900" x-text="statusText"></p>
                <p class="text-xs text-slate-500">{{ ui('assistant.tapToStop') }}</p>
            </div>

            <div x-show="locked" x-cloak class="flex flex-1 flex-col justify-center overflow-y-auto bg-white px-6 py-8">
                <div class="text-center">
                    <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-brand-50 text-brand-700"><x-lucide-lock class="h-5 w-5" /></span>
                    <p class="mt-3 font-display text-base font-bold text-slate-900">{{ ui('assistant.loginTitle') }}</p>
                    <p class="mt-1.5 text-sm leading-6 text-slate-600" x-text="step === 'phone' ? @js(ui('assistant.loginText')) : @js(ui('assistant.codeText')) + ' ' + phone"></p>
                </div>

                <form x-show="step === 'phone'" @submit.prevent="sendCode()" class="mt-4 space-y-3">
                    <input x-model="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="20" placeholder="{{ ui('assistant.phonePlaceholder') }}" aria-label="{{ ui('assistant.phoneLabel') }}" class="h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                    <button type="submit" :disabled="loginBusy || phone.trim() === ''" class="flex h-11 w-full items-center justify-center rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white transition-colors hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">{{ ui('assistant.sendCode') }}</button>
                </form>

                <form x-show="step === 'code'" @submit.prevent="verifyCode()" class="mt-4 space-y-3">
                    <div x-ref="otp" class="flex items-center justify-center gap-1.5" role="group" aria-label="{{ ui('assistant.codeLabel') }}" @paste="boxPaste($event)">
                        <template x-for="i in 6" :key="i">
                            <div class="flex items-center gap-1.5">
                                <input type="text" inputmode="numeric" maxlength="6" :autocomplete="i === 1 ? 'one-time-code' : 'off'" :value="digits[i - 1]" :aria-label="'{{ ui('assistant.codeLabel') }} ' + i" @input="boxInput(i - 1, $event)" @keydown="boxKey(i - 1, $event)" @focus="$event.target.select()" class="h-12 w-10 rounded-xl border border-slate-300 bg-white text-center text-lg font-bold text-slate-900 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                                <span x-show="i % 2 === 0 && i < 6" class="h-1.5 w-1.5 rounded-full bg-slate-400" aria-hidden="true"></span>
                            </div>
                        </template>
                    </div>
                    <button type="submit" :disabled="loginBusy || digits.join('').length < 6" class="flex h-11 w-full items-center justify-center rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white transition-colors hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">{{ ui('assistant.verify') }}</button>
                    <div class="flex items-center justify-between text-xs">
                        <button type="button" @click="changeNumber()" class="font-semibold text-brand-700 hover:underline">{{ ui('assistant.changeNumber') }}</button>
                        <button type="button" @click="sendCode()" :disabled="resendIn > 0 || loginBusy" class="font-semibold text-brand-700 hover:underline disabled:cursor-not-allowed disabled:text-slate-400 disabled:no-underline"><span x-show="resendIn === 0">{{ ui('assistant.resend') }}</span><span x-show="resendIn > 0" x-text="@js(ui('assistant.resendIn')) + ' ' + resendIn + 's'"></span></button>
                    </div>
                </form>

                <p x-show="loginError" x-text="loginError" class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-xs leading-5 text-rose-700" role="alert"></p>
            </div>

            <form x-show="voiceState === 'idle' && !locked" @submit.prevent="send()" class="border-t border-slate-200 bg-white p-3">
                <div class="flex items-end gap-2">
                    <textarea x-model="draft" x-ref="input" x-show="textOn" @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); send(); }" @input="grow($event.target)" rows="1" maxlength="2000" placeholder="{{ ui('assistant.placeholder') }}" class="max-h-28 min-h-[2.75rem] flex-1 resize-none rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm leading-6 text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20"></textarea>
                    <button type="button" x-show="voiceOn" @click="startVoice()" :class="textOn ? 'h-11 w-11 shrink-0 rounded-xl' : 'h-12 flex-1 rounded-xl gap-2'" class="flex items-center justify-center border border-brand-200 bg-brand-50 font-semibold text-brand-700 transition-colors hover:border-brand-600 hover:bg-brand-100" title="{{ ui('assistant.speak') }}" aria-label="{{ ui('assistant.speak') }}">
                        <x-lucide-mic class="h-5 w-5" /><span x-show="!textOn" class="text-sm">{{ ui('assistant.speak') }}</span>
                    </button>
                    <button type="submit" x-show="textOn" :disabled="busy || draft.trim() === ''" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white transition-colors hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-40" aria-label="{{ ui('assistant.send') }}"><x-lucide-send-horizontal class="h-5 w-5" /></button>
                </div>
                <p class="mt-2 text-center text-[0.68rem] leading-4 text-slate-400">{{ ui('assistant.disclaimer') }}</p>
            </form>
        </section>
    </div>
@endif
