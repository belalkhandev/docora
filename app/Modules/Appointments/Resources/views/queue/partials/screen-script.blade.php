{{-- What every waiting room screen shares: numbers in the reader's language, the clock, the chime and the voice. --}}
<script>
    function screenBase(strings) {
        const VOICE_KEY = 'docora-screen-voice';
        const saved = localStorage.getItem(VOICE_KEY);
        let speaker = null;

        return {
            strings,
            online: true,
            sound: false,
            clock: '',
            voice: SERIAL_VOICES.includes(saved) ? saved : strings.locale.slice(0, 2),
            number(value) {
                return String(value).replace(/\d+/g, (digits) => new Intl.NumberFormat(strings.locale, { useGrouping: false }).format(digits));
            },
            tick() {
                this.clock = new Date().toLocaleTimeString(strings.locale, { hour: 'numeric', minute: '2-digit' });
            },
            enableSound() {
                speaker = new SerialVoice(new (window.AudioContext || window.webkitAudioContext)(), this.voice);
                this.sound = true;
                speaker.chime(speaker.context.currentTime);
            },
            say(serial) {
                return speaker?.call(serial);
            },
            chooseVoice(voice) {
                this.voice = voice;
                localStorage.setItem(VOICE_KEY, voice);
                if (speaker) speaker.voice = voice;
            },
        };
    }
</script>
