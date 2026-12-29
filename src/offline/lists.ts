import { FIRST_LOCAL_ID, Refusal, blankToNull, int, itemsOf, lower, text, yearsOn, type Drug, type Json, type Rec, type Term } from "./data.ts";
import { idOf, pick, type Desk } from "./desk.ts";
import { newestFirst } from "./records.ts";
import { bestMatchFirst, matchRank, searchIn } from "../lib/search.ts";

type Step = { frequency: string; instruction: string; duration: string };
type Dose = { steps: Step[]; count: number; position: number; name: string };
/** Doses the doctor wrote before: medicine key, age group, medicine name, dose. */
type History = Map<string, Map<string, Map<string, Map<string, Dose>>>>;

const PER_PAGE = 20;
const SETTINGS = ["layout", "print", "presets"];
const SCORES = [
  ["strength", 60],
  ["brand", 30],
  ["generic", 15],
  ["form", 10],
] as const;

const keyOfName = (name: unknown) => `name|${text(name).replace(/\s+/g, " ").toLowerCase()}`;

const tokens = (term: unknown) =>
  text(term)
    .toLowerCase()
    .replace(/(?<=\p{L})(?=\d)|(?<=\d)(?=\p{L})/gu, " ")
    .split(/[\s,]+/)
    .filter(Boolean)
    .slice(0, 5);

const bandOf = (years: number | null) => (years !== null && years < 12 ? "child" : "adult");
const band = (query: Json) => bandOf(text(query.age) === "" ? null : int(query.age));

const cleanSteps = (steps: unknown): Step[] =>
  (Array.isArray(steps) ? steps : [])
    .filter((step) => step && typeof step === "object")
    .map((step) => ({ frequency: text(step.frequency), instruction: text(step.instruction), duration: text(step.duration) }))
    .filter((step) => step.frequency || step.instruction || step.duration);

const signature = (steps: Step[]) => JSON.stringify(steps).toLowerCase();

/** "Napa 2" before "Napa 10". */
const { compare: naturally } = new Intl.Collator("en", { numeric: true, sensitivity: "base" });

/** Medicines, doses, suggestions, templates and settings, by the same rules as the server. */
export class ListsDesk {
  private readonly desk: Desk;

  constructor(desk: Desk) {
    this.desk = desk;
  }

  private get records() {
    return this.desk.records;
  }

  // Medicines

  private get organizations(): { names: Record<string, string>; first: number[] } {
    return { names: {}, first: [], ...this.desk.profile.medicine_organizations };
  }

  private drugs(): Drug[] {
    return this.desk.db.derived("all drugs", "drugs", () => this.desk.db.rows("drugs").flatMap(([, part]) => part));
  }

  /** Docora's own, the doctor's, and those of organizations the doctor has switched on. */
  private isVisible = (drug: Drug): boolean => {
    if (!drug.is_active) return false;
    if (drug.doctor_id === this.desk.doctorId) return true;
    return drug.organization_id === null ? drug.doctor_id === null : drug.organization_id in this.organizations.names;
  };

