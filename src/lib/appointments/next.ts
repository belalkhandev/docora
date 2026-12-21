import type { Appointment } from "@/types/appointment";

type Queued = Pick<Appointment, "chamberId" | "visitType" | "serial">;

/** Regular visits and the rest (follow-ups, reports) are numbered separately. */
const isRegular = (appointment: Queued) => appointment.visitType === "new";

/** Everyone waiting, in the order they are seen: regular visits first, each series by serial. */
export const inQueueOrder = (a: Queued, b: Queued) => Number(isRegular(b)) - Number(isRegular(a)) || (a.serial ?? 0) - (b.serial ?? 0);

/**
 * Who to see after `current`: the following serial of the same chamber and series. When there is none, or the current
 * patient had no appointment, it is the first one still waiting there, so a skipped patient comes back at the end.
 */
export function nextWaiting<T extends Queued>(waiting: T[], chamberId: number | null, current: Queued | null): T | null {
  const here = waiting.filter((appointment) => appointment.chamberId === chamberId).sort(inQueueOrder);
  const following = current ? here.find((item) => isRegular(item) === isRegular(current) && (item.serial ?? 0) > (current.serial ?? 0)) : undefined;

  return following ?? here[0] ?? null;
}
