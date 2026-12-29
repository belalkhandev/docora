import assert from "node:assert/strict";
import { beforeEach, describe, it } from "node:test";
import { FIRST_LOCAL_ID, addDays, ageLabel, canKeepMine, followUpDay, type Json, type Waiting } from "../../src/offline/data.ts";
import { Browser, FakeServer, drug, written } from "./fakes.ts";

const DAY = 86_400_000;
const RX = "/dashboard/rx-api";
const VISITS = "/dashboard/appointments";
const rahima = { name: "Rahima Khatun", phone: "01711000001", gender: "female", age: "42y" };

let time: { now: number };
let server: FakeServer;
let browser: Browser;

const booking = (name: string, phone: string, date = browser.engine.clock.today, extra: Json = {}): Json => ({
  chamber_id: 1,
  patient_name: name,
  patient_phone: phone,
  patient_age: 42,
  patient_gender: "female",
  date,
  visit_type: "new",
  status: "confirmed",
  ...extra,
});

const refusedWith = (status: number, field?: string) => (error: Json) => error.status === status && (field === undefined || field in error.errors);
const today = async (): Promise<Json[]> => (await browser.page(VISITS)).appointments;
const sent = (type: string) => server.all(type).map((row) => row.data);

async function begin(): Promise<void> {
  await browser.restart();
  await browser.engine.turnOn(server.user, { name: "Chrome on Windows", version: "web" });
  await browser.engine.sync();
  assert.equal(browser.engine.state.error, null);
  assert.equal(browser.engine.state.ready, true);
}

/** Books, examines, writes and saves for a new patient, all through the website's own requests. */
async function treat(): Promise<Json> {
  await browser.json("POST", VISITS, booking("Rahima Khatun", "01711000001"));
  const visit = (await today()).find((row) => row.patient_name === "Rahima Khatun");
  const { document } = await browser.page(`/dashboard/prescriptions/write?appointment=${visit?.id}`);
  await browser.json("POST", `${RX}/patients/${document.patient.id}/vitals`, { bp: "120/80", weight: "61" });
  const saved = await browser.json("PUT", `${RX}/prescriptions/${document.id}`, { content: written(), chamber_id: 1, date: browser.engine.clock.today, lock_version: document.lock_version });
  return browser.json("POST", `${RX}/prescriptions/${saved.id}/finalize`);
}

beforeEach(() => {
  time = { now: Date.parse("2026-12-26T05:00:00Z") };
  server = new FakeServer(() => time.now);
  browser = new Browser(server, time);
});

