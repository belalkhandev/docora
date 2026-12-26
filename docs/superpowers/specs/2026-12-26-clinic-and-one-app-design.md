# Clinics and one app for everyone: design and plan

**Status:** approved 26 December 2026
**Agreed by the owner:** one website and one mobile app for doctors, assistants, clinics and patients; clinics also get
patient fees with receipts, and lab bills with reports. Pharmacies join the same system later.
**Replaces:** "Patient app (separate app later)" in `2026-12-25-doctor-mobile-app-design.md`

## Goal

A clinic runs its whole day in Docora: add doctors, book patients, show serials, take money and hand over lab reports.
Everyone signs in to the same website and the same app and sees only their own screens.

## Who sees what

| Role | Signs in with | Home |
| --- | --- | --- |
| Doctor | Email or phone, password | Chamber day, prescriptions, patients |
| Assistant | Email or phone, password | The doctor's screens, limited by the doctor's permissions |
| Clinic staff | Email or phone, password | All clinic doctors, limited by staff role and permissions |
| Patient | Phone, SMS code | Booking, live serial, prescriptions, bills, reports |
| Pharmacy (later) | Email or phone, password | A new organization type, using the clinic staff and bill parts |

The server decides what each person may do on every request. The app only hides what they cannot use.
A doctor who is also a patient uses "Continue as patient" with their phone code; the two sign-ins stay separate.

## Approaches considered

| Approach | Trade-off |
| --- | --- |
| **One app, screens by role (chosen)** | One install, one release, shared code. The app is larger and a release affects everyone |
| Staff app and patient app | Smaller apps and separate releases. Two store listings to run, and people must pick the right one |
| One app per role | Simplest screens. Four or five apps to release and support |

## Step 1. Clinic website check (done 26 December 2026)

Walked as owner, Docora admin and front desk: add doctor, chamber, buy seats, approve, give seat, publish, add staff, book,
call, TV screen. Found and fixed:

- The seat menu opened in the wrong place and could not be clicked, so no doctor could get a seat
- The TV screen showed white numbers on a white background
- Specialty and degrees were "optional" when a clinic adds a doctor, but a profile cannot be published without them
- Booking needs an age but did not say so

Not walked: medicine import, clinical lists, SMS sending, public page editing, inviting a doctor who is already on Docora.

## Step 2. Clinic website gaps (built 26 December 2026)

1. **One TV screen for many doctors.** One link per clinic, showing each doctor's room, current and next serials. Serial
   numbers only, never patient names. The one-chamber screen stays.
2. **Pay online.** Seats and SMS balance through EPS, like doctors already do. A payment confirmed by EPS activates the
   seats without waiting for an admin. Manual payment stays, and a method without a configured number is not offered.

## Step 3. Money and lab

**Bills.** One bill has lines, and a line is a consultation, a lab test or another charge. Pharmacy medicines become one
more line type later, so nothing is rebuilt.

- Payments are recorded, not processed: cash, bKash, Nagad, card. The money goes straight to the clinic
- Part payment, due, discount and refund. A paid bill is never edited or deleted; a refund is a new entry
- Receipt on A5 and 80 mm paper, with the clinic letterhead
- Day closing: total per method and per staff member
- New permissions: take payments, give discounts and refunds, see money reports

**Lab.**

- Test list with prices, per clinic. A doctor's prescribed investigations can be turned into a bill
- Each test: ordered, sample taken, report ready, delivered
- The report is an uploaded PDF or photo in private storage. The patient and the ordering doctor can open it
- Typing results into forms and connecting lab machines are not in this version

## Step 4. Clinic in the app

New server API `/api/v1/org/*` with the website's permissions. Screens: today's serials for all doctors, call next, booking,
doctors and chamber times, add a doctor, take payment and share receipt, upload a lab report, staff, reports.
Staff who belong to several clinics can switch. The app is renamed from "Docora Doctor" to "Docora".
Medicine import, public page, letterhead and buying seats stay on the website.

## Step 5. Patients in the app

New server API for phone-code sign-in. Screens: find and book a doctor, my serial live, prescriptions with PDF, bills, lab
reports. A family that shares one phone number sees each member, as on the website today.

## Step 6. Release

Push notifications, a real Android phone and iPhone, a live HTTPS server, Google Play and App Store.

## Pharmacies (later, not in this plan)

A pharmacy is a new organization type. It reuses staff, permissions, bills, receipts and payments, and adds stock, purchase,
expiry dates and selling from a prescription. It will see a prescription only when the patient shows it.
Today's "Pharmaceutical company" type is for medicine makers and stays separate.

## Our calls, please correct

- Docora takes no share of patient fees and never holds clinic money
- Doctor shares and commissions are not calculated in the first version
- Admission, beds and operation theatre are not in this plan