  search(query: Json): Json[] {
    const words = tokens(query.q);
    const phrase = words.join(" ");
    const first = new Set(this.organizations.first);
    const rankOf = (drug: Drug) => matchRank(phrase, [drug.brand, `${drug.brand} ${drug.strength}`, drug.generic, drug.strength, drug.form]) ?? 2;
    const found: { drug: Drug; rank: number; score: number }[] = [];
    for (const drug of this.drugs()) {
      const low = { brand: drug.brand.toLowerCase(), strength: drug.strength.toLowerCase(), generic: drug.generic.toLowerCase(), form: drug.form.toLowerCase() };
      const isMatch = words.every((word) => low.brand.includes(word) || low.strength.includes(word) || low.generic.includes(word) || low.form.includes(word));
      if (!isMatch || !this.isVisible(drug)) continue;
      let score = 0;
      const rank = rankOf(drug);
      if (words.length > 0) {
        score += `${low.brand} ${low.strength}`.startsWith(phrase) ? 1000 : 0;
        score += low.brand === words[0] ? 300 : 0;
        score += low.brand.startsWith(words[0]) ? 100 : 0;
        for (const word of words) for (const [field, points] of SCORES) score += low[field].startsWith(word) ? points : 0;
        score += drug.organization_id !== null && first.has(drug.organization_id) ? 5 : 0;
      }
      found.push({ drug, rank, score });
    }
    const best = found
      .sort((a, b) => a.rank - b.rank || b.score - a.score || a.drug.brand.localeCompare(b.drug.brand) || a.drug.strength.length - b.drug.strength.length)
      .slice(0, 8);
    const used = this.used();
    const isUnused = (drug: Drug) => Number(!used.has(lower(drug.display_name)));
    return best.sort((a, b) => a.rank - b.rank || isUnused(a.drug) - isUnused(b.drug)).map(({ drug }) => this.drugRow(drug, band(query)));
  }

  private drugRow(drug: Drug, age: string): Json {
    const suggestions = this.suggest(drug.match_key, lower(drug.display_name), age);
    return {
      brand: drug.brand,
      generic: drug.generic,
      form: drug.form,
      strength: drug.strength,
      classes: drug.classes,
      source: drug.organization_id !== null ? "org" : drug.doctor_id !== null ? "mine" : "global",
      org_name: drug.organization_id === null ? null : (this.organizations.names[drug.organization_id] ?? null),
      comparable: drug.match_key.startsWith("generic|"),
      suggestions,
      suggestion: suggestions[0]?.autofill ? suggestions[0].steps[0] : null,
    };
  }

  private named(name: string): Drug[] {
    const names = this.desk.db.derived("drugs by name", "drugs", () => {
      const all = new Map<string, Drug[]>();
      for (const drug of this.drugs()) all.set(lower(drug.display_name), [...(all.get(lower(drug.display_name)) ?? []), drug]);
      return all;
    });
    return names.get(lower(name)) ?? [];
  }

  /** Docora's own medicine first, then an organization's, then the doctor's. */
  private byName(name: string): Drug | undefined {
    const rank = (drug: Drug) => (drug.organization_id !== null ? 1 : drug.doctor_id === null ? 0 : 2);
    return this.named(name)
      .filter(this.isVisible)
      .sort((a, b) => rank(a) - rank(b) || a.id - b.id)[0];
  }

  private keyOf(name: string): string {
    return this.byName(name)?.match_key || keyOfName(name);
  }

  alternatives(query: Json): Json {
    const drug = this.byName(text(query.name));
    if (!drug?.match_key.startsWith("generic|")) return { items: [], total: 0, has_more: false };
    const used = this.used();
    const times = (row: Drug) => used.get(lower(row.display_name)) ?? 0;
    const first = new Set(this.organizations.first);
    const preferred = (row: Drug) => Number(row.organization_id !== null && first.has(row.organization_id));
    const seen = new Set([lower(drug.brand)]);
    const others = this.drugs()
      .filter((row) => row.match_key === drug.match_key && this.isVisible(row))
      .sort((a, b) => times(b) - times(a) || preferred(b) - preferred(a) || naturally(a.brand, b.brand) || Number(a.company === null) - Number(b.company === null) || a.id - b.id)
      .filter((row) => !seen.has(lower(row.brand)) && seen.add(lower(row.brand)));
    const found = searchIn(others, text(query.q), (row) => [row.brand, row.company, `${row.brand} ${row.company ?? ""}`]);
    const page = Math.max(1, int(query.page, 1));
    return {
      items: found.slice((page - 1) * PER_PAGE, page * PER_PAGE).map((row) => ({ ...this.drugRow(row, band(query)), company: row.company, used: times(row) })),
      total: found.length,
      has_more: found.length > page * PER_PAGE,
    };
  }

