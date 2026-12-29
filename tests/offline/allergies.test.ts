import assert from "node:assert/strict";
import { describe, it } from "node:test";
import { withKnownAllergies } from "../../src/lib/prescription/allergies.ts";

const names = (written: string[], known: string[]) => withKnownAllergies(written.map((text) => ({ text, note: "" })), known).map((item) => item.text);

describe("allergies a prescription is checked against", () => {
  it("adds what the patient's record knows, once and without blanks", () => {
    assert.deepEqual(names(["Penicillin"], ["", " penicillin", "Dust", "dust"]), ["Penicillin", "Dust"]);
    assert.deepEqual(names([], [""]), []);
  });

  it("never asks about more than the server takes, and keeps what was written", () => {
    const known = Array.from({ length: 30 }, (_, index) => `Allergy ${index}`);
    const all = names(["Penicillin"], known);
    assert.deepEqual([all.length, all[0]], [30, "Penicillin"]);
  });
});
