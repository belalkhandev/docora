import assert from "node:assert/strict";
import { describe, it } from "node:test";
import { bestMatchFirst, searchIn } from "../../src/lib/search.ts";

const names = ["A Zeta", "Zeta scan", "Beta", "Zeta"];
const byName = (name: string) => [name];

describe("search on the screen", () => {
  it("puts an exact name first, then names that start with the words, then the rest", () => {
    assert.deepEqual(searchIn(names, " zeta ", byName), ["Zeta", "Zeta scan", "A Zeta"]);
  });

  it("keeps the list and its order when nothing is typed", () => {
    assert.deepEqual(searchIn(names, "  ", byName), names);
  });

  it("counts the best of several values", () => {
    const people = [
      { name: "Karim 017", phone: "0181" },
      { name: "Rahim", phone: "017" },
    ];
    assert.deepEqual(
      searchIn(people, "017", (person) => [person.name, person.phone]).map((person) => person.name),
      ["Rahim", "Karim 017"],
    );
  });

  it("can keep what does not match at the end", () => {
    assert.deepEqual(bestMatchFirst(names, "zeta", byName), ["Zeta", "Zeta scan", "A Zeta", "Beta"]);
  });
});