  // Doses

  private history(): History {
    return this.desk.db.derived("doses", "prescription", () => {
      const history: History = new Map();
      const written = this.records
        .all("prescription")
        .filter((rx) => rx.data.status === "finalized" && !rx.partial)
        .sort(newestFirst)
        .slice(0, 400);
      const inside = <V,>(map: Map<string, V>, key: string, make: () => V): V => {
        const known = map.get(key);
        if (known !== undefined) return known;
        const made = make();
        map.set(key, made);
        return made;
      };
      let position = 0;
      for (const rx of written) {
        const age = bandOf(yearsOn(this.records.byUuid("patient", rx.data.patient_uuid)?.data, rx.data.date));
        for (const medicine of itemsOf(rx.data.content, "medicines")) {
          position++;
          const steps = cleanSteps(medicine.steps);
          const name = text(medicine.name);
          if (steps.length === 0 || name === "") continue;
          const bands = inside(history, this.keyOf(name), () => new Map<string, Map<string, Map<string, Dose>>>());
          const doses = inside(inside(bands, age, () => new Map<string, Map<string, Dose>>()), lower(name), () => new Map<string, Dose>());
          const old = doses.get(signature(steps));
          doses.set(signature(steps), old ? { ...old, count: old.count + 1 } : { steps, count: 1, position, name });
        }
      }
      return history;
    });
  }

  private used(): Map<string, number> {
    const counts = new Map<string, number>();
    for (const bands of this.history().values()) {
      for (const names of bands.values()) for (const [name, doses] of names) counts.set(name, [...doses.values()].reduce((sum, dose) => sum + dose.count, counts.get(name) ?? 0));
    }
    return counts;
  }

  private suggest(key: string, name: string, age: string): Json[] {
    const history = this.history().get(key);
    const defaults = new Map(this.records.of("dosage_default", "match_key", key).map((row) => [row.data.age_band, row]));
    const found = new Map<string, Json>();
    const push = (source: string, steps: unknown, { count = null, from = null, id = null }: { count?: number | null; from?: string | null; id?: number | null } = {}) => {
      const clean = cleanSteps(steps);
      if (clean.length === 0 || found.size >= 5 || found.has(signature(clean))) return;
      found.set(signature(clean), { source, steps: clean, count, from, default_id: id });
    };
    const ranked = (groups: Iterable<Map<string, Dose>>) => [...groups].flatMap((group) => [...group.values()]).sort((a, b) => b.count - a.count || a.position - b.position);

    const own = defaults.get(age);
    if (own) push("default", own.data.steps, { from: own.data.medicine_name, id: idOf(own) });
    const names = history?.get(age) ?? new Map<string, Map<string, Dose>>();
    ranked([names.get(name) ?? new Map()]).forEach((dose, index) => push(index === 0 ? "usual" : "also", dose.steps, { count: dose.count }));
    for (const dose of ranked([...names].filter(([other]) => other !== name).map(([, group]) => group))) push("generic", dose.steps, { count: dose.count, from: dose.name });
    if (age === "child") {
      const adult = defaults.get("adult");
      if (adult) push("adult", adult.data.steps, { from: adult.data.medicine_name });
      for (const dose of ranked((history?.get("adult") ?? new Map<string, Map<string, Dose>>()).values())) push("adult", dose.steps, { count: dose.count, from: dose.name });
    }
    return [...found.values()].map((row, index) => ({ ...row, autofill: index === 0 && row.source !== "adult" }));
  }

  dosage(query: Json): Json {
    return { suggestions: this.suggest(this.keyOf(text(query.name)), lower(query.name), band(query)) };
  }

