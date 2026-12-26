import assert from "node:assert/strict";
import { beforeEach, describe, it } from "node:test";
import { changeRows } from "../../src/offline/changes.ts";
import type { Json } from "../../src/offline/data.ts";
import { Browser, FakeServer } from "./fakes.ts";

const VISITS = "/org/appointments";
const BILLS = "/org/bills";

let time: { now: number };
let server: FakeServer;
let browser: Browser;

const week = ["monday", "tuesday", "wednesday", "thursday", "friday", "saturday", "sunday"].map((day) => ({ day, is_open: true, opens_at: "00:00", closes_at: "23:59", sessions: [] }));
const chamber = (id: number, doctorId: number, doctor: string): Json => ({ id, name: `Room ${id}`, doctor_id: doctorId, doctor_name: doctor, fee: 800, is_active: true, slot_minutes: 10, daily_limit: 40, advance_days: 7, schedule: week });

const visitOf = (name: string, phone: string, date: string): Json => ({ chamber_id: 1, patient_name: name, patient_phone: phone, patient_age: 40, patient_gender: "female", date, visit_type: "new", status: "confirmed" });
const booking = (name: string, phone: string): Json => visitOf(name, phone, browser.engine.clock.today);

const bill = (extra: Json = {}): Json => ({
  request_key: crypto.randomUUID(),
  appointment_id: null,
  doctor_id: null,
  patient_name: "Rahela Khatun",
  patient_phone: "01711223344",
  items: [{ kind: "other", name: "Dressing", quantity: 2, unit_price: 150.5 }],
  discount: 0,
  pay_amount: 301,
  pay_method: "cash",
  ...extra,
});

const refusedWith = (status: number, field?: string) => (error: Json) => error.status === status && (field === undefined || field in error.errors);

async function make(body: Json, on = browser): Promise<number> {
  const answer = await on.ask("POST", BILLS, body);
  if (answer.is !== "json") throw new Error(`answered with ${answer.is}`);
  if (answer.status !== 201) throw Object.assign(new Error((answer.body as Json).message), { status: answer.status, ...(answer.body as Json) });
  return (answer.body as Json).id;
}

async function begin(on = browser): Promise<void> {
  await on.restart();
  await on.engine.turnOn(server.user, { name: "Chrome on Windows", version: "web" }, true);
  await on.engine.sync();
  assert.equal(on.engine.state.error, null);
  assert.equal(on.engine.state.ready, true);
}

beforeEach(() => {
  time = { now: Date.parse("2026-12-26T05:00:00Z") };
  server = new FakeServer(() => time.now);
  server.role = "organization";
  server.permissions = ["appointments.view", "appointments.manage", "appointments.status", "bills.manage"];
  server.chambers = [chamber(1, 11, "Dr. Karim"), chamber(2, 12, "Dr. Salma")];
  server.clinic = {
    doctor: undefined,
    organization: { id: 5, name: "Alpha Hospital", letterhead: { name: "Alpha Hospital", subtitle: "", address: "Sirajganj", phone: "", email: "", logo: null } },
    doctors: [{ id: 11, name: "Dr. Karim" }, { id: 12, name: "Dr. Salma" }],
    lab_tests: [{ id: 7, name: "CBC", price: 400 }],
    takes_bookings: true,
    booking_device: "Desk 1",
  };
  browser = new Browser(server, time);
});

