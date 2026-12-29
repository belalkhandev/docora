import { blankToNull, int, lower, mobile, text, type Json, type Rec } from "./data.ts";
import { idOf, pick, type Desk } from "./desk.ts";
import { newestFirst } from "./records.ts";
import { searchIn } from "../lib/search.ts";

const METHODS: Record<string, string> = { cash: "Cash", bkash: "bKash", nagad: "Nagad", card: "Card" };
const money = (value: unknown): number => Math.round((Number(value) || 0) * 100) / 100;
const isPrice = (value: unknown, most = Number.POSITIVE_INFINITY) => text(value) !== "" && Number(value) >= 0 && Number(value) <= most && money(value) === Number(value);

/** The bills of a clinic. New ones can be made without internet, for cash. Everything else about a bill needs the server. */
export class BillsDesk {
  private readonly desk: Desk;

  constructor(desk: Desk) {
    this.desk = desk;
  }

  private get records() {
    return this.desk.records;
  }

  readonly methods = Object.entries(METHODS).map(([value, label]) => ({ value, label }));

  private due({ data }: Rec): number {
    return data.cancelled_at ? 0 : money(data.total - data.paid);
  }

  private state(bill: Rec): string {
    if (bill.data.cancelled_at) return "cancelled";
    return this.due(bill) > 0 ? "due" : "paid";
  }

  row(bill: Rec): Json {
    const { data } = bill;
    return {
      id: idOf(bill),
      number: data.number ?? data.temporary_number,
      temporary_number: data.number ? data.temporary_number : null,
      /** The clinic's own number comes from the server. */
      is_temporary: !data.number,
      state: this.state(bill),
      ...pick(data, ["patient_name", "patient_phone", "doctor_name", "total", "paid", "created_at"]),
      due: this.due(bill),
    };
  }

  show(bill: Rec): Json {
    const { data } = bill;
    return {
      ...this.row(bill),
      ...pick(data, ["patient_age", "patient_gender", "subtotal", "discount", "discount_reason", "refunded", "cancelled_at", "cancelled_by", "cancel_reason"]),
      appointment_id: idOf(this.records.byUuid("appointment", data.appointment_uuid)),
      fee_also_on: [],
      held: money(data.paid - data.refunded),
      created_by: data.made_by ?? null,
      items: data.items.map((item: Json, index: number) => ({ id: item.id ?? index + 1, ...pick(item, ["name", "quantity", "unit_price", "amount"]), lab_status: null })),
      payments: data.payments.map((payment: Json, index: number) => ({ id: payment.id ?? index + 1, ...pick(payment, ["is_refund", "amount", "reference", "note", "by", "created_at"]), method: METHODS[payment.method] ?? payment.method })),
    };
  }

  list(query: Json): { data: Json[]; meta: Json } {
    const search = lower(query.search);
    const sequence = /^(?:b-?)?0*(\d{1,9})$/.exec(search)?.[1];
    const { clock } = this.desk.engine;
    const found = this.records.all("patient_bill").filter((bill) => {
      const { data } = bill;
      const day = clock.dayOf(data.created_at);
      return (
        (!query.state || this.state(bill) === query.state) &&
        (!query.from || day >= query.from) &&
        (!query.to || day <= query.to)
      );
    });
    const isNumber = ({ number }: Json) => sequence !== undefined && number && int(String(number).replace(/\D/g, "")) === int(sequence);
    const searched = ({ data }: Rec) => [data.patient_name, data.patient_phone, data.temporary_number, isNumber(data) ? search : null];
    const page = this.desk.page(searchIn(found.sort(newestFirst), search, searched), query, 20);
    return { ...page, data: page.data.map((bill) => this.row(bill)) };
  }

  private ofVisit(visit: Rec): Rec[] {
    return this.records.of("patient_bill", "appointment_uuid", visit.uuid).filter(({ data }) => !data.cancelled_at);
  }

  /** The live bills of the visits on a page. */
  forVisits(ids: number[]): Json[] {
    return ids.flatMap((id) => {
      const visit = this.records.find("appointment", id);
      return visit ? this.ofVisit(visit).map((bill) => ({ id: idOf(bill), appointment_id: id, due: this.due(bill) })) : [];
    });
  }

  private feeBill(visit: Rec): Rec | undefined {
    return this.ofVisit(visit).find(({ data }) => data.items.some((item: Json) => item.kind === "consultation"));
  }

  /** What a new bill starts with when it is made from a visit. */
  prefill(visit: Rec): Json {
    const { data } = visit;
    const chamber = this.desk.chamber(data.chamber_id);
    const [age, unit] = int(data.patient_age) > 0 ? [data.patient_age, "years"] : int(data.patient_age_months) > 0 ? [data.patient_age_months, "months"] : [int(data.patient_age_days), "days"];
    return {
      id: idOf(visit),
      ...pick(data, ["reference", "patient_name", "patient_phone", "patient_gender"]),
      doctor_id: chamber?.doctor_id ?? null,
      doctor_name: chamber?.doctor_name ?? "",
      patient_age: `${age} ${unit}`,
      fee_billed: this.feeBill(visit) !== undefined,
      prescribed: [],
      fee: (data.visit_type ?? "new") === "new" ? (chamber?.fee ?? null) : null,
    };
  }