  async saveDose(body: Json): Promise<Json> {
    this.desk.needs(this.desk.isDoctor);
    const steps = cleanSteps(body.steps);
    if (steps.length === 0) throw this.desk.refusal("empty_dose", "steps");
    const key = this.keyOf(text(body.name));
    const age = band(body);
    return this.desk.change(() => {
      const old = this.records.of("dosage_default", "match_key", key).find((row) => row.data.age_band === age);
      const saved = this.records.save("dosage_default", { ...old?.data, match_key: key, age_band: age, medicine_name: text(body.name), steps }, old?.uuid);
      return { id: idOf(saved), steps };
    });
  }

  /** Takes a template or a saved dose away. */
  remove(record: Rec): Promise<void> {
    this.desk.needs(this.desk.isDoctor);
    return this.desk.change(() => this.records.remove(record));
  }

  // Suggestions

  private termsOf(kind: string, search: string): string[] {
    const label = (term: Term) => term.en ?? term.bn ?? "";
    const terms = [...(this.desk.db.get("terms", kind) ?? [])].sort((a, b) => label(a).length - label(b).length || a.id - b.id);
    return searchIn(terms, search, (term) => [term.en, term.bn])
      .slice(0, 12)
      .map(label);
  }

  terms(query: Json): string[] {
    const search = lower(query.q);
    const found = [...this.termsOf(query.type, search), ...(query.type === "diagnosis" ? this.termsOf("complaint", search) : [])];
    return bestMatchFirst([...new Set(found)], search, (name) => [name]).slice(0, 12);
  }

  /** What the doctor typed becomes a suggestion here too, as it does on the server. */
  remember(content: Json) {
    const texts = (key: string) => itemsOf(content, key).map((row) => text(row.text));
    const steps = itemsOf(content, "medicines").flatMap((medicine) => cleanSteps(medicine.steps));
    const typed: Record<string, string[]> = {
      complaint: texts("complaints"),
      diagnosis: texts("diagnoses"),
      investigation: texts("investigations"),
      examination: texts("examinations"),
      observation: texts("observations"),
      advice: (Array.isArray(content.advices) ? content.advices : []).map((line: unknown) => text(line && typeof line === "object" ? (line as Json).text : line)),
      dose: steps.map((step) => step.frequency),
      instruction: steps.map((step) => step.instruction),
    };
    const { db } = this.desk;
    for (const [kind, lines] of Object.entries(typed)) {
      const known = db.get("terms", kind) ?? [];
      const names = new Set(known.flatMap((term) => [lower(term.en), lower(term.bn)]));
      const fresh = [...new Set(lines)].filter((line) => line !== "" && !names.has(line.toLowerCase()));
      if (fresh.length === 0) continue;
      const rows = fresh.map((line) => ({ id: db.count("next_id", FIRST_LOCAL_ID), ...(/[\u0980-\u09FF]/.test(line) ? { en: null, bn: line } : { en: line, bn: null }) }));
      db.set("terms", kind, [...known, ...rows]);
    }

    const mine: Drug[] = [];
    for (const medicine of itemsOf(content, "medicines")) {
      const name = text(medicine.name);
      if (name === "" || this.named(name).length > 0 || mine.some((drug) => drug.display_name === name)) continue;
      const form = text(medicine.form);
      const hasForm = form !== "" && name.toLowerCase().startsWith(`${form.toLowerCase()} `);
      mine.push({
        id: db.count("next_id", FIRST_LOCAL_ID),
        uuid: null,
        brand: hasForm ? name.slice(form.length).trim() : name,
        generic: text(medicine.generic),
        form: hasForm ? form : "",
        strength: "",
        display_name: name,
        match_key: keyOfName(name),
        company: null,
        classes: [],
        doctor_id: this.desk.doctorId,
        organization_id: null,
        is_active: true,
      });
    }
    if (mine.length > 0) db.set("drugs", "typed", [...(db.get("drugs", "typed") ?? []), ...mine]);
  }