describe("without internet", () => {
  it("books, examines and prescribes for a new patient, and sends all of it once", async () => {
    await begin();
    await browser.goOffline();
    const rx = await treat();

    assert.deepEqual([rx.status, rx.number], ["finalized", "RX-7K4M-000001"]);
    const pad = await browser.json("GET", `${RX}/prescriptions/${rx.id}/pad`);
    assert.equal(pad.document.number, "RX-7K4M-000001");
    assert.ok(pad.doctor.signature);
    assert.equal(pad.chambers[0].address, "Road 4");
    const about = await browser.json("GET", `${RX}/patients/${rx.patient.id}`);
    assert.deepEqual([about.patient.name, about.vitals.length, about.prescriptions[0].number], ["Rahima Khatun", 1, "RX-7K4M-000001"]);
    const [visit] = await today();
    assert.deepEqual([visit.status, visit.serial_label, visit.serial_temporary], ["completed", 1, true]);
    browser.engine.count();
    assert.equal(browser.engine.state.waiting, 4);

    await browser.goOnline();

    assert.equal(browser.engine.state.waiting, 0);
    for (const type of ["patient", "appointment", "vital", "prescription"]) assert.equal(sent(type).length, 1, type);
    const [saved] = sent("prescription");
    assert.equal(saved.number, "RX-7K4M-000001");
    assert.equal(saved.patient_uuid, server.all("patient")[0].uuid);
    assert.equal(saved.appointment_uuid, server.all("appointment")[0].uuid);
    server.online = false;
    // The writer can stay open: its id still finds the prescription.
    assert.equal((await browser.json("GET", `${RX}/prescriptions/${rx.id}`)).number, "RX-7K4M-000001");
    assert.equal((await today())[0].serial_temporary, false);
  });

  it("sends the same change again when the browser was closed before the answer came", async () => {
    await begin();
    await browser.goOffline();
    await treat();
    server.online = server.loseAnswer = true;
    await browser.engine.sync();
    assert.ok(browser.engine.state.waiting > 0);

    await browser.restart();
    await browser.engine.sync();

    assert.equal(browser.engine.state.waiting, 0);
    for (const type of ["patient", "prescription", "appointment"]) assert.equal(sent(type).length, 1, type);
  });

  it("sends a change made after an unanswered one behind it", async () => {
    await begin();
    await browser.goOffline();
    const patient = await browser.json("POST", `${RX}/patients`, rahima);
    server.online = server.loseAnswer = true;
    await browser.engine.sync();
    server.online = false;
    await browser.json("PUT", `${RX}/patients/${patient.id}`, { ...rahima, city: "Sirajganj" });
    await browser.goOnline();

    assert.equal(browser.engine.state.waiting, 0);
    assert.equal(sent("patient")[0].city, "Sirajganj");
  });

  it("keeps the day of a birth date the server sends as a moment", async () => {
    const known = server.put("patient", { ...rahima, code: "PT-1", date_of_birth: "1995-11-19T18:00:00.000000Z" });
    await begin();
    await browser.goOffline();
    const { patient } = await browser.page(`/dashboard/prescriptions/patients/${known.id}`);
    assert.deepEqual([patient.date_of_birth, patient.age], ["1995-11-20", "31y 1m"]);

    await browser.json("PUT", `${RX}/patients/${known.id}`, { ...patient, city: "Dhaka" });
    await browser.goOnline();
    assert.equal(sent("patient")[0].date_of_birth, "1995-11-20");
  });

  it("does not double a patient the server knew, and the prescription follows them", async () => {
    await begin();
    await browser.goOffline();
    const known = server.put("patient", { ...rahima, code: "PT-1" });
    const rx = await treat();
    await browser.goOnline();

    assert.deepEqual(server.all("patient").map((row) => row.uuid), [known.uuid]);
    assert.equal(sent("prescription")[0].patient_uuid, known.uuid);
    server.online = false;
    // The id a page had before still opens the same person.
    assert.equal((await browser.page(`/dashboard/prescriptions/patients/${rx.patient.id}`)).patient.code, "PT-1");
  });

  it("reports a serial somebody else got meanwhile until the patient was told", async () => {
    await begin();
    await browser.goOffline();
    await browser.json("POST", VISITS, booking("Rahima Khatun", "01711000001"));
    server.put("appointment", { ...booking("Karim Mia", "01711000002"), serial: 1, reference: "APT-OTHER" });
    await browser.goOnline();

    await browser.restart();
    const [moved] = browser.engine.state.moved;
    assert.deepEqual([moved.name, moved.from, moved.to], ["Rahima Khatun", "1", "2"]);
    await browser.engine.told(moved);
    assert.deepEqual(browser.engine.state.moved, []);
  });

  it("stops new work after 7 days but keeps what waits", async () => {
    await begin();
    await browser.goOffline();
    await browser.json("POST", `${RX}/patients`, rahima);
    time.now += 8 * DAY;
    await browser.restart();

    assert.equal(browser.engine.state.needsConnection, true);
    await assert.rejects(browser.json("POST", `${RX}/patients`, { ...rahima, name: "Another" }), refusedWith(423));
    assert.equal((await browser.json("GET", `${RX}/patients?q=`)).length, 1);

    await browser.goOnline();
    assert.equal(browser.engine.state.needsConnection, false);
    assert.equal(sent("patient").length, 1);
  });

  it("stops new work when the computer's clock was turned back", async () => {
    await begin();
    time.now -= DAY;
    await browser.goOffline();
    await browser.restart();
    await assert.rejects(browser.json("POST", `${RX}/patients`, rahima), refusedWith(423));
  });

  it("follows the server's day when the computer's clock is wrong", async () => {
    // The browser's clock is three days behind the server's.
    server = new FakeServer(() => time.now + 3 * DAY);
    browser = new Browser(server, time);
    await begin();
    await browser.goOffline();
    assert.equal(browser.engine.clock.today, "2026-12-29");
    const rx = await treat();
    assert.deepEqual([rx.date, rx.finalized_at.slice(0, 10), rx.locked], ["2026-12-29", "2026-12-29", false]);
  });

  it("saves nothing by halves on a full disk, and goes on once there is room", async () => {
    await begin();
    await browser.goOffline();
    browser.store.full = true;
    await assert.rejects(browser.json("POST", `${RX}/patients`, rahima), refusedWith(507));
    assert.equal(browser.engine.records.all("patient").length, 0);
    assert.equal(browser.engine.records.waiting().length, 0);

    browser.store.full = false;
    assert.equal((await browser.json("POST", `${RX}/patients`, rahima)).code, "PT-7K4M-0001");
  });

  it("says when something needs the internet", async () => {
    const known = server.put("patient", { ...rahima, code: "PT-1" });
    await begin();
    await browser.goOffline();
    await assert.rejects(browser.json("DELETE", `${RX}/patients/${known.id}`), refusedWith(503));
    assert.equal((await browser.page("/dashboard/chambers")).component, "Dashboard/Offline");
  });

  it("moves a booking to another day with a new serial, and refuses a second one", async () => {
    await begin();
    await browser.goOffline();
    const tomorrow = addDays(browser.engine.clock.today, 1);
    await browser.json("POST", VISITS, booking("Karim Mia", "01711000002", tomorrow));
    await browser.json("POST", VISITS, booking("Rahima Khatun", "01711000001"));
    const [visit] = await today();

    await assert.rejects(browser.json("PUT", `${VISITS}/${visit.id}`, booking("Rahima Khatun", "01711000002", tomorrow)), refusedWith(422, "patient_phone"));
    await browser.json("PUT", `${VISITS}/${visit.id}`, booking("Rahima Khatun", "01711000001", tomorrow));

    assert.equal((await today()).length, 0);
    const { appointments } = await browser.page(`${VISITS}?view=upcoming`);
    assert.deepEqual(appointments.map((row: Json) => [row.patient_name, row.serial, row.expected_time]), [["Karim Mia", 1, "00:00"], ["Rahima Khatun", 2, "00:10"]]);
  });

  it("does not let a patient hold two bookings by reopening one or by changing the phone", async () => {
    await begin();
    await browser.goOffline();
    const mark = (id: number, status: string) => browser.json("PATCH", `${VISITS}/${id}/status`, { status });
    await browser.json("POST", VISITS, booking("Rahima Khatun", "01711000001"));
    await browser.json("POST", VISITS, booking("Karim Mia", "01711000002"));
    const [old, other] = await today();

    await mark(old.id, "cancelled");
    await browser.json("PUT", `${VISITS}/${old.id}`, booking("Rahima Khatun", "01711000001"));
    assert.deepEqual((await today()).map((row) => [row.patient_name, row.status, row.serial]), [["Rahima Khatun", "confirmed", 1], ["Karim Mia", "confirmed", 2]]);

    await mark(old.id, "cancelled");
    await browser.json("POST", VISITS, booking("Rahima Khatun", "1711000001"));
    await assert.rejects(mark(old.id, "confirmed"), refusedWith(422, "patient_phone"));
    await assert.rejects(browser.json("PUT", `${VISITS}/${old.id}`, booking("Rahima Khatun", "01711000001")), refusedWith(422, "patient_phone"));
    await assert.rejects(browser.json("PUT", `${VISITS}/${other.id}`, booking("Karim Mia", "01711000001")), refusedWith(422, "patient_phone"));
  });

  it("runs the queue", async () => {
    await begin();
    await browser.goOffline();
    await browser.json("POST", VISITS, booking("Rahima Khatun", "01711000001"));
    await browser.json("POST", VISITS, booking("Karim Mia", "01711000002"));
    await browser.json("POST", VISITS, booking("Abul Kashem", "01711000003", undefined, { visit_type: "report" }));
    const queue = async () => (await browser.page(`${VISITS}/queue`)).state;
    const state = await queue();
    assert.deepEqual([state.now, state.next, state.next_reports, state.waiting], [null, [1, 2], ["R-1"], 3]);

    await browser.json("POST", `${VISITS}/queue/1/next`, { series: "regular" });
    assert.deepEqual([(await queue()).now, (await queue()).next], [1, [2]]);
    time.now += 1000;
    const { today: rows } = await browser.page(`${VISITS}/queue`);
    await browser.json("POST", `${VISITS}/queue/1/call/${rows[2].id}`);
    assert.deepEqual([(await queue()).now, (await queue()).served], ["R-1", 2]);
  });
});

