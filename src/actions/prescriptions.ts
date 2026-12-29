import { failure } from "@/lib/actions";
import { api, camel } from "@/lib/api/client";
import { mapChamber } from "@/lib/map";
import { formatAge } from "@/lib/patient";
import { withKnownAllergies } from "@/lib/prescription/allergies";
import { completeContent } from "@/lib/prescription/content";
import { normalizeContent } from "@/lib/prescription/custom-sections";
import type { ActionResult, Paginated } from "@/types/api";
import type {
  CatalogDrug,
  RxAlert,
  RxContent,
  RxCustomSuggestion,
  RxDocument,
  RxDoseSuggestion,
  RxDrugAlternatives,
  RxMedicineStep,
  RxLayout,
  RxListParams,
  RxPadData,
  RxPatient,
  RxPresets,
  RxPrintLayout,
  RxSettings,
  RxSummary,
  RxTemplateContent,
  RxVitals,
} from "@/types/prescription";

const RX = "/dashboard/rx-api";

export interface DraftPayload {
  content: RxContent;
  chamberId: number | null;
  date: string;
  lockVersion: number;
}

export interface SafetyInput {
  medicines: RxContent["medicines"];
  allergies: RxContent["history"]["allergies"];
}

export interface PatientInput {
  name: string;
  phone: string;
  age: string;
  gender: string;
  weight: string;
  bloodGroup: string;
  dateOfBirth: string;
  height: string;
  allergies: string[];
  conditions: string[];
  email: string;
  city: string;
  address: string;
  guardianName: string;
  guardianPhone: string;
  notes: string;
}

async function guard<T>(task: () => Promise<ActionResult<T>>): Promise<ActionResult<T>> {
  try {
    return await task();
  } catch (error) {
    return failure(error);
  }
}

async function saveSettings(part: "layout" | "print" | "presets", body: unknown, message: string): Promise<ActionResult> {
  return guard(async () => {
    await api(`${RX}/settings/${part}`, { method: "PUT", body, raw: true });
    return { ok: true, message };
  });
}

export const saveRxLayout = (layout: RxLayout) => saveSettings("layout", layout, "Layout saved.");
export const saveRxPrintLayout = (print: RxPrintLayout) => saveSettings("print", print, "Print layout saved.");
export const saveRxPresets = (presets: RxPresets) => saveSettings("presets", presets, "Preset data saved.");

export const updateRxTemplate = (id: number, name: string, group: string): Promise<ActionResult> =>
  guard(async () => {
    await api(`${RX}/templates/${id}`, { method: "PUT", body: { name, group: group || null }, raw: true });
    return { ok: true, message: `Template “${name}” updated.` };
  });

export const deleteRxTemplate = (id: number): Promise<ActionResult> =>
  guard(async () => {
    await api(`${RX}/templates/${id}`, { method: "DELETE", raw: true });
    return { ok: true, message: "Template deleted." };
  });

export const saveRxTemplate = (name: string, group: string, content: RxTemplateContent): Promise<ActionResult> =>
  guard(async () => {
    await api(`${RX}/templates`, { method: "POST", body: { name, group: group || null, content }, raw: true });
    return { ok: true, message: `Template “${name}” saved${group ? ` in “${group}”` : ""}.` };
  });

export async function listPrescriptions(params: RxListParams): Promise<Paginated<RxSummary>> {
  return api<Paginated<RxSummary>>(`${RX}/prescriptions`, {
    query: { search: params.search, status: params.status, from: params.from, to: params.to, page: params.page, per_page: params.perPage },
  });
}

export type RxTermType = "complaint" | "diagnosis" | "investigation" | "advice" | "examination" | "observation" | "instruction" | "dose";

export async function searchRxTerms(type: RxTermType, query: string): Promise<string[]> {
  try {
    return (await api<{ data: string[] }>(`${RX}/terms`, { query: { type, q: query.slice(0, 80) } })).data;
  } catch {
    return [];
  }
}

export async function searchCustomSuggestions(section: string, query: string): Promise<RxCustomSuggestion[]> {
  try {
    return (
      await api<{ data: RxCustomSuggestion[] }>(`${RX}/custom-suggestions`, {
        query: { section, q: query.slice(0, 80) },
      })
    ).data;
  } catch {
    return [];
  }
}

export async function searchRxDrugs(query: string, age: number | null = null): Promise<CatalogDrug[]> {
  try {
    return (await api<{ data: CatalogDrug[] }>(`${RX}/drugs`, { query: { q: query.slice(0, 60), age } })).data;
  } catch {
    return [];
  }
}

