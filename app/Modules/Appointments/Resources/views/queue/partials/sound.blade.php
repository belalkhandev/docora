{{-- Turns on the sound, which a browser allows only after a click, and picks the voice. Each screen remembers its voice. --}}
<select
    aria-label="{{ $q('voice') }}"
    :value="voice"
    @change="chooseVoice($event.target.value)"
    class="h-10 rounded-full border border-white/20 bg-slate-950 pl-4 pr-9 text-sm font-medium text-slate-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
>
    @foreach (['bn', 'en', 'both', 'off'] as $voice)
        <option value="{{ $voice }}">{{ $q("voice_$voice") }}</option>
    @endforeach
</select>
<button
    type="button"
    x-show="!sound"
    @click="enableSound()"
    class="rounded-full border border-white/20 px-4 py-2 text-sm font-medium text-slate-200 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
>{{ $q('sound_on') }}</button>
