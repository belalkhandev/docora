const PAUSE = 0.6;
const LANGUAGES = { bn: ['bn', 'bn'], en: ['en', 'en'], both: ['bn', 'en'], off: [] };

export const VOICES = Object.keys(LANGUAGES);

/** The recordings that say one serial, such as 6, 105 or R-2. Null for a serial that has none. */
export function serialClips(label) {
    const [, report, digits] = /^(R-)?(\d{1,3})$/.exec(String(label)) ?? [];
    const number = Number(digits);
    if (!number) return null;

    const hundreds = number - (number % 100);
    const parts = [hundreds, number % 100].filter((part) => part > 0).map(String);

    return [report ? 'report' : 'serial', ...parts, 'come-in'];
}

/** Calls serials aloud on a waiting room screen, one after another: a chime, then the serial twice. */
export class SerialVoice {
    constructor(context, voice, load = loadClip) {
        this.context = context;
        this.voice = voice;
        this.load = load;
        this.clips = new Map();
        this.line = Promise.resolve();
    }

    /** Ends when the call has been heard. A recording that is missing leaves only the chime. */
    call(label) {
        this.line = this.line.then(() => this.play(label)).catch(() => {});

        return this.line;
    }

    async play(label) {
        await this.context.resume();
        const names = serialClips(label) ?? [];
        const spoken = names.length === 0 ? [] : await Promise.all(
            LANGUAGES[this.voice].map((language) => Promise.all(names.map((name) => this.clip(`${language}/${name}`)))),
        ).catch(() => []);

        let at = this.chime(this.context.currentTime);
        for (const clips of spoken) {
            for (const clip of clips) {
                this.start(clip, at);
                at += clip.duration;
            }
            at += PAUSE;
        }

        await new Promise((done) => setTimeout(done, (at - this.context.currentTime) * 1000));
    }

    /** Recordings stay in memory, so a screen that loses its internet still speaks the ones it has used. */
    clip(path) {
        if (!this.clips.has(path)) {
            const clip = this.load(path).then((bytes) => this.context.decodeAudioData(bytes));
            clip.catch(() => this.clips.delete(path));
            this.clips.set(path, clip);
        }

        return this.clips.get(path);
    }

    start(clip, at) {
        const source = this.context.createBufferSource();
        source.buffer = clip;
        source.connect(this.context.destination);
        source.start(at);
    }

    chime(from) {
        [880, 660].forEach((frequency, index) => {
            const osc = this.context.createOscillator();
            const gain = this.context.createGain();
            const at = from + index * 0.35;
            osc.frequency.value = frequency;
            gain.gain.setValueAtTime(0.0001, at);
            gain.gain.exponentialRampToValueAtTime(0.4, at + 0.03);
            gain.gain.exponentialRampToValueAtTime(0.0001, at + 0.6);
            osc.connect(gain).connect(this.context.destination);
            osc.start(at);
            osc.stop(at + 0.65);
        });

        return from + 1.1;
    }
}

async function loadClip(path) {
    const response = await fetch(`/voice/${path}.mp3`);
    if (!response.ok) throw new Error(`No recording ${path}`);

    return response.arrayBuffer();
}
