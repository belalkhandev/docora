import type { Drug, Json, Rec, Term, Waiting } from "./data.ts";

interface Tables {
  records: Map<string, Rec>;
  outbox: Map<number, Waiting>;
  aliases: Map<string, { id: number; to: string }>;
  meta: Map<string, unknown>;
  /** Medicines in parts of some thousand, so a change to one does not rewrite all. */
  drugs: Map<string, Drug[]>;
  terms: Map<string, Term[]>;
}

export type TableName = keyof Tables;
type Key<T extends TableName> = Tables[T] extends Map<infer K, unknown> ? K : never;
type Value<T extends TableName> = Tables[T] extends Map<unknown, infer V> ? V : never;

export interface Write {
  table: TableName;
  key: string | number;
  /** Left out to delete. */
  value?: unknown;
}

/** Where it is kept: the browser's database, or a plain object in tests. */
export interface Store {
  read(tables: TableName[]): Promise<Partial<Record<TableName, [string | number, unknown][]>>>;
  /** All of it or nothing. */
  write(writes: Write[]): Promise<void>;
}

const LISTS: TableName[] = ["drugs", "terms"];
/** Kept when everything else is erased, so the same browser gets the same code and never gives a number twice. */
const KEPT = ["uid", "rx_number", "patient_number", "bill_number", "next_id", "left"];

/**
 * Everything is held in memory and written through. A change is made in memory in one go, then saved in one step; when
 * the saving fails, memory goes back to how it was. Changes wait for each other.
 */
export class Db {
  private readonly tables: Tables = { records: new Map(), outbox: new Map(), aliases: new Map(), meta: new Map(), drugs: new Map(), terms: new Map() };
  private readonly store: Store;
  private writes: Map<string, Write> | null = null;
  private undo: (() => void)[] = [];
  private queue: Promise<unknown> = Promise.resolve();
  private listsLoaded: Promise<void> | null = null;
  private readonly revisions = new Map<string, number>();
  private readonly indexes = new Map<string, { revision: number; value: unknown }>();

  constructor(store: Store) {
    this.store = store;
  }

  async load(): Promise<void> {
    this.fill(await this.store.read(["records", "outbox", "aliases", "meta"]));
  }

  /** Medicines and suggestions are many and rarely needed, so they are read when first asked for. */
  lists(): Promise<void> {
    this.listsLoaded ??= this.store.read(LISTS).then(
      (saved) => this.fill(saved),
      (error) => {
        this.listsLoaded = null;
        throw error;
      },
    );
    return this.listsLoaded;
  }

  private fill(saved: Partial<Record<TableName, [string | number, unknown][]>>) {
    for (const [name, rows] of Object.entries(saved)) {
      const table = this.tables[name as TableName] as Map<string | number, unknown>;
      for (const [key, value] of rows ?? []) table.set(key, value);
      this.changed(name as TableName, null);
    }
  }

  get<T extends TableName>(table: T, key: Key<T>): Value<T> | undefined {
    return (this.tables[table] as Map<Key<T>, Value<T>>).get(key);
  }

  rows<T extends TableName>(table: T): [Key<T>, Value<T>][] {
    return [...(this.tables[table] as Map<Key<T>, Value<T>>).entries()];
  }

  meta<T = string>(key: string): T | undefined {
    return this.tables.meta.get(key) as T | undefined;
  }

  /** A value worked out from the records of a type, or from a list, and kept until one of them changes. */
  derived<T>(name: string, from: string, make: () => T): T {
    const revision = this.revisions.get(from) ?? 0;
    const known = this.indexes.get(name);
    if (known?.revision === revision) return known.value as T;
    const value = make();
    this.indexes.set(name, { revision, value });
    return value;
  }

  private changed(table: TableName, value: unknown) {
    const from = table === "records" && value ? (value as Rec).type : table;
    this.revisions.set(from, (this.revisions.get(from) ?? 0) + 1);
    if (from === "records") for (const name of [...this.revisions.keys()]) this.revisions.set(name, (this.revisions.get(name) ?? 0) + 1);
  }

  set<T extends TableName>(table: T, key: Key<T>, value: Value<T> | undefined | null) {
    if (!this.writes) throw new Error("Changes are made inside a transaction.");
    const map = this.tables[table] as Map<Key<T>, Value<T>>;
    const before = map.get(key);
    const put = (next: Value<T> | undefined | null) => {
      if (next === undefined || next === null) map.delete(key);
      else map.set(key, next);
      this.changed(table, next ?? before);
    };
    this.undo.push(() => put(before));
    this.writes.set(`${table} ${String(key)}`, { table, key: key as string | number, ...(value === undefined || value === null ? {} : { value }) });
    put(value);
  }

  setMeta(key: string, value: unknown) {
    this.set("meta", key, value ?? null);
  }

  /** The next number of a counter. */
  count(name: string, start = 1): number {
    const next = (this.meta<number>(name) ?? start - 1) + 1;
    this.setMeta(name, next);
    return next;
  }

  /** `run` must not wait for anything: what it changes is saved together, or not at all. */
  change<T>(run: () => T): Promise<T> {
    const turn = this.queue.then(async () => {
      this.writes = new Map();
      this.undo = [];
      const goBack = () => this.undo.reverse().forEach((step) => step());
      try {
        const result = run();
        const writes = [...this.writes.values()];
        this.writes = null;
        if (writes.length > 0) await this.store.write(writes);
        return result;
      } catch (error) {
        goBack();
        throw error;
      } finally {
        this.writes = null;
      }
    });
    this.queue = turn.catch(() => undefined);
    return turn;
  }

  /** Everything, for signing out. */
  async clear(): Promise<void> {
    await this.lists();
    await this.change(() => {
      for (const table of Object.keys(this.tables) as TableName[]) {
        for (const [key] of this.rows(table)) {
          if (table !== "meta" || !KEPT.includes(String(key))) this.set(table, key as never, null);
        }
      }
    });
  }
}
