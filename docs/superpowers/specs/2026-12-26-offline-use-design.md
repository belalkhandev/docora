# Offline use with sync: design and plan

**Status:** approved 26 December 2026
**Agreed by the owner, 26 December 2026:** the app and the website stay usable without internet and send their changes when
the connection returns. Order: doctor and assistant app, doctor website, clinic front desk.
**Replaces:** "Writing without internet" under what is left out in `2026-12-25-doctor-mobile-app-design.md`

## Goal

A chamber keeps working when the internet drops. Nobody loses a prescription, sees another person's data, or hands a patient
a number that later changes without anyone noticing.

## What we have

| Part | Today |
| --- | --- |
| Mobile app | Shows screens it has opened before. Every change needs the server |
| Website | Needs the server for every page |
| Server | `app/Modules/Desktop`: devices, a change log, pull and push for patients, appointments, prescriptions, templates and print settings, plus the medicine list in pages. See `docs/desktop-sync.md` |

The server part was made for Docora Desktop. No device is registered in the local database, so it has tests but we have not
seen it in real use. Reading it against this goal found gaps, which step 1 closes.

## Approaches considered

| Approach | Trade-off |
| --- | --- |
| **Extend the existing sync (chosen)** | Reuses the change log, conflict answers and tests. One set of rules for desktop, phone and browser |
| Save failed requests and repeat them later | Little work. Breaks when a later change needs the id of something not created yet, and cannot show a conflict |
| A sync product from another company | Less to build. Patient data goes through one more party, with a monthly cost and rules written twice |

## What works offline

| Work | Offline | Notes |
| --- | --- | --- |
| Patients: search, open, add, edit | Yes | Deleting needs internet |
| Vitals | Yes | Not in the sync yet; added in step 1 |
| Visits: list, book, change status | Yes | The serial is temporary until sync |
| Prescriptions: write, save, print, share, follow-up | Yes | Assistants can draft but not finalize, as today |
| Medicine search, dosage, allergy warning | Yes | From the list on the device, about 60,000 medicines |
| Templates and print settings | Yes | |
| Amend, void or delete a prescription | No | Changes a paper the patient already holds |
| Clinic cash bills | Step 4 | Temporary number |
| First sign-in, SMS, online payments, subscriptions | No | |
| Online bookings arriving, live serial screen across devices | No | Shown again after reconnecting |
| Lab report upload, patient pages, clinic setup, admin | No | Can be looked at later if clinics ask |

## Rules

**Saving.** Offline-capable work is always written to the device first, then sent. The screen does not wait for the internet.

**Numbers.** Each device has a 4 character code from the server.

- Prescription: `RX-A7K2-000012`. This number is final. It is printed and never changes
- Serial: shown as "Temporary 5". The server gives the real one at sync. If it differs, staff see a list of patients to tell
- Bill: `A7K2-0012` printed as "Temporary receipt". The clinic's own number is added at sync, and both can be searched

**The same record changed in two places.** The server keeps its copy and the device keeps its own. The person sees both and
picks one. Nothing is dropped silently. A finalized prescription never goes back to draft.

**What people see.** A line on every screen: "Offline, 3 changes waiting", "Sending", or "All saved". Tapping it lists each
change and any the server refused, with the reason and a way to fix it.

**Permissions.** The server checks the person's current permissions again for every change it receives. If a permission was
removed while they were offline, the change is refused and stays visible on the device.

**How long.** A device works offline for up to 7 days, then asks for a connection before new work. Waiting changes are kept.
If the subscription ends while offline, changes made before it ended are still accepted.

**Signing out.** With changes waiting, the app says so and offers to send them first. Signing out clears the device.

## Protecting patient data

- **Phone:** the database is encrypted, its key is in the phone's protected storage, and it is left out of backups. The app
  asks for fingerprint, face or a PIN after 5 minutes away
- **Website:** off by default. A doctor turns it on with "This is my own computer". A browser cannot protect data from someone
  who can use that computer account, and the page says so. It keeps the last 90 days of patients
- **Lost device:** it is removed from the Devices page. Access stops at once; the data on it is erased when it next connects.
  Until then the phone lock and encryption protect it

## Step 1. Server: make the sync ready

- **Assistants.** The sync allows doctors only. Assistants get it with their own permissions and chambers applied to both
  pull and push. When their chambers or permissions change, the device removes what they may no longer see
- **Same rules as online.** Push now writes a prescription's status and content directly. It must check content with
  `RxRules`, refuse to change one that is locked after its day, refuse finalizing by assistants, and complete the visit
- **Patient deletes and merges.** Tested so an offline prescription for a deleted patient is refused, not lost
- **Missed changes.** Change ids are given before a save completes, so a slower save can appear behind the device's cursor
  and be skipped. Pull must cover this
- **Conflict check.** It compares times to the second, so two edits in the same second pass. It moves to a version number
- **Sent twice.** If the answer is lost, the device sends again. Each change gets its own id so it is applied once
- **More data.** Vitals, chamber times, saved doses and medicine alternatives. Medicines changed by Docora admins, which
  today reach devices only when they belong to an organization
- **Device sign-up** from an existing app sign-in, without typing the password again
- `docs/desktop-sync.md` and the API document updated. Existing desktop calls keep working

**Done when:** tests cover every line above, with two devices and one website changing the same records.

## Step 2. Doctor and assistant app

- An encrypted database for records and waiting changes. Today's saved data is in the phone's cache folder, which the phone
  may empty when it is full, so waiting changes must not be kept there
- Records use the `uuid` everywhere, because one created offline has no server id yet
- Patients, visits, the writer, medicine search, allergy check and printing read from the device
- First download with progress: medicines, then patients and visits. Prescriptions older than a year open online
- Sync on reconnecting, on opening the app and after each change. Phones limit background work, so a closed app may wait
  until it is opened
- The status line, the waiting list, the "choose one" screen, and the app lock

**Done when:** in flight mode a new patient is booked, given vitals, prescribed for and printed; after reconnecting the
website shows all of it once. Also tested with the app closed mid-sync, a full phone, and a wrong phone clock.

## Step 3. Doctor website

- The site opens without internet in a browser where it was turned on, using a service worker and the browser's database
- The same work as the app, for doctors and assistants. Other pages say they need internet
- A new version of the site must not load while changes are waiting in an older format
- Needs HTTPS on the live server. Browsers may delete stored data, so we ask for lasting storage and warn if it is refused

**Done when:** the same story as step 2 passes in Chrome, Edge and Safari.

## Step 4. Clinic front desk

- Sync for a clinic, not only one doctor: its doctors, bookings and cash bills, limited by staff permissions
- One front desk device per clinic takes offline bookings by default, which avoids two people giving the same serial
- Offline bills are cash only. A bill and its payment are sent together. Refunds and cancelling a bill need internet. Discounts follow the same permission as online
- Day closing shows a warning while any known device still has bills to send

**Done when:** totals match after two devices make bills offline and sync in either order.

## Where this fits

Steps 1 and 2 come before the clinic and patient screens in the app (steps 4 and 5 of
`2026-12-26-clinic-and-one-app-design.md`), so those screens are built on the new storage once. Step 4 here comes after the
clinic screens.

## New packages, need approval

Encrypted database, connection check, and fingerprint/PIN lock for the app; a small browser database helper for the website.
Exact packages are checked and named at the start of each step.

## Our calls, please correct

- 7 days offline at most
- App lock after 5 minutes
- 90 days of patients on the website, one year of prescriptions on the phone
- Amend, void and delete need internet
- One offline front desk device per clinic
