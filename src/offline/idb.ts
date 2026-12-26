import type { Store, TableName, Write } from "./db.ts";

const NAME = "docora";
const TABLES: TableName[] = ["records", "outbox", "aliases", "meta", "drugs", "terms"];

const done = <T,>(request: IDBRequest<T>) =>
  new Promise<T>((resolve, reject) => {
    request.onsuccess = () => resolve(request.result);
    request.onerror = () => reject(request.error);
  });

function open(): Promise<IDBDatabase> {
  const request = indexedDB.open(NAME, 1);
  request.onupgradeneeded = () => TABLES.forEach((name) => request.result.createObjectStore(name));
  return done(request);
}

/** The browser's own database. */
export class BrowserStore implements Store {
  private opened: Promise<IDBDatabase> | null = null;

  private db(): Promise<IDBDatabase> {
    this.opened ??= open().then(
      (db) => {
        // The browser may close it, for example when the person clears site data. The next call opens it again.
        db.onclose = () => (this.opened = null);
        db.onversionchange = () => {
          db.close();
          this.opened = null;
        };
        return db;
      },
      (error) => {
        this.opened = null;
        throw error;
      },
    );
    return this.opened;
  }

  async read(names: TableName[]) {
    const run = (await this.db()).transaction(names);
    const rows = await Promise.all(
      names.map(async (name) => {
        const table = run.objectStore(name);
        const [keys, values] = await Promise.all([done(table.getAllKeys()), done(table.getAll())]);
        return [name, keys.map((key, index) => [key, values[index]])] as const;
      }),
    );
    return Object.fromEntries(rows);
  }

  async write(writes: Write[]) {
    const names = [...new Set(writes.map((write) => write.table))];
    // Strict: a prescription that was printed must still be here after a power cut.
    const run = (await this.db()).transaction(names, "readwrite", { durability: "strict" });
    const finished = new Promise<void>((resolve, reject) => {
      run.oncomplete = () => resolve();
      run.onerror = run.onabort = () => reject(run.error ?? new DOMException("Not saved", "AbortError"));
    });
    for (const { table, key, value } of writes) {
      if (value === undefined) run.objectStore(table).delete(key);
      else run.objectStore(table).put(value, key);
    }
    await finished;
  }
}