describe("two devices", () => {
  async function changedTwice(): Promise<{ id: number; change: Waiting }> {
    const known = server.put("patient", { ...rahima, code: "PT-1" });
    await begin();
    await browser.goOffline();
    await browser.json("PUT", `${RX}/patients/${known.id}`, { ...rahima, city: "Sirajganj" });
    server.put("patient", { city: "Dhaka" }, known.uuid);
    await browser.goOnline();
    assert.equal(browser.engine.state.problems, 1);
    return { id: known.id, change: browser.engine.records.waiting()[0] };
  }

  it("keeps my copy when chosen", async () => {
    const { change } = await changedTwice();
    assert.deepEqual([change.state, change.server?.city, change.data.city], ["conflict", "Dhaka", "Sirajganj"]);
    await browser.engine.db.change(() => browser.engine.records.sendAgain(change));
    await browser.engine.sync();
    assert.equal(sent("patient")[0].city, "Sirajganj");
    assert.equal(browser.engine.state.waiting, 0);
  });

  it("takes the server's copy when chosen", async () => {
    const { id, change } = await changedTwice();
    await browser.engine.db.change(() => browser.engine.records.useServers(change));
    await browser.engine.sync();
    assert.equal(sent("patient")[0].city, "Dhaka");
    assert.equal(browser.engine.records.find("patient", id)?.data.city, "Dhaka");
    assert.equal(browser.engine.state.waiting, 0);
  });

  it("never lets a draft replace a saved prescription", () => {
    const change = (mine: string, theirs: string) => ({ type: "prescription", data: { status: mine }, server: { status: theirs } }) as unknown as Waiting;
    assert.equal(canKeepMine(change("draft", "finalized")), false);
    assert.equal(canKeepMine(change("finalized", "draft")), true);
  });

  it("holds back what was written for a refused patient, and discarding removes all of it", async () => {
    await begin();
    await browser.goOffline();
    await treat();
    server.refuse.set("patient", { status: "rejected", code: "invalid", message: "The phone number is wrong." });
    await browser.goOnline();

    const refused = browser.engine.records.waiting().find((change) => change.state === "rejected");
    assert.deepEqual([refused?.type, refused?.message], ["patient", "The phone number is wrong."]);
    assert.equal(sent("prescription").length, 0);

    await browser.engine.db.change(() => browser.engine.records.discard("patient", refused?.uuid ?? ""));
    await browser.engine.sync();
    assert.equal(browser.engine.state.waiting, 0);
    assert.equal(sent("prescription").length, 0);
    server.online = false;
    // The booking was accepted, so the visit is confirmed again instead of completed.
    assert.equal((await today())[0].status, "confirmed");
  });

  it("asks the server for a newer copy before it calls a save too late", async () => {
    const known = server.put("patient", { ...rahima, code: "PT-1" });
    const rx = server.put("prescription", { patient_uuid: known.uuid, status: "draft", lock_version: 1, revision: 1, chamber_id: 1, date: "2026-12-26", content: written() });
    await begin();
    server.put("prescription", { lock_version: 2 }, rx.uuid);
    const saved = await browser.json("PUT", `${RX}/prescriptions/${rx.id}`, { content: written(), chamber_id: 1, date: "2026-12-26", lock_version: 2 });
    assert.deepEqual([saved.id, saved.lock_version], [rx.id, 3]);
  });
});