export async function fetchRxDosage(name: string, age: number | null): Promise<RxDoseSuggestion[] | null> {
  try {
    return (await api<{ data: { suggestions: RxDoseSuggestion[] } }>(`${RX}/dosage`, { query: { name: name.slice(0, 300), age } })).data.suggestions;
  } catch {
    return null;
  }
}

export async function fetchRxAlternatives(name: string, query: string, page: number, age: number | null): Promise<RxDrugAlternatives | null> {
  try {
    return (
      await api<{ data: RxDrugAlternatives }>(`${RX}/drugs/alternatives`, {
        query: { name: name.slice(0, 300), q: query.slice(0, 60), page, age },
      })
    ).data;
  } catch {
    return null;
  }
}

export const saveRxDosageDefault = (name: string, steps: RxMedicineStep[], age: number | null): Promise<ActionResult<number>> =>
  guard(async () => {
    const saved = await api<{ data: { id: number } }>(`${RX}/dosage-defaults`, { method: "PUT", body: { name, steps, age } });
    return { ok: true, message: "Default dose saved.", data: saved.data.id };
  });

export const removeRxDosageDefault = (id: number): Promise<ActionResult> =>
  guard(async () => {
    await api(`${RX}/dosage-defaults/${id}`, { method: "DELETE", raw: true });
    return { ok: true, message: "Default dose removed." };
  });

export async function searchPatients(query: string): Promise<RxPatient[]> {
  try {
    return (await api<{ data: RxPatient[] }>(`${RX}/patients`, { query: { q: query.slice(0, 60) } })).data;
  } catch {
    return [];
  }
}

export const createPatient = (input: PatientInput): Promise<ActionResult<RxPatient>> =>
  guard(async () => {
    const patient = (await api<{ data: RxPatient }>(`${RX}/patients`, { method: "POST", body: input })).data;
    return { ok: true, message: `${patient.name} added.`, data: patient };
  });

export const updatePatient = (id: number, input: PatientInput): Promise<ActionResult<RxPatient>> =>
  guard(async () => {
    const patient = (await api<{ data: RxPatient }>(`${RX}/patients/${id}`, { method: "PUT", body: input })).data;
    return { ok: true, message: "Patient updated.", data: patient };
  });

export const deletePatient = (id: number): Promise<ActionResult> =>
  guard(async () => {
    await api(`${RX}/patients/${id}`, { method: "DELETE", raw: true });
    return { ok: true, message: "Patient deleted." };
  });

export const deletePrescription = (id: number): Promise<ActionResult> =>
  guard(async () => {
    await api(`${RX}/prescriptions/${id}`, { method: "DELETE", raw: true });
    return { ok: true, message: "Prescription deleted." };
  });

export const addVitals = (patientId: number, vitals: RxVitals): Promise<ActionResult> =>
  guard(async () => {
    await api(`${RX}/patients/${patientId}/vitals`, { method: "POST", body: vitals, raw: true });
    return { ok: true, message: "Vital signs added." };
  });

export const deleteVitals = (patientId: number, id: number): Promise<ActionResult> =>
  guard(async () => {
    await api(`${RX}/patients/${patientId}/vitals/${id}`, { method: "DELETE", raw: true });
    return { ok: true, message: "Vital signs deleted." };
  });

export const startPrescription = (
  patientId: number,
  appointmentId: number | null = null,
  chamberId: number | null = null,
): Promise<ActionResult<number>> =>
  guard(async () => {
    const document = (
      await api<{ data: RxDocument }>(`${RX}/prescriptions`, {
        method: "POST",
        body: { patientId, appointmentId, chamberId },
      })
    ).data;
    return { ok: true, message: "Prescription started.", data: document.id };
  });

export const startFollowUp = (id: number): Promise<ActionResult<number>> =>
  guard(async () => {
    const document = (await api<{ data: RxDocument }>(`${RX}/prescriptions/${id}/follow-up`, { method: "POST" })).data;
    return { ok: true, message: "Follow-up prescription started.", data: document.id };
  });

export interface PatientProfile {
  patient: RxPatient;
  prescriptions: RxSummary[];
}

export const getPatientProfile = (id: number): Promise<ActionResult<PatientProfile>> =>
  guard(async () => {
    const data = (await api<{ data: PatientProfile }>(`${RX}/patients/${id}`)).data;
    return { ok: true, message: "", data };
  });

