const LIVE_ENDPOINT = 'wss://generativelanguage.googleapis.com/ws/google.ai.generativelanguage.v1alpha.GenerativeService.BidiGenerateContentConstrained';
const INPUT_RATE = 16000;
const OUTPUT_RATE = 24000;

const WORKLET = `
class Capture extends AudioWorkletProcessor {
    process(inputs) {
        const channel = inputs[0] && inputs[0][0];
        if (channel) { this.port.postMessage(channel.slice(0)); }
        return true;
    }
}
registerProcessor('capture', Capture);
`;

function toBase64(bytes) {
    let binary = '';
    const chunk = 0x8000;

    for (let i = 0; i < bytes.length; i += chunk) {
        binary += String.fromCharCode.apply(null, bytes.subarray(i, i + chunk));
    }

    return btoa(binary);
}

function fromBase64(data) {
    const binary = atob(data);
    const bytes = new Uint8Array(binary.length);

    for (let i = 0; i < binary.length; i++) {
        bytes[i] = binary.charCodeAt(i);
    }

    return bytes;
}

function rms(samples) {
    let sum = 0;

    for (let i = 0; i < samples.length; i++) {
        sum += samples[i] * samples[i];
    }

    return Math.sqrt(sum / Math.max(1, samples.length));
}

/**
 * Talks to Gemini Live straight from the browser using a short-lived token minted by the server.
 * Tool calls the model makes are executed on our server, so doctor data never leaves our rules.
 */
export class LiveVoice {
    constructor(options) {
        this.o = options;
        this.socket = null;
        this.micContext = null;
        this.playContext = null;
        this.stream = null;
        this.sources = new Set();
        this.nextStart = 0;
        this.current = 'idle';
        this.talking = false;
        this.lastLoud = 0;
        this.stoppedAt = 0;
        this.ready = false;
        this.closed = false;
        this.heard = '';
        this.said = '';
    }

    async start() {
        const session = await this.o.post(this.o.liveUrl, { locale: this.o.locale });

        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            this.o.onError('insecure');

            return;
        }