describe("the last 90 days", () => {
  const old = "2026-08-01";
  const rx = (patient: string, date: string) => ({ patient_uuid: patient, status: "finalized", number: `RX-${date}`, lock_version: 1, revision: 1, chamber_id: 1, date, finalized_at: `${date}T10:00:00+06:00`, created_at: `${date}T10:00:00+06:00`, content: written() });

  function seenOn(name: string, phone: string, date: string) {
    const moment = `${date}T10:00:00+06:00`;
    const patient = server.put("patient", { ...rahima, name, phone, code: name, created_at: moment });
    patient.data!.updated_at = moment;
    server.put("prescription", rx(patient.uuid, date));
    return patient;
  }

  it("keeps patients seen lately with all their prescriptions, and lets go of the others", async () => {
    seenOn("Old Patient", "01711000009", old);
    const known = seenOn("Rahima Khatun", "01711000001", old);
    server.put("prescription", rx(known.uuid, "2026-12-01"));
    await begin();

    const { records } = browser.engine;
    assert.deepEqual(records.all("patient").map((row) => row.data.name), ["Rahima Khatun"]);
    assert.deepEqual(records.all("prescription").map((row) => row.data.date).sort(), [old, "2026-12-01"]);
  });

  it("gets a patient back, with what was written for them, when they are booked again", async () => {
    const gone = seenOn("Old Patient", "01711000009", old);
    const [patient, prescription] = server.feed.slice();
    await begin();
    assert.equal(browser.engine.records.all("patient").length, 0);

    server.strangers = [patient, prescription];
    server.put("appointment", { ...booking("Old Patient", "01711000009"), serial: 1, reference: "APT-1" });
    await browser.engine.sync();

    assert.equal(browser.engine.records.all("patient")[0].uuid, gone.uuid);
    assert.equal(browser.engine.records.all("prescription").length, 1);
    const asked = server.requests.filter((route) => route.endsWith("/sync/patients")).length;
    server.put("patient", { city: "Dhaka" }, gone.uuid);
    await browser.engine.sync();
    assert.equal(server.requests.filter((route) => route.endsWith("/sync/patients")).length, asked);
  });

  it("does not let go of unsent work", async () => {
    const known = seenOn("Old Patient", "01711000009", "2026-10-10");
    await begin();
    await browser.goOffline();
    await browser.json("PUT", `${RX}/patients/${known.id}`, { ...rahima, name: "Old Patient", phone: "01711000009", city: "Dhaka" });
    browser.engine.db.meta("pruned");
    time.now += 6 * DAY;
    await browser.engine.db.change(() => browser.engine.records.prune());
    await browser.goOnline();
    assert.equal(sent("patient")[0].city, "Dhaka");
  });
});