describe("a clinic's front desk without internet", () => {
  it("books, calls, bills and prints, and sends all of it once", async () => {
    await begin();
    await browser.goOffline();
    await browser.json("POST", VISITS, booking("Rahela Khatun", "01711223344"));
    const { appointments, doctors } = await browser.page(VISITS);
    assert.deepEqual([appointments[0].doctor_id, appointments[0].doctor_name, appointments[0].serial_temporary], [11, "Dr. Karim", true]);
    assert.equal(doctors.length, 2);
    await browser.json("POST", `${VISITS}/queue/1/next`, {});
    assert.equal((await browser.page(`${VISITS}/queue`)).state.now, 1);

    const { appointment, methods } = await browser.page(`${BILLS}/new?appointment=${appointments[0].id}`);
    assert.deepEqual([appointment.fee, appointment.patient_age, appointment.fee_billed, methods.length], [800, "40 years", false, 1]);
    const id = await make(bill({ appointment_id: appointment.id, items: [{ kind: "consultation", name: "Doctor's fee", quantity: 1, unit_price: 800 }, { kind: "lab", lab_test_id: 7, name: "x", quantity: 9, unit_price: 1 }], pay_amount: 1000 }));

    const shown = (await browser.page(`${BILLS}/${id}`)).bill;
    assert.deepEqual([shown.number, shown.is_temporary, shown.total, shown.due, shown.doctor_name, shown.payments[0].method], ["7K4M-0001", true, 1200, 200, "Dr. Karim", "Cash"]);
    const receipt = await browser.page(`${BILLS}/${id}/receipt?paper=a5`);
    assert.deepEqual([receipt.component, receipt.letterhead.name, receipt.narrow], ["Org/Bills/Receipt", "Alpha Hospital", false]);
    assert.deepEqual((await browser.page(VISITS)).bills, [{ id, appointment_id: appointments[0].id, due: 200 }]);

    await browser.goOnline();

    assert.equal(browser.engine.state.waiting, 0);
    const [saved] = server.all("patient_bill");
    assert.equal(server.all("patient_bill").length, 1);
    assert.equal(saved.data.appointment_uuid, server.all("appointment")[0].uuid);
    server.online = false;
    const after = (await browser.page(`${BILLS}/${id}`)).bill;
    assert.deepEqual([after.number, after.temporary_number, after.is_temporary], ["B-00001", "7K4M-0001", false]);
    for (const search of ["7k4m-0001", "B-1", "1", "rahela"]) assert.equal((await browser.page(`${BILLS}?search=${search}`)).bills.length, 1, search);
  });

  it("takes cash only, by the rights of the person and the clinic's own prices", async () => {
    await begin();
    await browser.goOffline();
    await assert.rejects(make(bill({ pay_method: "bkash" })), refusedWith(422, "pay_method"));
    await assert.rejects(make(bill({ discount: 1, pay_amount: 300 })), refusedWith(422, "discount"));
    await assert.rejects(make(bill({ pay_amount: 302 })), refusedWith(422, "pay_amount"));
    await assert.rejects(make(bill({ items: [] })), refusedWith(422, "items"));
    await assert.rejects(make(bill({ items: [{ kind: "lab", lab_test_id: 99, name: "x", quantity: 1, unit_price: 1 }] })), refusedWith(422));
    await assert.rejects(browser.json("POST", `${BILLS}/${await make(bill())}/refunds`, { amount: 1 }), refusedWith(503));
    server.permissions = ["appointments.view"];
    await browser.goOnline();
    time.now += 2 * 3_600_000;
    await browser.engine.sync();
    await browser.goOffline();
    await assert.rejects(make(bill()), refusedWith(403));
  });

  it("makes one bill of a double click, and never gives a number twice", async () => {
    await begin();
    await browser.goOffline();
    const twice = bill();
    assert.equal(await make(twice), await make(twice));
    await browser.restart();
    const next = await make(bill());
    assert.equal((await browser.page(`${BILLS}/${next}`)).bill.number, "7K4M-0002");
  });

  it("does not take the doctor's fee of a visit twice", async () => {
    await begin();
    await browser.goOffline();
    await browser.json("POST", VISITS, booking("Rahela Khatun", "01711223344"));
    const [visit] = (await browser.page(VISITS)).appointments;
    const fee = () => bill({ appointment_id: visit.id, items: [{ kind: "consultation", name: "Doctor's fee", quantity: 1, unit_price: 800 }], pay_amount: 800 });
    await make(fee());
    await assert.rejects(make(fee()), refusedWith(422, "items"));
  });

  it("gives serials only on the computer that was chosen for it", async () => {
    server.clinic!.takes_bookings = false;
    server.put("appointment", { ...visitOf("Waiting Person", "01711000009", "2026-12-26"), status: "pending", serial: null, reference: "APT-1" });
    await begin();
    await browser.goOffline();
    await assert.rejects(browser.json("POST", VISITS, booking("Rahela Khatun", "01711223344")), (error: Error) => error.message.includes("Desk 1"));
    const [waiting] = (await browser.page(VISITS)).appointments;
    await assert.rejects(browser.json("PATCH", `${VISITS}/${waiting.id}/status`, { status: "confirmed" }), refusedWith(422));
    // Money can be taken everywhere.
    await make(bill());

    server.clinic!.takes_bookings = true;
    await browser.goOnline();
    time.now += 60_000;
    await browser.engine.sync();
    await browser.goOffline();
    await browser.json("POST", VISITS, booking("Rahela Khatun", "01711223344"));
  });

  it("keeps the money of a visit that was refused", async () => {
    await begin();
    await browser.goOffline();
    await browser.json("POST", VISITS, booking("Rahela Khatun", "01711223344"));
    const [visit] = (await browser.page(VISITS)).appointments;
    await make(bill({ appointment_id: visit.id }));
    server.refuse.set("appointment", { status: "rejected", code: "invalid", message: "This chamber is closed." });
    await browser.goOnline();
    assert.equal(server.all("patient_bill").length, 0);

    const refused = browser.engine.records.waiting().find((change) => change.type === "appointment")!;
    assert.equal(changeRows(browser.engine.records, "/org").find((row) => row.type === "appointment")?.href, `/org/appointments/${visit.id}/edit`);
    await browser.engine.db.change(() => browser.engine.records.discard(refused.type, refused.uuid));
    await browser.engine.sync();

    const [saved] = server.all("patient_bill");
    assert.deepEqual([saved.data.appointment_uuid, saved.data.paid, browser.engine.state.waiting], [null, 301, 0]);
  });

  it("asks the server while there is internet, with the server's ids", async () => {
    await begin();
    await browser.goOffline();
    await browser.json("POST", VISITS, booking("Rahela Khatun", "01711223344"));
    const [visit] = (await browser.page(VISITS)).appointments;
    const local = await make(bill());
    await browser.goOnline();
    const online = { visit: server.all("appointment")[0].id, bill: server.all("patient_bill")[0].id };

    await browser.ask("POST", BILLS, bill({ appointment_id: visit.id }));
    await browser.ask("GET", `${BILLS}/new?appointment=${visit.id}`);
    await browser.ask("GET", `${BILLS}/${local}/receipt`);
    await browser.ask("POST", `${BILLS}/${local}/refunds`, { amount: 1 });

    const [made, form, receipt, refund] = server.site.slice(-4);
    assert.equal(made.body?.appointment_id, online.visit);
    assert.equal(form.query?.appointment, online.visit);
    assert.equal(receipt.path, `${BILLS}/${online.bill}/receipt`);
    assert.equal(refund.path, `${BILLS}/${online.bill}/refunds`);
  });

  it("shows what is kept and says what needs the internet", async () => {
    await begin();
    await browser.goOffline();
    assert.equal((await browser.page("/org")).component, "Org/Appointments/Index");
    assert.equal((await browser.page("/org/staff")).component, "Org/Offline");
    assert.match((await browser.page("/org/day-closing")).reason, /other computers/);
  });

  it("lets go of bills after 90 days, but not of those that were never sent", async () => {
    server.put("patient_bill", { number: "B-00001", patient_name: "Old", total: 1, paid: 1, refunded: 0, items: [], payments: [], created_at: "2026-08-01T10:00:00+06:00" });
    await begin();
    await browser.goOffline();
    assert.equal((await browser.page(BILLS)).bills.length, 0);
    await make(bill());
    assert.equal((await browser.page(BILLS)).bills.length, 1);
  });
});
