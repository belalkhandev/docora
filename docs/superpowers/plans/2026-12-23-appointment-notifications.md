# Appointment Notifications Implementation Plan

**Goal:** A live bell in the panel header for new appointments.

**Architecture:** A new `Notifications` module. A queued job stores one Laravel database notification per recipient, then broadcasts an empty signal through Reverb. The browser reloads a small JSON endpoint that rechecks access.

**Tech Stack:** Laravel Reverb, `pusher-js`, React/Inertia, Pest.

**Spec:** `docs/superpowers/specs/2026-12-23-appointment-notifications-design.md`

## Global constraints

- Notification rows and signals hold no patient details.
- A Reverb failure never fails a booking.
- `composer.lock` must stay installable on PHP 8.3 (CI).

## Review focus

- A retried job must not create duplicate notifications.
- An organization user with several organizations sees only the current one.
- A signal missed while offline is picked up on reconnect.
- Removed access hides old rows and their unread count.
- A user cannot mark someone else's notification read.

## Tasks

- [x] **1. Store and signal.** Reverb install and config, `notifications` table, `NewAppointment` notification, `NotificationsChanged` event on `private-users.{id}.notifications`, `AppointmentRecipients`, `NotifyNewAppointment` job. Dispatched from `AppointmentWriter::persist` and, for first-time records dated today or later, `AppointmentSyncer::store`. Tests: every recipient rule, every trigger, retry, broadcast failure, channel access.
- [x] **2. Read API.** `GET /notifications`, `POST /notifications/{id}/read`, `POST /notifications/read-all`, and the shared Inertia prop `notifications` (null hides the bell). Tests: contents, links per role, read state, revoked access.
- [x] **3. Bell.** `src/lib/realtime.ts`, `src/lib/use-notifications.ts`, `src/components/layout/notification-bell.tsx`, placed in `panel-shell.tsx`. Verified in a browser.
- [x] **4. Hosting.** `.env.example` and a VPS / Google Cloud section in `DEPLOY.md`.