  custom(query: Json): Json[] {
    const search = lower(query.q);
    const groups = new Map<string, { row: Json; uses: number; recency: number }>();
    this.records
      .all("prescription")
      .filter((rx) => rx.data.status !== "voided" && !rx.partial)
      .sort(newestFirst)
      .slice(0, 500)
      .forEach((rx, recency) => {
        for (const item of itemsOf(rx.data.content?.custom, query.section)) {
          const name = lower(item.text);
          if (name === "") continue;
          const group = groups.get(name) ?? { row: { text: text(item.text), duration: text(item.duration), note: text(item.note) }, uses: 0, recency };
          groups.set(name, { ...group, uses: group.uses + 1 });
        }
      });
    const ranked = [...groups].sort(([left, a], [right, b]) => b.uses - a.uses || a.recency - b.recency || left.localeCompare(right));
    return searchIn(ranked, search, ([name]) => [name])
      .slice(0, 10)
      .map(([, group]) => ({ ...group.row, uses: group.uses }));
  }

  // Safety

  safety(body: Json): Json[] {
    const allergies = [...new Set((body.allergies ?? []).map((row: Json) => lower(row.text)).filter(Boolean))] as string[];
    const medicines: Json[] = body.medicines ?? [];
    if (allergies.length === 0 || medicines.length === 0) return [];
    const brands = new Set(medicines.flatMap(({ name }) => [lower(name), ...lower(name).split(/[\s,()]+/)]).filter((word) => word.length >= 3));
    const catalog = this.drugs().filter((drug) => brands.has(lower(drug.brand)));
    return allergies.flatMap((allergy) =>
      medicines.flatMap((medicine) => {
        const name = lower(medicine.name);
        const label = text(medicine.name) || text(medicine.generic);
        const matched = catalog.filter((drug) => name !== "" && name.includes(lower(drug.brand)));
        const known = [...matched.slice(0, 1), ...matched.filter((drug) => drug.doctor_id === null)];
        const about = [medicine.name, medicine.generic, ...known.flatMap((drug) => [drug.generic, ...drug.classes])].join(" ").toLowerCase();
        return about.includes(allergy) ? [{ id: `${allergy}:${label}`, message: this.desk.refusal("allergy_alert", null, { allergy, drug: label }).message }] : [];
      }),
    );
  }

  // Templates and settings

  private template(row: Rec): Json {
    return { id: idOf(row), name: row.data.name, group: row.data.group ?? null, content: row.data.content };
  }

  templates(): Json[] {
    return [...this.records.all("rx_template")].sort((a, b) => naturally(text(a.data.name), text(b.data.name)) || a.id - b.id).map((row) => this.template(row));
  }

  async saveTemplate(body: Json, old: Rec | null = null): Promise<Json> {
    this.desk.needs(this.desk.isDoctor);
    const name = blankToNull(body.name);
    if (!name) throw this.desk.refusal("name_needed", "name");
    if (name.length > 120) throw this.desk.refusal("too_long", "name");
    const { history: _history, vitals: _vitals, bodyMetrics: _metrics, ...content } = body.content ?? {};
    return this.desk.change(() => {
      const now = old && this.records.byUuid("rx_template", old.uuid);
      return this.template(this.records.save("rx_template", { ...(now?.data ?? { content }), name, group: blankToNull(body.group) }, now?.uuid));
    });
  }

  settings(): Json {
    const data = this.records.all("rx_setting")[0]?.data ?? this.desk.db.meta<Json>("settings");
    if (!data) throw new Refusal(0, "offline");
    return pick(data, SETTINGS);
  }

  async saveSettings(part: string, body: Json): Promise<Json> {
    this.desk.needs(this.desk.isDoctor);
    const now = this.settings();
    return this.desk.change(() => {
      const own = this.records.all("rx_setting")[0];
      return pick(this.records.save("rx_setting", { ...own?.data, ...now, [part]: body }, own?.uuid).data, SETTINGS);
    });
  }
}
