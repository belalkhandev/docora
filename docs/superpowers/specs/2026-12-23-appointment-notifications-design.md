# Appointment notifications in the panel header

Status: approved and built

## Goal

Doctors, assistants and clinic staff see a new appointment in a bell dropdown in the panel header, without reloading the page.

## Approaches

| Approach | Trade-off |
|---|---|
| **Laravel Reverb (picked)** | Instant and free of outside services. Needs a process that is always running, which a VPS or Google Cloud VM allows. |
| Check every 15 seconds | Works on any host, but late by up to 15 seconds and sends requests all day. |
| Pusher or Ably | Instant with nothing to run, but adds an outside account and a possible bill. |

Reverb was picked because Docora will be hosted on a VPS or Google Cloud, not on shared hosting.

## Who is notified

- The doctor.
- The doctor's assistants who have `appointments.view` and are allowed that chamber.
- Active staff of the organization that runs the chamber, if they have `appointments.view`.
- Never the person who added the appointment in a panel or the desktop app. A booking from the public page notifies everyone above, whoever is signed in.

## What triggers it

- Bookings from the website and the app.
- Appointments added by the doctor, an assistant or clinic staff.
- Appointments synced from the desktop app for the first time, dated today or later.

## How it works

1. After the appointment is committed, a queued job works out the recipients and stores one Laravel database notification for each. The row holds the appointment id, not patient details.
2. The job broadcasts a "new notification" signal on each recipient's private channel. The signal carries no patient details.
3. The browser receives the signal and loads the latest notifications from the server. The server rechecks current access on every load, so removed staff stop seeing patient names.
4. A Reverb failure never blocks or fails a booking. While the connection is down, the bell checks the server every 60 seconds, and it catches up on reconnect.

## The bell

- Sits at the right end of the shared header in `src/components/layout/panel-shell.tsx`, for doctor, assistant and organization panels.
- Hidden for people who cannot view appointments.
- Shows an unread count and the latest 20 notifications: patient, status, chamber, date and how long ago. Clinic staff also see the doctor.
- Clicking a row marks it read and opens the appointment, or the appointments list for staff who cannot edit.
- "Mark all read" and "View all appointments".
- A new arrival also shows a short toast.

## Hosting

- Reverb and the queue worker both run permanently (Supervisor or systemd), with Nginx forwarding `wss://` to Reverb. The current cron-based queue worker would delay alerts by up to a minute.
- On Google Cloud, a Compute Engine VM fits this directly. Cloud Run cuts WebSocket connections at its request timeout (60 minutes at most) and needs Redis to share messages between several instances.
- `DEPLOY.md` gets a section for this setup.

## Tests

- Each recipient rule, including no access, the wrong chamber and the person who added it.
- Each trigger, including the desktop sync.
- Private channel access, read status, and hiding rows after access is removed.
- A booking still succeeds when Reverb is down.

## Not included

Sound, browser push, the admin panel, and alerts for cancellations or reschedules.
