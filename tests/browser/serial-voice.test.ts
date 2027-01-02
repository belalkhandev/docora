import assert from "node:assert/strict";
import { describe, it } from "node:test";
// @ts-expect-error A plain script of the public pages, without types.
import { SerialVoice, serialClips } from "../../resources/js/serial-voice.js";

const LENGTH = 0.01;

/** An audio device that notes what is played and when. */
function device() {
  const heard: { clip: string; at: number }[] = [];
  const started = performance.now();
  const param = { setValueAtTime() {}, exponentialRampToValueAtTime() {} };
  const node = () => ({ frequency: {}, gain: param, connect: (next: unknown) => next, start() {}, stop() {} });

  return {
    heard,
    get currentTime() {
      return (performance.now() - started) / 1000;
    },
    destination: {},
    resume: async () => {},
    createOscillator: node,
    createGain: node,
    decodeAudioData: async (clip: string) => ({ clip, duration: LENGTH }),
    createBufferSource() {
      const source = { buffer: { clip: "" }, connect() {}, start: (at: number) => heard.push({ clip: source.buffer.clip, at }) };
      return source;
    },
  };
}

const recordings = async (path: string) => path;

describe("calling a serial aloud", () => {
  it("puts a serial together from its recordings", () => {
    assert.deepEqual(serialClips(6), ["serial", "6", "come-in"]);
    assert.deepEqual(serialClips(100), ["serial", "100", "come-in"]);
    assert.deepEqual(serialClips(105), ["serial", "100", "5", "come-in"]);
    assert.deepEqual(serialClips("R-12"), ["report", "12", "come-in"]);
  });

  it("has no words for what is not a serial it knows", () => {
    for (const label of [0, 1000, "", null, "A-4"]) assert.equal(serialClips(label), null);
  });

  it("says the serial twice in one language, or once in each of two", async () => {
    for (const [voice, languages] of [["bn", ["bn", "bn"]], ["en", ["en", "en"]], ["both", ["bn", "en"]], ["off", []]] as const) {
      const audio = device();
      await new SerialVoice(audio, voice, recordings).call(6);
      assert.deepEqual(audio.heard.map((item) => item.clip), languages.flatMap((language) => [`${language}/serial`, `${language}/6`, `${language}/come-in`]));
    }
  });

  it("finishes one call before the next one starts", async () => {
    const audio = device();
    const voice = new SerialVoice(audio, "en", recordings);
    await Promise.all([voice.call(6), voice.call(7)]);

    const order = audio.heard.map((item) => item.clip);
    assert.ok(order.lastIndexOf("en/6") < order.indexOf("en/7"));
    audio.heard.slice(1).forEach((item, index) => assert.ok(item.at >= audio.heard[index].at + LENGTH - 1e-9));
  });

  it("keeps calling after a recording could not be loaded", async () => {
    const audio = device();
    let online = false;
    const voice = new SerialVoice(audio, "bn", async (path: string) => (online ? path : Promise.reject(new Error("offline"))));
    await voice.call(6);
    assert.equal(audio.heard.length, 0);

    online = true;
    await voice.call(6);
    assert.equal(audio.heard.length, 6);
  });
});