  /** The server's `PatientBillService::create`, by the rules for bills made without internet. */
  async create(body: Json): Promise<Rec> {
    const { desk } = this;
    desk.needs(desk.can("bills.manage"));
    const refuse = (key: string, field: string, values = {}) => desk.refusal(key, field, values);
    const name = text(body.patient_name);
    if (!name) throw refuse("name_needed", "patient_name");
    if (name.length > 120) throw refuse("too_long", "patient_name");
    const phone = blankToNull(body.patient_phone);
    if (phone && !/^\+?\d{10,15}$/.test(phone)) throw refuse("phone_wrong", "patient_phone");
    if (text(body.patient_age).length > 30) throw refuse("too_long", "patient_age");
    if (text(body.discount_reason).length > 255) throw refuse("too_long", "discount_reason");

    const items = this.items(body.items);
    const subtotal = money(items.reduce((sum, item) => sum + item.amount, 0));
    const discount = Number(body.discount ?? 0);
    if (discount > 0) {
      if (!desk.can("bills.adjust")) throw refuse("no_discount", "discount");
    }
    if (!isPrice(discount, subtotal)) throw refuse("discount_wrong", "discount");
    const total = money(subtotal - discount);
    const paid = Number(body.pay_amount ?? 0);
    if (!isPrice(paid, total)) throw refuse("paid_wrong", "pay_amount", { due: total });
    if (paid > 0 && (body.pay_method ?? "cash") !== "cash") throw refuse("cash_only", "pay_method");

    return desk.change(() => {
      // A second click, or a request whose answer never came.
      const made = this.records.byUuid("patient_bill", body.request_key);
      if (made) return made;

      const visit = this.records.find("appointment", body.appointment_id);
      if (body.appointment_id && !visit) throw desk.refusal("needs_internet", null, {}, 503);
      const fee = visit && items.some((item) => item.kind === "consultation") ? this.feeBill(visit) : undefined;
      if (fee) throw refuse("fee_billed", "items", { number: this.row(fee).number });
      const chamber = visit && desk.chamber(visit.data.chamber_id);
      const doctorId = visit ? (chamber?.doctor_id ?? null) : int(body.doctor_id) || null;
      const { user } = desk.profile;
      const now = desk.engine.clock.iso;

      return this.records.save(
        "patient_bill",
        {
          number: null,
          temporary_number: `${desk.engine.code}-${String(this.desk.db.count("bill_number")).padStart(4, "0")}`,
          appointment_uuid: visit?.uuid ?? null,
          doctor_id: doctorId,
          doctor_name: chamber?.doctor_name ?? desk.profile.doctors.find((doctor: Json) => doctor.id === doctorId)?.name ?? null,
          patient_name: name,
          patient_phone: phone && (mobile(phone) ?? phone),
          patient_age: blankToNull(body.patient_age),
          patient_gender: blankToNull(body.patient_gender),
          items,
          subtotal,
          discount,
          discount_reason: discount > 0 ? blankToNull(body.discount_reason) : null,
          total,
          paid,
          refunded: 0,
          payments: paid > 0 ? [{ is_refund: false, method: "cash", amount: paid, reference: null, note: null, by: user.name, received_by: user.id, created_at: now }] : [],
          created_by: user.id,
          made_by: user.name,
          cancelled_at: null,
          cancelled_by: null,
          cancel_reason: null,
          created_at: now,
        },
        body.request_key,
      );
    });
  }

  private items(rows: unknown): Json[] {
    if (!Array.isArray(rows) || rows.length === 0 || rows.length > 50) throw this.desk.refusal("items_needed", "items");
    return rows.map((row: Json, index) => {
      if (row.kind === "lab") {
        const test = this.desk.profile.lab_tests.find((item: Json) => item.id === row.lab_test_id);
        if (!test) throw this.desk.refusal("test_gone", `items.${index}.name`);
        return { kind: "lab", lab_test_id: test.id, name: test.name, quantity: 1, unit_price: Number(test.price), amount: money(test.price) };
      }
      const name = text(row.name);
      const quantity = int(row.quantity);
      const isRight = ["consultation", "other"].includes(row.kind) && name !== "" && name.length <= 150 && quantity >= 1 && quantity <= 999 && isPrice(row.unit_price, 1_000_000);
      if (!isRight) throw this.desk.refusal("item_wrong", `items.${index}.name`);
      return { kind: row.kind, name, quantity, unit_price: Number(row.unit_price), amount: money(quantity * Number(row.unit_price)) };
    });
  }
}
