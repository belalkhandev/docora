@php
    $voiceOptions = collect($voices)->mapWithKeys(fn ($style, $voice) => [$voice => "{$voice} · {$style}"])->all();
    $field = 'w-full rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20';
@endphp

<x-admin.layout title="AI assistant">
    @if (session('status'))
        <p role="status" class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-700">{{ session('status') }}</p>
    @endif

    @unless ($configured)
        <p role="alert" class="mt-4 flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <x-lucide-triangle-alert class="mt-0.5 h-4 w-4 shrink-0" />
            <span>No Gemini API key is configured. Add <code class="rounded bg-amber-100 px-1">GEMINI_API_KEY</code> to the server environment; the assistant stays out of sight until then.</span>
        </p>
    @endunless

    <form method="POST" action="{{ route('admin.ai.update') }}" class="mt-6 grid gap-6 lg:grid-cols-[1fr_22rem] lg:items-start">
        @csrf
        @method('PUT')

        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-slate-50/60 p-5">
                <h2 class="font-display text-lg font-bold text-slate-900">Visibility</h2>
                <p class="mt-1 text-sm text-slate-500">What patients see on the public site.</p>
                <div class="mt-4 space-y-3">
                    <x-admin.switch name="enabled" label="Show the assistant on the website" hint="The chat button appears on every public page. Off hides everything." :checked="$values['enabled']" />
                    <x-admin.switch name="text_enabled" label="Text chat" hint="Patients type their problem or search and get doctor cards." :checked="$values['text_enabled']" />
                    <x-admin.switch name="voice_enabled" label="Voice conversation (Gemini Live)" hint="Adds a microphone button for a spoken conversation. Needs microphone permission in the browser." :checked="$values['voice_enabled']" />
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-slate-50/60 p-5">
                <h2 class="font-display text-lg font-bold text-slate-900">Voice</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-form.dropdown name="voice" label="Gemini voice" :options="$voiceOptions" :value="$values['voice']" searchable />
                    <x-form.input name="assistant_name" label="Assistant name" :value="$values['assistant_name']" />
                </div>
                <p class="mt-3 text-xs text-slate-500">The voice is applied the next time a patient starts a voice conversation.</p>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-slate-50/60 p-5">
                <h2 class="font-display text-lg font-bold text-slate-900">Models</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-form.input name="text_model" label="Text model" :value="$values['text_model']" />
                    <x-form.input name="live_model" label="Live (voice) model" :value="$values['live_model']" />
                </div>
                <div class="mt-4 max-w-40">
                    <x-form.input name="max_results" type="number" min="1" max="6" label="Doctors per answer" :value="$values['max_results']" />
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-slate-50/60 p-5">
                <h2 class="font-display text-lg font-bold text-slate-900">Welcome message</h2>
                <div class="mt-4 space-y-4">
                    <div class="space-y-1.5">
                        <label for="greeting_bn" class="block text-sm font-medium text-slate-700">বাংলা</label>
                        <textarea id="greeting_bn" name="greeting_bn" rows="3" class="{{ $field }} py-2 leading-6">{{ old('greeting_bn', $values['greeting_bn']) }}</textarea>
                        @error('greeting_bn')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="space-y-1.5">
                        <label for="greeting_en" class="block text-sm font-medium text-slate-700">English</label>
                        <textarea id="greeting_en" name="greeting_en" rows="3" class="{{ $field }} py-2 leading-6">{{ old('greeting_en', $values['greeting_en']) }}</textarea>
                        @error('greeting_en')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <div class="flex justify-end"><x-ui.button type="submit" class="h-11 px-6">Save settings</x-ui.button></div>
        </div>

        <aside class="space-y-4 lg:sticky lg:top-24">
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-display text-base font-bold text-slate-900">Status</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    <li class="flex items-center justify-between"><span class="text-slate-600">Gemini API key</span><span class="{{ $configured ? 'text-emerald-700' : 'text-rose-600' }} font-semibold">{{ $configured ? 'Configured' : 'Missing' }}</span></li>
                    <li class="flex items-center justify-between"><span class="text-slate-600">Website</span><span class="font-semibold text-slate-900">{{ $values['enabled'] ? 'Visible' : 'Hidden' }}</span></li>
                    <li class="flex items-center justify-between"><span class="text-slate-600">Text / Voice</span><span class="font-semibold text-slate-900">{{ $values['text_enabled'] ? 'On' : 'Off' }} / {{ $values['voice_enabled'] ? 'On' : 'Off' }}</span></li>
                </ul>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-display text-base font-bold text-slate-900">Assistant tools</h2>
                <p class="mt-1 text-xs text-slate-500">The model finds doctors only through these tools. They also power the MCP endpoint.</p>
                <ul class="mt-3 space-y-2.5">
                    @foreach ($tools as $tool)
                        <li>
                            <p class="font-mono text-xs font-semibold text-brand-700">{{ $tool['name'] }}</p>
                            <p class="text-xs leading-5 text-slate-500">{{ $tool['description'] }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-display text-base font-bold text-slate-900">Endpoints</h2>
                <dl class="mt-3 space-y-2 text-xs">
                    <div><dt class="text-slate-500">MCP server (JSON-RPC)</dt><dd class="break-all font-mono text-slate-800">{{ url('/api/v1/assistant/mcp') }}</dd></div>
                    <div><dt class="text-slate-500">Chat</dt><dd class="break-all font-mono text-slate-800">{{ url('/api/v1/assistant/chat') }}</dd></div>
                    <div><dt class="text-slate-500">Tool list</dt><dd class="break-all font-mono text-slate-800">{{ url('/api/v1/assistant/tools') }}</dd></div>
                </dl>
            </section>
        </aside>
    </form>
</x-admin.layout>
