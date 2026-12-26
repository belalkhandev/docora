{{-- What every waiting room screen shares: numbers in the reader's language, the clock and the chime. --}}
<script>
    function screenBase(strings) {
        return {
            strings,
            online: true,
            sound: false,
            clock: '',
            audio: null,
            number(value) {
                return String(value).replace(/\d+/g, (digits) => new Intl.NumberFormat(strings.locale, { useGrouping: false }).format(digits));
            },
            tick() {
                this.clock = new Date().toLocaleTimeString(strings.locale, { hour: 'numeric', minute: '2-digit' });
            },
            enableSound() {
                this.audio = new (window.AudioContext || window.webkitAudioContext)();
                this.sound = true;
                this.chime();
            },
            chime() {
                if (!this.audio) return;
                [0, 0.35].forEach((offset, index) => {
                    const osc = this.audio.createOscillator();
                    const gain = this.audio.createGain();
                    const at = this.audio.currentTime + offset;
                    osc.frequency.value = index === 0 ? 880 : 660;
                    gain.gain.setValueAtTime(0.0001, at);
                    gain.gain.exponentialRampToValueAtTime(0.4, at + 0.03);
                    gain.gain.exponentialRampToValueAtTime(0.0001, at + 0.6);
                    osc.connect(gain).connect(this.audio.destination);
                    osc.start(at);
                    osc.stop(at + 0.65);
                });
            },
        };
    }
</script>
