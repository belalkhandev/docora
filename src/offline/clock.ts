import type { Json } from "./data.ts";

/**
 * The server's clock, kept going without internet. A computer's own clock can be wrong or changed by hand, and the day a
 * prescription was saved decides whether it may still be edited.
 */
export class ServerClock {
  private ahead = 0;
  private zone = 360;
  private latest = 0;
  private readonly now: () => number;

  constructor(now: () => number = Date.now) {
    this.now = now;
  }

  load(saved: Json | undefined) {
    if (!saved) return;
    this.ahead = saved.ahead;
    this.zone = saved.zone;
    this.latest = saved.latest;
  }

  saved(): Json {
    return { ahead: this.ahead, zone: this.zone, latest: this.time };
  }

  /** This computer's clock shows an earlier time than when the server was last heard, so its days cannot be trusted. */
  get wentBack(): boolean {
    return this.now() + this.ahead < this.latest - 5 * 60_000;
  }

  set(serverTime: string) {
    this.latest = Date.parse(serverTime);
    this.ahead = this.latest - this.now();
    const zone = /([+-])(\d{2}):(\d{2})$/.exec(serverTime);
    if (zone) this.zone = (Number(zone[2]) * 60 + Number(zone[3])) * (zone[1] === "-" ? -1 : 1);
  }

  /** Never goes back, even when the computer's clock does. */
  get time(): number {
    this.latest = Math.max(this.latest, this.now() + this.ahead);
    return this.latest;
  }

  /** The time on a wall where the server is, for its days and opening hours. */
  private wall(time: number): string {
    return new Date(time + this.zone * 60_000).toISOString().slice(0, 19);
  }

  get today(): string {
    return this.wall(this.time).slice(0, 10);
  }

  /** "14:05" */
  get hour(): string {
    return this.wall(this.time).slice(11, 16);
  }

  /** The server's day of a moment. */
  dayOf(moment: string): string {
    return this.wall(Date.parse(moment)).slice(0, 10);
  }

  /** "2026-12-26 14:05:00" as the server writes a moment without its zone. */
  plain(moment: string): string {
    return this.wall(Date.parse(moment)).replace("T", " ");
  }

  get iso(): string {
    const minutes = Math.abs(this.zone);
    const two = (value: number) => String(value).padStart(2, "0");
    return `${this.wall(this.time)}${this.zone < 0 ? "-" : "+"}${two(Math.floor(minutes / 60))}:${two(minutes % 60)}`;
  }

  dayAgo(days: number): string {
    return this.wall(this.time - days * 86_400_000).slice(0, 10);
  }
}
