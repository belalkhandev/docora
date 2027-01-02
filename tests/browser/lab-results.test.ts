import assert from "node:assert/strict";
import { describe, it } from "node:test";
import { flagFor, isNumberResult, type ResultRow } from "../../src/lib/lab-results.ts";

const haemoglobin: ResultRow = { kind: "number", low: 13, high: 17, normalText: null, usualReference: "13 - 17" };
const parasite: ResultRow = { kind: "choice", low: null, high: null, normalText: "Not found", usualReference: "Not found" };

describe("the flag of a lab result while it is typed", () => {
  for (const [value, reference, flag] of [
    ["12.5", "13 - 17", "low"],
    ["17", "13 - 17", "normal"],
    ["18", "13 - 17", "high"],
    ["11.5", "11 - 14", "normal"],
    ["11.5", "See note", null],
    ["<5", "13 - 17", "low"],
    [">20", "13 - 17", "high"],
    ["150,000", "< 200,000", "normal"],
    ["", "13 - 17", null],
    ["nine", "13 - 17", null],
  ] as const) {
    it(`marks "${value}" against "${reference}" as ${flag}`, () => assert.equal(flagFor(haemoglobin, value, reference), flag));
  }

  it("does not guess a range when the gender is unknown", () => {
    assert.equal(flagFor({ ...haemoglobin, low: null, high: null, usualReference: "M: 13 - 17, F: 12 - 15" }, "12", "M: 13 - 17, F: 12 - 15"), null);
  });

  it("compares a choice with the normal one, whatever the letters", () => {
    assert.equal(flagFor(parasite, "not found", "Not found"), "normal");
    assert.equal(flagFor(parasite, "Found", "Not found"), "abnormal");
    assert.equal(flagFor({ ...parasite, normalText: null, usualReference: "0 - 5" }, "0-2", "0 - 5"), null);
  });

  it("knows what counts as a number", () => {
    assert.deepEqual(["9.8", "< 5", "1,200", "-1"].map(isNumberResult), [true, true, true, true]);
    assert.deepEqual(["nine", "5 g", ""].map(isNumberResult), [false, false, false]);
  });
});
