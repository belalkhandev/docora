import type { Store, TableName, Write } from "../../src/offline/db.ts";

/** What the browser's database does, with a switch for a full disk. */
export class MemoryStore implements Store {
  readonly tables = new Map<string, Map<string | number, string>>();
  full = false;

  async read(names: TableName[]) {
    return Object.fromEntries(names.map((name) => [name, [...(this.tables.get(name) ?? new Map<string | number, string>())].map(([key, value]) => [key, JSON.parse(value)] as [string | number, unknown])]));
  }

  async write(writes: Write[]) {
    if (this.full) throw new DOMException("No room", "QuotaExceededError");
    for (const { table, key, value } of writes) {
      const rows = this.tables.get(table) ?? new Map<string | number, string>();
      this.tables.set(table, rows);
      if (value === undefined) rows.delete(key);
      else rows.set(key, JSON.stringify(value));
    }
  }
}
