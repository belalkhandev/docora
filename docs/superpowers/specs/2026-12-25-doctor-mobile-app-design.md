# Docora Doctor mobile app: design and plan

**Status:** waiting for approval
**Screens:** artifact "Docora Doctor mobile app: full UI (doctor and assistant)", https://claude.ai/artifact/UZQ56Fmek2cQvZxiGgkvLX
**Server:** Docora `/api/v1`, needs PR #24

## Goal

Doctors and their assistants run a chamber day from a phone: see the serial list, call patients in, book visits, find
patients and write prescriptions. It must feel fast on a cheap Android phone with a weak connection.

## Not in version 1

- Patient screens (same app, later: see `2026-12-26-clinic-and-one-app-design.md`)
- Paying Docora in the app. The app shows the plan status only; payment stays on the website because Apple and Google have
  their own rules for selling subscriptions
- Writing without internet. Saved data can be read offline; changes need a connection
- Blog, SMS top-ups, SMS sending, clinic (organization) accounts

## Approaches considered

| Approach | Trade-off |
| --- | --- |
| **Flutter (chosen)** | Compiled, smooth on cheap phones, one codebase, already installed. Dart is a new language for the project |
| React Native | Same language as the website. Start-up and long lists need more care on cheap phones |
| Kotlin + Swift | Fastest possible. Every screen is built and fixed twice |

## How it stays fast

- Every list opens from data saved on the phone, then refreshes in the background
- Lists load in pages; search waits for a short pause in typing
- Status changes show at once and roll back with a message if the server refuses
- Targets, measured in a release build on a real budget Android phone: saved home screen visible within 2 seconds of a cold
  start, no visible stutter while scrolling 100 visits

## App structure

Separate repository `docora-doctor-app`. Android 8+ and iOS 15+. Bangla and English.

| Part | Choice |
| --- | --- |
| State | Riverpod |
| Navigation | go_router |
| Network | dio, with the token added in one place |
| Saved data | sqflite (SQLite), saved responses by key |
| Token | flutter_secure_storage |
| Push | firebase_messaging (phase 4) |

Folders: `lib/core` (network, database, theme, shared widgets) and `lib/features/<name>` with `data` and `ui` in each.
Theme from the design: Plus Jakarta Sans with Noto Sans Bengali, blue `#0B63F6`, text `#14171F`, muted `#6B7280`, line
`#DDE1E8`, soft blue `#E3EDFF`. Fonts are bundled, not downloaded.

## Security

- Patient data is saved on the phone, so logging out deletes the database and the token, and calls `DELETE /me/devices`
  before `POST /auth/logout`
- A 401 from the server signs the user out and clears the phone
- Screens show only what `permissions` from `GET /auth/me` allows; the server still checks every request
- Notifications on a locked phone never show a diagnosis or phone number
- Release builds accept HTTPS only

## What the server still needs

Already there: sign in, `GET /auth/me` (role, chambers, permissions), visits, stats, booking, patients, vitals, prescriptions,
templates, medicines, pad settings. PR #24 adds profile, chambers, assistants and devices.

| New API | Why | Phase |
| --- | --- | --- |
| `GET /doctor/queue/{chamber}`, `POST /doctor/queue/{chamber}/next`, `/call/{appointment}`, `/recall` | "Now in the room" and "Call in". Reuses `QueueService` | 1 |
| Vitals, family and main patient on `GET /doctor/rx/patients/{id}` | As on the website's new patient page | 1 |
| Forgot password: request code, set new password | The design has it; Docora has no reset yet. Sent by SMS with the existing code service | 1 |
| `GET /doctor/rx/prescriptions/{id}/pad` | Everything needed to draw the printed prescription | 2 |
| `GET /notifications`, read, read all | The bell. Reuses `NotificationFeed` | 4 |
| Sending push to `device_tokens` | New booking alert on the phone | 4 |
| `GET /doctor/plan` | Plan name and days left | 4 |

## Differences from the design

- **No show:** the server has no such status, only pending, confirmed, completed and cancelled. The button is left out of
  version 1
- **"In room"** means the patient called last who is not completed yet
- **"Follow-up due" filter:** needs a server filter; left out until phase 2
- The "Doctor: Home (previous)" screen is not built

## Build phases

### Phase 1: the chamber day
Splash, sign in, forgot password, home, visits, book visit, patients, patient profile with vitals, account, language.

1. Server: queue, patient overview and password reset APIs, with tests and `openapi.yaml`, on their own branch and PR
2. App project, theme, fonts, icons, header and bottom navigation, Bangla and English text
3. Network layer, sign in, secure token, sign out that clears the phone
4. Saved database and the "show saved, then refresh" pattern, used by every list
5. Home with chamber switch, now in the room, call in
6. Visits with search, tabs, chamber filter, status changes and paging
7. Book visit: patient, chamber, date, time, visit type, confirmation
8. Patients and patient profile: search, add, edit, delete, vitals, family, past visits
9. Account, language, and a check on an iPhone simulator and a real Android phone

**Done when** a doctor and an assistant can each sign in, run one full chamber day on the local site, and see saved data
with the internet off.

### Phase 2: prescriptions
Start, pad with dynamic sections, medicine search, dose and duration, safety check, templates, follow-up, preview, finalize,
amend, void, delete, list with chamber filter, history while writing, next patient, PDF with barcode, QR code and logo, share.
Drafts save to the server as the doctor types.

### Phase 3: assistants
Assistant home, booking, drafts sent to the doctor, drafts to review, invite and permissions, pad settings, chambers, profile
with several specialties.

### Phase 4: release
Push notifications, notification list, plan status, app icons and store images, test release to a few doctors, then Google Play
and the App Store.

## Testing

- App: unit tests for parsing, saved data and permissions; widget tests for sign in, home, visits and booking
- Server: Pest feature tests for every new route, including an assistant without the permission and another doctor's records
- By hand on a simulator and a real phone at the end of every phase, in both languages

## Most likely to go wrong

1. Weak connection during booking: tapping twice must not book twice
2. An assistant's permission or chamber is removed while signed in: the app must follow the new rights on the next request
3. Two phones calling patients in the same chamber: the list must follow the server, not the phone
4. Long Bangla names and 11-digit numbers on a small screen
5. The phone's clock or time zone is wrong: "today" comes from the server

## Needed from Ashraful and Belal

- PR #24 merged, and confirmation that nobody has started this app elsewhere
- A repository for the app
- An Android phone for speed testing
- By phase 4: a Firebase project, a Google Play account, an Apple Developer account and a live server with HTTPS