describe("who the data belongs to", () => {
  it("erases everything when another person signs in, but never gives a number twice", async () => {
    await begin();
    await browser.goOffline();
    await treat();
    await browser.goOnline();
    const uid = browser.engine.db.meta("uid");
    await browser.engine.seen(9);

    await browser.restart();
    assert.deepEqual([browser.engine.state.on, browser.engine.records.all("patient").length], [false, 0]);
    const left = [...browser.store.tables.values()].flatMap((rows) => [...rows.keys()]);
    assert.deepEqual(left.sort(), ["next_id", "patient_number", "rx_number", "uid"]);

    await browser.engine.turnOn(server.user, { name: "Chrome", version: "web" });
    await browser.engine.sync();
    assert.equal(browser.engine.db.meta("uid"), uid);
    await browser.goOffline();
    const visit = await browser.json("POST", `${RX}/patients`, { ...rahima, name: "Karim Mia" });
    const draft = await browser.json("POST", `${RX}/prescriptions`, { patient_id: visit.id });
    await browser.json("PUT", `${RX}/prescriptions/${draft.id}`, { content: written(), chamber_id: 1, date: draft.date, lock_version: 1 });
    assert.equal((await browser.json("POST", `${RX}/prescriptions/${draft.id}/finalize`)).number, "RX-7K4M-000002");
  });

  it("keeps unsent work when the sign-in ended, and shows it only to the same person", async () => {
    await begin();
    await browser.goOffline();
    await browser.json("POST", `${RX}/patients`, rahima);
    server.online = server.signedOut = true;
    await browser.engine.sync();
    await browser.restart();
    assert.deepEqual([browser.engine.state.signedOut, browser.engine.answers, browser.engine.records.waiting().length], [true, false, 1]);

    server.signedOut = false;
    await browser.engine.seen(server.user);
    await browser.engine.sync();
    assert.equal(sent("patient").length, 1);
    assert.equal(browser.engine.answers, true);
  });

  it("erases a removed browser the next time it has internet", async () => {
    server.put("patient", { ...rahima, code: "PT-1" });
    await begin();
    server.removed = true;
    await browser.engine.sync();
    await browser.restart();
    assert.deepEqual([browser.engine.state.on, browser.engine.records.all("patient").length], [false, 0]);
  });

  it("knows the new chambers at once when the doctor changes what an assistant may see", async () => {
    server.role = "assistant";
    server.chambers = [];
    await begin();
    server.chambers = null;
    server.reset = true;
    await browser.engine.sync();
    assert.deepEqual(browser.engine.profile?.chambers.map((row: Json) => row.id), [1]);
  });

  it("gives an assistant the appointments and nothing about prescriptions", async () => {
    server.role = "assistant";
    server.permissions = ["appointments.view", "appointments.book"];
    await begin();
    await browser.goOffline();
    assert.equal((await browser.page(VISITS)).stats, null);
    assert.equal((await browser.page("/dashboard")).component, "Dashboard/Appointments/Index");
    assert.equal((await browser.page("/dashboard/prescriptions")).component, "Dashboard/Offline");
    await assert.rejects(browser.json("POST", VISITS, booking("Rahima Khatun", "01711000001")), refusedWith(403));
    assert.ok(!server.requests.some((route) => route.includes("bootstrap")));
  });
});

