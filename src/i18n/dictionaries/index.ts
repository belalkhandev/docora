import type { Locale } from "../config";
import { bn } from "./bn";
import { en } from "./en";

export type Dictionary = typeof en;

export const dictionaries: Record<Locale, Dictionary> = { en, bn };