export const startFromAppointment = (appointmentId: number): Promise<ActionResult<number>> =>
  guard(async () => {
    const document = (
      await api<{ data: RxDocument }>(`${RX}/prescriptions`, { method: "POST", body: { appointmentId } })
    ).data;
    return { ok: true, message: "Prescription started.", data: document.id };
  });

const draftBody = (payload: DraftPayload) => ({
  content: payload.content,
  date: payload.date,
  lock_version: payload.lockVersion,
  chamber_id: payload.chamberId,
});

export const saveRxDraft = (id: number, payload: DraftPayload): Promise<ActionResult<RxDocument>> =>
  guard(async () => {
    const { data } = await api<{ data: unknown }>(`${RX}/prescriptions/${id}`, {
      method: "PUT",
      body: draftBody(payload),
      raw: true,
    });
    return { ok: true, message: "Draft saved.", data: camel<RxDocument>(data) };
  });

export const getRx = (id: number): Promise<ActionResult<RxDocument>> =>
  guard(async () => {
    const { data } = await api<{ data: RxDocument }>(`${RX}/prescriptions/${id}`);
    return { ok: true, message: "", data };
  });

/** Only what was written, read exactly as it was saved: `camel` would rename keys such as `weight_unit` and lose the unit. */
export const getRxContent = (id: number): Promise<ActionResult<RxContent>> =>
  guard(async () => {
    const { data } = await api<{ data: { content: RxContent } }>(`${RX}/prescriptions/${id}`, { raw: true });
    return { ok: true, message: "", data: normalizeContent(completeContent(data.content)) };
  });

export const getRxPad = (id: number, storedChamber: string): Promise<ActionResult<RxPadData>> =>
  guard(async () => {
    const { data } = await api<{
      data: { document: unknown; settings: RxSettings; chambers: Parameters<typeof mapChamber>[0][]; doctor: RxPadData["doctor"] };
    }>(`${RX}/prescriptions/${id}/pad`, { raw: true });
    const document = camel<RxDocument>(data.document);
    const chambers = data.chambers.map(mapChamber);
    const chamberId = document.chamberId ?? chambers.find((item) => String(item.id) === storedChamber)?.id ?? chambers[0]?.id;

    return {
      ok: true,
      message: "",
      data: {
        document: { ...document, content: normalizeContent(completeContent(document.content)) },
        settings: data.settings,
        chamber: chambers.find((item) => item.id === chamberId) ?? null,
        doctor: document.status === "finalized" ? data.doctor : { ...data.doctor, signature: null },
      },
    };
  });

export async function checkRxSafety(input: SafetyInput): Promise<RxAlert[]> {
  try {
    return (await api<{ data: RxAlert[] }>(`${RX}/safety-check`, { method: "POST", body: input, raw: true })).data;
  } catch {
    return [];
  }
}

export const finalizeRx = (
  id: number,
  payload: DraftPayload,
  patientAllergies: string[],
  reviewedAlerts: string[],
  onSaved: (lockVersion: number) => void,
): Promise<ActionResult<RxDocument>> =>
  guard(async () => {
    const alerts = await checkRxSafety({
      medicines: payload.content.medicines,
      allergies: withKnownAllergies(payload.content.history.allergies, patientAllergies),
    });

    const unseen = alerts.find((alert) => !reviewedAlerts.includes(alert.id));

    if (unseen) {
      return {
        ok: false,
        message: "Acknowledge the safety alerts before saving.",
        fieldErrors: { safety: unseen.message },
      };
    }

    const saved = await api<{ data: { lock_version: number } }>(`${RX}/prescriptions/${id}`, { method: "PUT", body: draftBody(payload), raw: true });
    onSaved(saved.data.lock_version);
    const document = (await api<{ data: RxDocument }>(`${RX}/prescriptions/${id}/finalize`, { method: "POST" })).data;
    return { ok: true, message: `Prescription ${document.number} saved.`, data: document };
  });

export const amendRx = (id: number, reason: string): Promise<ActionResult<number>> =>
  guard(async () => {
    const document = (await api<{ data: RxDocument }>(`${RX}/prescriptions/${id}/amend`, { method: "POST", body: { reason } })).data;
    return { ok: true, message: "Amendment draft created.", data: document.id };
  });

export const voidRx = (id: number, reason: string): Promise<ActionResult<RxDocument>> =>
  guard(async () => {
    const document = (await api<{ data: RxDocument }>(`${RX}/prescriptions/${id}/void`, { method: "POST", body: { reason } })).data;
    return { ok: true, message: "Prescription voided.", data: document };
  });

export { formatAge };