describe("a new version of the site", () => {
  it("downloads again in the new format, but keeps and sends unsent work", async () => {
    server.put("patient", { ...rahima, name: "Karim Mia", code: "PT-1" });
    await begin();
    await browser.goOffline();
    const rx = await treat();
    await browser.engine.db.change(() => browser.engine.db.setMeta("format", 0));
    await browser.restart();
    assert.equal(browser.engine.state.ready, false);
    assert.equal(browser.engine.records.all("patient").some((row) => row.data.name === "Karim Mia"), false);

    await browser.goOnline();
    assert.equal(sent("prescription")[0].number, rx.number);
    assert.equal(browser.engine.state.ready, true);
    assert.equal(browser.engine.records.all("patient").length, 2);
  });
});

describe("with internet", () => {
  it("lets the server answer what is read, after sending what waits, with the server's ids", async () => {
    await begin();
    await browser.goOffline();
    const patient = await browser.json("POST", `${RX}/patients`, rahima);
    assert.ok(patient.id >= FIRST_LOCAL_ID);
    server.online = true;
    browser.engine.cameOnline();

    assert.equal((await browser.ask("GET", `/dashboard/prescriptions/patients/${patient.id}`)).is, "server");
    assert.equal(sent("patient").length, 1);
    assert.equal(server.site.at(-1)?.path, `/dashboard/prescriptions/patients/${server.all("patient")[0].id}`);
  });

  it("answers itself when the server cannot be reached, and says so", async () => {
    await begin();
    server.online = false;
    assert.equal((await browser.page(VISITS)).component, "Dashboard/Appointments/Index");
    assert.equal(browser.engine.state.online, false);
  });

  it("opens the prescription that was chosen without internet, not the one the server had", async () => {
    const known = server.put("patient", { ...rahima, code: "PT-1" });
    const draft = () => server.put("prescription", { patient_uuid: known.uuid, status: "draft", lock_version: 1, revision: 1, chamber_id: 1, date: "2026-12-26", content: written() });
    const [first, second] = [draft(), draft()];
    await begin();
    await browser.router.learn({ component: "Dashboard/Prescriptions/Write", props: { document: { id: first.id } } });
    await browser.goOffline();
    assert.equal((await browser.page(`/dashboard/prescriptions/write/${second.id}`)).document.id, second.id);
    await browser.goOnline();

    const answer = await browser.ask("GET", "/dashboard/prescriptions/write");
    assert.deepEqual(answer, { is: "redirect", to: `/dashboard/prescriptions/write/${second.id}` });
    assert.equal((await browser.ask("GET", `/dashboard/prescriptions/write/${second.id}`)).is, "server");
    assert.equal((await browser.ask("GET", "/dashboard/prescriptions/write")).is, "server");
  });

  it("leaves everything to the server until the first download is done", async () => {
    await browser.restart();
    await browser.engine.turnOn(server.user, { name: "Chrome", version: "web" });
    assert.equal(browser.engine.answers, false);
  });
});