        try {
            this.stream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true } });
        } catch (error) {
            this.o.onError(error?.name === 'NotFoundError' || error?.name === 'OverconstrainedError' ? 'nomic' : 'mic');

            return;
        }

        this.playContext = new AudioContext({ sampleRate: OUTPUT_RATE });
        await this.playContext.resume();

        this.socket = new WebSocket(`${LIVE_ENDPOINT}?access_token=${encodeURIComponent(session.token)}`);
        this.socket.onopen = () => this.send({
            setup: {
                model: `models/${session.model}`,
                generationConfig: {
                    responseModalities: ['AUDIO'],
                    speechConfig: { voiceConfig: { prebuiltVoiceConfig: { voiceName: session.voice } } },
                },
                systemInstruction: { parts: [{ text: session.system_instruction }] },
                tools: [{ functionDeclarations: session.tools }],
                realtimeInputConfig: {
                    automaticActivityDetection: {
                        startOfSpeechSensitivity: 'START_SENSITIVITY_HIGH',
                        endOfSpeechSensitivity: 'END_SENSITIVITY_HIGH',
                        prefixPaddingMs: 100,
                        silenceDurationMs: 400,
                    },
                },
                inputAudioTranscription: {},
                outputAudioTranscription: {},
            },
        });
        this.queue = Promise.resolve();
        this.socket.onmessage = (event) => {
            // Frames can arrive as Blobs (async to decode): chain them so audio and events keep their order.
            this.queue = this.queue
                .then(async () => this.receive(JSON.parse(typeof event.data === 'string' ? event.data : await event.data.text())))
                .catch(() => {});
        };
        this.socket.onerror = () => !this.closed && this.o.onError('connection');
        this.socket.onclose = () => !this.closed && (this.ready ? this.o.onEnd() : this.o.onError('connection'));
    }

    stop() {
        this.closed = true;
        this.flush();
        this.clearPlayback();

        try {
            this.socket?.close();
        } catch {
            // Already closed.
        }

        this.stream?.getTracks().forEach((track) => track.stop());
        this.micContext?.close().catch(() => {});
        this.playContext?.close().catch(() => {});
        this.socket = this.stream = this.micContext = this.playContext = null;
    }

    send(message) {
        if (this.socket?.readyState === WebSocket.OPEN) {
            this.socket.send(JSON.stringify(message));
        }
    }

    setState(state) {
        this.current = state;
        this.o.onState(state);
    }

    /** The patient just went quiet: show "thinking" instead of "listening" while the reply is on its way. */
    watchSpeech(level) {
        const now = performance.now();

        if (this.current === 'speaking') {
            this.talking = false;

            return;
        }

        if (level > 0.12) {
            this.talking = true;
            this.lastLoud = now;

            if (this.current === 'thinking') {
                this.setState('listening');
            }
        } else if (this.talking && now - this.lastLoud > 600) {
            this.talking = false;
            this.stoppedAt = now;
            this.setState('thinking');
        }
    }

    async receive(message) {
        if (message.setupComplete) {
            this.ready = true;
            await this.startMic();
            this.setState('listening');
            this.send({ realtimeInput: { text: 'Greet the patient in one short sentence and ask how you can help find a doctor.' } });

            return;
        }

        if (message.toolCall) {
            this.setState('thinking');
            await this.runTools(message.toolCall.functionCalls ?? []);

            return;
        }

        const content = message.serverContent;

        if (!content) {
            return;
        }

        if (content.interrupted) {
            this.clearPlayback();
        }

        if (content.inputTranscription?.text) {
            this.heard += content.inputTranscription.text;
        }

        if (content.outputTranscription?.text) {
            this.said += content.outputTranscription.text;
        }

        for (const part of content.modelTurn?.parts ?? []) {
            if (part.inlineData?.data) {
                if (this.stoppedAt) {
                    console.debug(`[assistant] first audio ${Math.round(performance.now() - this.stoppedAt)} ms after you stopped talking`);
                    this.stoppedAt = 0;
                }

                this.play(fromBase64(part.inlineData.data));
            }
        }

        if (content.turnComplete || content.interrupted) {
            this.flush();
        }
    }

    flush() {
        if (this.heard.trim() !== '') {
            this.o.onTranscript('user', this.heard.trim());
        }

        if (this.said.trim() !== '') {
            this.o.onTranscript('assistant', this.said.trim());
        }

        this.heard = this.said = '';
    }

    async runTools(calls) {
        const responses = [];

        for (const call of calls) {
            let result;

            try {
                const data = await this.o.post(this.o.toolUrl, { name: call.name, arguments: call.args ?? {}, locale: this.o.locale });
                this.flush();
                this.o.onResult(data);
                result = data.result;
            } catch {
                result = { error: 'tool_failed', message: 'The lookup failed. Tell the patient and offer to try again.' };
            }

            responses.push({ id: call.id, name: call.name, response: { result } });
        }

        this.send({ toolResponse: { functionResponses: responses } });
    }

    async startMic() {
        this.micContext = new AudioContext();
        const blob = new Blob([WORKLET], { type: 'application/javascript' });
        await this.micContext.audioWorklet.addModule(URL.createObjectURL(blob));

        const source = this.micContext.createMediaStreamSource(this.stream);
        const node = new AudioWorkletNode(this.micContext, 'capture');
        const ratio = this.micContext.sampleRate / INPUT_RATE;

        node.port.onmessage = ({ data }) => {
            if (this.closed) {
                return;
            }

            const level = Math.min(1, rms(data) * 6);
            this.o.onLevel(level);
            this.watchSpeech(level);
            const length = Math.floor(data.length / ratio);
            const pcm = new Int16Array(length);

            for (let i = 0; i < length; i++) {
                const sample = Math.max(-1, Math.min(1, data[Math.floor(i * ratio)]));
                pcm[i] = sample < 0 ? sample * 0x8000 : sample * 0x7fff;
            }

            this.send({ realtimeInput: { audio: { data: toBase64(new Uint8Array(pcm.buffer)), mimeType: `audio/pcm;rate=${INPUT_RATE}` } } });
        };

        source.connect(node);
    }

    play(bytes) {
        if (!this.playContext || this.closed) {
            return;
        }

        const samples = new Int16Array(bytes.buffer, bytes.byteOffset, Math.floor(bytes.byteLength / 2));
        const buffer = this.playContext.createBuffer(1, samples.length, OUTPUT_RATE);
        const channel = buffer.getChannelData(0);

        for (let i = 0; i < samples.length; i++) {
            channel[i] = samples[i] / 0x8000;
        }

        const source = this.playContext.createBufferSource();
        source.buffer = buffer;
        source.connect(this.playContext.destination);
        this.nextStart = Math.max(this.nextStart, this.playContext.currentTime);
        source.start(this.nextStart);
        this.nextStart += buffer.duration;
        this.sources.add(source);
        this.setState('speaking');
        this.o.onLevel(Math.min(1, rms(channel) * 5));

        source.onended = () => {
            this.sources.delete(source);

            if (this.sources.size === 0 && !this.closed) {
                this.setState('listening');
                this.o.onLevel(0);
            }
        };
    }

    clearPlayback() {
        this.sources.forEach((source) => {
            try {
                source.stop();
            } catch {
                // Already finished.
            }
        });
        this.sources.clear();
        this.nextStart = 0;
    }
}