describe("the same rules as the server", () => {
  it("refuses a booking for a past day, a wrong number and a second time", async () => {
    await begin();
    await browser.goOffline();
    const book = (phone: string, date = browser.engine.clock.today) => browser.json("POST", VISITS, booking("A", phone, date));
    await assert.rejects(book("01711000001", "2026-12-25"), refusedWith(422, "date"));
    await assert.rejects(book("12"), refusedWith(422, "patient_phone"));
    await book("01711000001");
    await assert.rejects(book("+8801711000001"), refusedWith(422, "patient_phone"));
  });

  it("does not change a prescription saved on an earlier day, or with nothing on it", async () => {
    const known = server.put("patient", { ...rahima, code: "PT-1" });
    const rx = server.put("prescription", { patient_uuid: known.uuid, status: "finalized", number: "RX-1", lock_version: 2, revision: 1, chamber_id: 1, date: "2026-12-24", finalized_at: "2026-12-24T10:00:00+06:00", content: written() });
    await begin();
    await browser.goOffline();
    const body = (lock: number, content = written()) => ({ content, chamber_id: 1, date: "2026-12-24", lock_version: lock });
    assert.equal((await browser.json("GET", `${RX}/prescriptions/${rx.id}`)).locked, true);
    await assert.rejects(browser.json("PUT", `${RX}/prescriptions/${rx.id}`, body(2)), refusedWith(409));

    const draft = await browser.json("POST", `${RX}/prescriptions`, { patient_id: known.id });
    await assert.rejects(browser.json("PUT", `${RX}/prescriptions/${draft.id}`, body(9)), refusedWith(409));
    await assert.rejects(browser.json("POST", `${RX}/prescriptions/${draft.id}/finalize`), refusedWith(422, "content"));
  });

  it("finds medicines by brand and strength, used ones first, without hidden ones", async () => {
    server.drugs.push(drug(1, "Napa", "500 mg"), drug(2, "Napa Extend", "665 mg"), drug(3, "Ace", "500 mg"), drug(4, "Napa Hidden", "500 mg", { organization: 8 }));
    await begin();
    await browser.goOffline();
    const find = async (words: string) => (await browser.json("GET", `${RX}/drugs?q=${words}`) as Json[]).map((row) => row.brand);
    assert.deepEqual(await find("napa500"), ["Napa"]);
    assert.deepEqual(await find("nap"), ["Napa", "Napa Extend"]);
    assert.deepEqual(await find("paracet 500"), ["Ace", "Napa"]);

    await treat();
    assert.deepEqual(await find("paracet 500"), ["Napa", "Ace"]);
    const others = await browser.json("GET", `${RX}/drugs/alternatives?name=Napa 500 mg`);
    assert.deepEqual(others.items.map((row: Json) => row.brand), ["Ace"]);
  });

  it("offers the dose written last time, and the doctor's own default before it", async () => {
    server.drugs.push(drug(1, "Napa", "500 mg"));
    await begin();
    await browser.goOffline();
    await treat();
    const doses = async (age: number): Promise<Json[]> => (await browser.json("GET", `${RX}/dosage?name=Napa 500 mg&age=${age}`)).suggestions;
    assert.deepEqual((await doses(42)).map((row) => row.source), ["usual"]);
    assert.equal((await doses(5))[0].autofill, false);
    await browser.json("PUT", `${RX}/dosage-defaults`, { name: "Napa 500 mg", age: 42, steps: [{ frequency: "1+1+1" }] });
    assert.deepEqual((await doses(42)).map((row) => row.source), ["default", "usual"]);
  });

  it("catches an allergy to a medicine's class", async () => {
    server.drugs.push(drug(1, "Moxacil", "500 mg", { generic: "Amoxicillin", classes: ["Penicillin"] }));
    await begin();
    await browser.goOffline();
    const alerts = await browser.json("POST", `${RX}/safety-check`, { allergies: [{ text: "penicillin" }], medicines: [{ name: "Moxacil 500 mg", generic: "" }, { name: "Napa", generic: "Paracetamol" }] });
    assert.deepEqual(alerts.map((row: Json) => row.id), ["penicillin:Moxacil 500 mg"]);
  });

  it("copies a prescription for a follow-up that points back to it", async () => {
    await begin();
    await browser.goOffline();
    const rx = await treat();
    const next = await browser.json("POST", `${RX}/prescriptions/${rx.id}/follow-up`);
    assert.deepEqual([next.status, next.follow_up_of_id, next.content.medicines[0].name], ["draft", rx.id, "Napa 500 mg"]);
  });

  it("works out ages and follow-up days as the server does", () => {
    assert.deepEqual(
      [ageLabel("2021-09-26", "2026-12-26"), ageLabel("2026-10-31", "2026-12-30"), ageLabel("2026-12-23", "2026-12-26"), ageLabel("2026-10-22", "2026-12-26")],
      ["5y 3m", "1m 30d", "3d", "2m 4d"],
    );
    assert.equal(followUpDay({ followUp: { mode: "after", value: "1", unit: "month" } }, "2026-01-31"), "2026-02-28");
    assert.equal(followUpDay({ followUp: { mode: "after", value: "2", unit: "week" } }, "2026-12-26"), "2027-01-09");
  });
});
