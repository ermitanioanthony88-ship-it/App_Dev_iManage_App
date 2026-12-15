# iManage — Web UI/UX Design Specification

**Document scope:** Web application only  
**Product:** iManage — Smart Room Manager  
**Audience:** Product owner, UI/UX designer, frontend/backend developers  
**Status:** Design direction and implementation-ready UX recommendations  
**Mobile app:** Intentionally separated into a future document; this specification focuses on responsive web.

---

## 1. Product overview

iManage is a smart room-management application for owners, managers, and receptionists who operate boarding houses, dormitories, small hotels, inns, beach houses, and larger hotels.

It helps users manage rooms, guest/tenant records, assignments, reservations, availability, cleaning, maintenance, room notes, reports, and operational alerts.

### Product design goal

Make everyday property operations understandable and quick for non-technical owners, while providing the information density and efficiency expected by front-desk staff in larger properties.

**Design principle:** *Simple at first glance; capable when needed.*

Avoid presenting every feature, setting, and data field at once. Prioritize immediate tasks, clear statuses, contextual actions, and progressive disclosure.

---

## 2. Existing interface review

The supplied screenshots show three current areas:

1. **Login**
   - Centered sign-in card on a pale background.
   - iManage wordmark and “Property Manager” descriptor.
   - Username/email and password fields.
   - Primary teal sign-in action.
   - Link to create a property account.
   - Calm, uncluttered appearance.

2. **Property registration**
   - Single-column page container with grouped sections.
   - Property information and administrator account.
   - Two-column form fields on desktop.
   - Clear section headings and required-field markers.

3. **Dashboard**
   - Dark navy sidebar and light content canvas.
   - Property name and administrator identity in the top bar.
   - Six summary cards.
   - New reservation action.
   - Recent reservations section.

### What is already working well

- Consistent navy, teal, and light neutral color direction.
- Clear separation between sidebar navigation and workspace.
- Sign-in screen is calm and focused.
- Registration fields are grouped logically.
- Dashboard summary cards are easy to scan.
- Labels and supporting descriptions reduce ambiguity.
- Property context is visible in the workspace.

### Recommended improvements

- Reduce the dashboard's reliance on large empty summary cards; use space for today's activity and operational attention items.
- Make room readiness and reservation status distinguishable.
- Use clear empty states with a useful next action, not only “No records yet.”
- Avoid showing advanced modules to users who do not need them; keep navigation consistent but allow role-based access and property-specific configuration.
- Ensure forms explain validation errors next to the relevant field and preserve entered data after errors.
- Add a visible **Forgot password?** link to the login form.
- Keep account recovery separate from property registration.
- Make account recovery and recovery-code instructions accessible without requiring the user to be logged in.
- Ensure the registration page is not excessively tall or difficult to navigate; use clearly grouped sections and a sticky or visible submit action where appropriate.
- Confirm that dashboard metrics have definitions and reflect the selected date/property scope.

---

## 3. Target users and UX needs

### A. Small hotel, inn, or beach-house owner

**Typical needs**
- Quickly see available and occupied rooms.
- Manage bookings and guest details.
- Know which rooms need cleaning or repairs.
- Receive reminders without constantly checking several pages.
- Use the system without specialized hotel-management training.

**UX direction**
- Prioritize a concise dashboard, room availability, reservation creation, and actionable alerts.
- Offer straightforward language and fewer advanced filters by default.
- Support property-specific operating rules and room types.

### B. Boarding-house or dormitory owner

**Typical needs**
- Manage long-stay occupants and room/bed assignments.
- Track occupancy periods and room history.
- Review recurring or monthly arrangements if supported by the business rules.
- Identify vacancies, cleaning needs, and maintenance issues.

**UX direction**
- Allow the property setup to configure room-based or bed/unit-based inventory.
- Use “Guest / Tenant” terminology where appropriate.
- Do not force nightly hotel concepts onto a long-stay property.

### C. Receptionist or front-desk staff in a larger hotel

**Typical needs**
- Perform check-in and check-out efficiently.
- Find reservations and guests quickly.
- Review room status and availability.
- Handle room changes and operational exceptions.
- Work with many records and concurrent activities.

**UX direction**
- Provide search, filters, keyboard-friendly forms, compact tables, calendar/grid views, and contextual quick actions.
- Use role-based permissions so staff see relevant tools without unnecessary administrative settings.

---

## 4. Information architecture

Recommended primary navigation:

- **Dashboard**
- **Rooms**
  - Room overview
  - Room types and pricing
  - Buildings / floors (optional, where configured)
  - Beds / units (where the property uses them)
- **Guests / Tenants**
- **Reservations**
  - Reservation list
  - Calendar
  - Check-in / check-out workflow
- **Housekeeping**
- **Maintenance**
- **Reports**
- **Property settings**

### Navigation guidance

- Keep primary navigation stable and predictable.
- Group secondary pages under their parent module.
- Use labels with familiar language; avoid unexplained technical terms.
- Show active navigation state clearly.
- Place property settings and account/security options in a lower-priority area.
- Do not expose pages a user cannot access; permission-denied pages should not be used as the primary navigation experience.

---

## 5. Visual design system

### Design character

- Calm, reliable, professional, welcoming.
- Clear hierarchy and generous whitespace.
- Dense enough for operational use, but not visually crowded.
- Use color as a secondary status cue, never as the only cue.

### Suggested palette

| Token | Suggested value | Use |
|---|---|---|
| Navy | `#172F3A` | Sidebar, strong text |
| Teal | `#21877F` | Primary actions, focus accents |
| Teal-light | `#DDF2EE` | Soft accent surfaces |
| Canvas | `#F4F7F8` | Main workspace background |
| Surface | `#FFFFFF` | Cards, forms, panels |
| Text | `#1F2937` | Main body text |
| Muted | `#667085` | Secondary text |
| Border | `#E3E8EC` | Dividers and outlines |
| Success | `#247A4B` | Completed / available |
| Warning | `#946200` | Upcoming / attention |
| Danger | `#B42335` | Critical / unresolved |
| Info | `#245EA8` | Informational states |

Check text/background contrast before final implementation. Do not rely on color alone; pair statuses with text and/or icons.

### Typography

Recommended: **Inter**, **DM Sans**, or a system sans-serif.

- Page title: 24–30 px, semibold.
- Section title: 16–20 px, semibold.
- Body: 14–16 px.
- Labels: 13–14 px.
- Supporting text: 12–14 px, with sufficient contrast.
- Use consistent line height and avoid tiny uppercase text for essential information.

### Layout and components

- Desktop sidebar: approximately 240–264 px; collapsible if useful.
- Top bar: property context, global search if supported, notifications, profile.
- Main content: responsive max-width or fluid layout according to data density.
- Cards: subtle border, restrained radius, minimal shadow.
- Tables: clear headers, row hover, predictable alignment, responsive overflow or alternate compact view.
- Forms: consistent field heights, labels above controls, clear help/error text.
- Buttons: one visually dominant primary action per major context.
- Use skeletons or loading indicators for delayed data; avoid layout jumps.

---

## 6. Dashboard

### Primary purpose

Answer these questions immediately:

1. What is the current room situation?
2. What arrivals and departures are expected today?
3. Which tasks or issues need attention?
4. What action should I take next?

### Recommended layout

**Header**
- Greeting or concise page title.
- Property name and selected date.
- Primary action: **New reservation** (or **Assign occupant** for configured long-stay workflows).

**Summary strip**
- Total inventory.
- Available / ready.
- Occupied.
- Reserved / arrivals.
- Rooms needing attention.

Avoid presenting too many equally prominent KPI cards. Four or five compact summaries are usually enough; detailed financial metrics should appear only when relevant and permissioned.

**Today's activity**
- Arrivals and check-ins.
- Departures and check-outs.
- Room changes or other important activity.

**Needs attention**
- Cleaning tasks waiting.
- Unresolved maintenance.
- Rooms blocked or not ready.
- Upcoming check-outs.

**Recent reservations**
- Guest/tenant.
- Room or unit.
- Dates.
- Reservation state.
- Quick view/action.

### Empty state

When there are no rooms or reservations, explain the next step:

- “Your property is ready to set up.”
- Primary action: **Add your first room**
- Secondary action: **Explore setup**

Do not show a large blank panel with no guidance.

---

## 7. Rooms and room-status UX

### Room overview

Offer two complementary views:

- **Room cards/grid:** visual scanning and quick status recognition.
- **Table/list:** efficient searching, sorting, bulk review, and detailed comparison.

Allow users to switch views when practical.

### Filters

- All
- Available
- Occupied
- Reserved
- Cleaning
- Maintenance

Include search by room number/name and filters for building, floor, room type, or unit when those attributes exist.

### Room card contents

- Room/unit number.
- Room type.
- Operational readiness.
- Reservation/occupancy indicator.
- Rate summary, if permitted.
- One contextual action.

Avoid displaying every detail on the card. Selecting a room should open a detail page or side panel.

### Important domain distinction

Do not model a single status field as if reservation state and physical readiness are identical.

A room may be:
- occupied now, with a future reservation;
- vacant but awaiting cleaning;
- reserved for a future date;
- unavailable due to maintenance.

Recommended conceptual separation:

- **Occupancy/reservation state:** vacant, occupied, reserved for a date range, etc.
- **Readiness/operational state:** ready, cleaning, maintenance, blocked.

The exact database and state transitions should be agreed with the product's business rules. UI labels should represent the actual state rather than infer it.

### Room detail

Include:
- Room information and facilities.
- Rate and pricing rules.
- Current occupant or reservation.
- Upcoming assignments.
- Notes and instructions.
- Cleaning/maintenance tasks.
- Damage or missing-item records.
- Activity history.

Use contextual actions such as Edit room, Assign guest, Create task, or Mark ready, based on permissions and current state.

---

## 8. Reservations and scheduling

### Reservation list

Recommended columns:
- Reservation reference.
- Guest.
- Room/unit.
- Check-in.
- Check-out.
- Reservation status.
- Payment status, if payment tracking is implemented.
- Actions.

Use search, date filters, status filters, sorting, and pagination.

### Calendar

Provide a calendar or timeline view for users who need to see availability across dates. Keep a list view available for accessibility and efficient data handling.

### Reservation creation

Use a guided form or clearly grouped sections:

1. Guest / tenant.
2. Stay dates or occupancy period.
3. Room/unit selection.
4. Availability confirmation.
5. Rate and charges, if in scope.
6. Reservation status and notes.
7. Review and save.

Validate availability on the server at submission time, not only in the browser. Prevent overlapping assignments according to the property's booking rules and handle concurrent users gracefully.

### Check-in / check-out

Make these explicit workflows with:
- Reservation/guest confirmation.
- Assigned room.
- Dates.
- Relevant notes.
- Clear completion action.
- Confirmation and resulting status display.

Do not silently change room readiness to “available” on checkout if cleaning or maintenance remains outstanding.

---

## 9. Guest / tenant management

### Guest list

- Name.
- Contact details.
- Current or upcoming assignment.
- Stay dates.
- Record state.
- Search and filters.

### Guest detail

- Contact information.
- Current stay.
- Previous assignments.
- Reservation history.
- Relevant notes.
- Room-change history.

Collect only information needed for the property's legitimate workflow. Restrict access to sensitive guest details and avoid exposing them in notification previews or shared screens.

Use “Guest,” “Tenant,” or a configurable combined label based on property type.

---

## 10. Housekeeping and maintenance

These are related operational modules but should not be conflated.

### Housekeeping

- Task/room.
- Cleaning type.
- Priority.
- Assigned staff.
- Due time/date.
- Task state.
- Completion timestamp and optional notes.

Suggested task flow:
**Pending → Assigned → In progress → Completed**

The exact statuses can be adjusted to the team's workflow.

### Maintenance

- Room/unit.
- Issue description.
- Priority/severity.
- Reported by and date.
- Assigned staff/technician.
- Progress state.
- Resolution notes.
- Room availability impact.

Suggested task flow:
**Reported → Assigned → In progress → Resolved → Closed**

Only authorized users should close tasks or mark a room operational. For safety- or usability-impacting issues, the room should remain blocked until an authorized resolution is recorded.

### Task UX

- Show overdue and high-priority tasks prominently.
- Offer filters by status, priority, room, and assignee.
- Keep task creation short; allow details to be added later.
- Provide a clear completion action and record the change in activity history.

---

## 11. Room notes and activity history

Use a chronological activity timeline for:
- Assignment changes.
- Check-in and check-out.
- Room status changes.
- Maintenance reports and resolution.
- Damage/missing-item records.
- Notes and instructions.

Distinguish:
- **Internal notes** visible only to authorized staff.
- **Operational records** with structured fields and timestamps.

Activity entries should record actor, time, action, and relevant before/after values where appropriate. Do not make audit history silently editable.

---

## 12. Reports

Start with useful, understandable reports:

- Occupancy over a selected period.
- Room status summary.
- Arrivals and departures.
- Room activity history.
- Cleaning/maintenance task completion.

If financial reports are included, define what “payments,” “revenue,” and “balance” mean and make access permissioned. Avoid presenting collected payments as revenue without accounting rules.

### Report UX

- Date range selector.
- Property/room filters.
- Clear summary and table/chart.
- Export only when supported and permissioned.
- Show the report's scope and generated date.

---

## 13. Smart Room Alerts

Smart alerts should be **actionable, timely, and configurable**, not a stream of distracting notifications.

### Alert categories

- Upcoming check-out.
- Scheduled check-out reminder.
- Cleaning task pending.
- Maintenance unresolved.
- Room newly ready/available.
- Reservation or assignment conflict.

### Alert design

Each alert should contain:
- Clear title.
- Room/unit and relevant record.
- Time/context.
- Severity or urgency.
- A direct action, such as View reservation, Assign cleaning, or Review issue.
- Dismiss/snooze controls only where appropriate.

### Notification behavior

- Provide an in-app notification center.
- Allow users to configure relevant reminder timing.
- Avoid duplicate alerts for the same unresolved event.
- Track read/unread state.
- Do not mark a task complete simply because its alert was dismissed.
- Consider quiet hours and role-based routing if the product later supports multiple staff.

### Automation safety

Automated updates should follow explicit business rules and remain auditable. Notify users when a status change has meaningful operational consequences.

---

## 14. Authentication and account recovery

### Login

The existing sign-in page is visually clean and focused. Keep its overall direction.

Recommended additions:
- **Forgot password?** link near the password field.
- Show/hide password control.
- Clear inline validation.
- Generic authentication error that does not reveal whether an account exists.
- Loading state and disabled submit while the request is processing.
- Keyboard navigation and visible focus.
- Responsive behavior for smaller browser widths.

### Registration

The current registration page groups property details and administrator information appropriately.

Recommendations:
- Keep section headings and required markers.
- Explain that setup creates the property and its first administrator account.
- Validate fields inline and on the server.
- Preserve entered data when validation fails, except secrets.
- Add a clear final action such as **Create property account**.
- If generating a recovery code during setup, display it in a dedicated security step after successful account creation rather than burying it in the registration form.

### Forgot password flow

Use a dedicated, minimal route:

`/forgot-password`

Screen content:
- Heading: **Reset your password**
- Brief explanation.
- Username or administrator email field.
- Primary action: **Continue**
- Back to sign-in link.

The response should not disclose whether the supplied username/email exists.

### Owner's sole administrator recovery code

The proposed one-time recovery code is a reasonable fallback for an owner who may not have another administrator, but treat it as a high-value credential.

Recommended setup flow:

1. Generate a cryptographically random, high-entropy recovery code on the server.
2. Show it once after initial property/admin setup.
3. Explain that it must be stored privately and cannot be displayed again.
4. Require the owner to acknowledge saving it; optionally have them confirm by re-entering it.
5. Store only a securely derived hash, never the plaintext code.
6. Do not log the code, include it in URLs, or send it in analytics.
7. During recovery, verify the account identifier and recovery code, apply rate limits and generic error responses, and allow a secure password reset.
8. Invalidate the code atomically after successful use.
9. Notify the account owner through any verified channel available and record a security audit event.
10. Provide a secure way to rotate/regenerate the recovery code while authenticated, with the old code invalidated.

**Important:** A recovery code is not a substitute for rate limiting, secure password hashing, CSRF protection, session invalidation, and secure reset handling. If email-based recovery is available and verified, offer it as a standard option. Avoid account enumeration and unlimited code attempts.

Suggested recovery states:
- Request submitted.
- Verification required.
- Verification failed (generic).
- Reset successful.
- Expired/used code.
- Rate-limited.

Never show the stored hash or reveal whether a recovery code is valid before the full verification process.

### Password reset UX

- New password.
- Confirm new password.
- Show password requirements before submission.
- Show/hide controls.
- Clear success confirmation.
- Revoke or invalidate existing sessions according to the security policy.
- Link back to sign-in.

---

## 15. Roles and permissions

Potential roles:
- **Owner / Administrator:** property configuration, staff, records, recovery/security, reports.
- **Manager:** daily operations and permitted reports.
- **Receptionist:** guest records, reservations, check-in/out, room assignment.
- **Housekeeping:** assigned cleaning tasks and room readiness updates.
- **Maintenance:** assigned issues and maintenance progress.

Permissions should be enforced server-side. Hiding a button is not authorization.

For a small property, the owner can use one administrator account and handle all tasks. Larger properties can create staff accounts with restricted access.

---

## 16. Responsive web behavior

This specification is web-first. Desktop should be optimized for operational efficiency, while tablet and mobile browser layouts remain usable.

### Desktop
- Persistent sidebar.
- Multi-column dashboard.
- Wide tables and calendar.
- Side panels for quick detail/edit actions.

### Tablet
- Collapsible sidebar.
- Reduced card columns.
- Table columns prioritized or horizontally scrollable.
- Touch-friendly actions.

### Narrow browser/mobile web
- Sidebar becomes a drawer.
- Single-column forms.
- Cards or compact lists replace wide tables where needed.
- Avoid hover-only interactions.
- Keep primary actions reachable and labels visible.

A separate native/mobile app design will be specified in its own document and is not covered here.

---

## 17. Accessibility and usability standards

- Meet WCAG 2.2 AA as a target.
- Use semantic headings, labels, buttons, and landmarks.
- Ensure keyboard-only navigation.
- Show a clear focus indicator.
- Maintain sufficient contrast.
- Do not use color alone to convey room/task status.
- Associate validation messages with their fields.
- Use descriptive button names.
- Support zoom and reflow.
- Provide accessible table headers and sensible reading order.
- Avoid time-limited actions unless users can extend or disable them.
- Use confirmation for destructive or irreversible actions.
- Provide undo where safe and practical.

---

## 18. System feedback and interaction patterns

Every major action should have a clear state:

- Loading.
- Success.
- Validation error.
- Permission error.
- Empty state.
- Network/server failure.
- Conflict (e.g., room became unavailable).
- Confirmation for destructive action.

Examples:
- “Reservation saved.”
- “Room availability changed. Please review the assignment.”
- “This room is no longer available for the selected dates.”
- “Your changes could not be saved. Your entered information is still here.”

Avoid vague “Something went wrong” messages when the user can be given a safe next step.

---

## 19. Suggested screen inventory

### Authentication
- Login
- Property registration
- Forgot password
- Recovery verification
- Reset password
- Recovery code display/acknowledgement
- Recovery code rotation (authenticated settings)

### Core workspace
- Dashboard
- Room overview (grid/list)
- Room detail
- Add/edit room
- Room types/pricing
- Guest/tenant list
- Guest/tenant detail
- Reservation list
- Reservation calendar
- Create/edit reservation
- Check-in
- Check-out
- Housekeeping board
- Housekeeping task detail
- Maintenance list/board
- Maintenance issue detail
- Room notes/activity
- Reports
- Notifications
- Property settings
- Staff and roles
- Account/security settings

---

## 20. Recommended implementation priorities

### MVP
- Login and property setup.
- Forgot-password/recovery workflow.
- Rooms and room types.
- Guest/tenant records.
- Reservations and assignments.
- Availability/overlap validation.
- Dashboard with operational summary.
- Role/permission foundation.

### Next
- Room grid and calendar.
- Housekeeping and maintenance boards.
- Activity history.
- Actionable in-app alerts.
- Basic occupancy and activity reports.

### Later
- Property-specific presets and terminology.
- Advanced staff routing/notification preferences.
- More detailed analytics.
- Optional integrations, if justified by user research.

Do not attempt to build advanced automation before the underlying room, reservation, and task state transitions are reliable.

---

## 21. UX success criteria

Evaluate the design with representative owners and receptionists. Suggested usability goals:

- A new owner can identify the next setup action without help.
- A receptionist can find a reservation quickly using search or filters.
- Users can distinguish a vacant room from a ready-to-assign room.
- A user can create a reservation without accidentally overlapping an existing assignment.
- A housekeeping user can find and update assigned tasks.
- Users understand why an alert appears and what action it recommends.
- Account recovery is understandable, secure, and does not reveal account existence.
- Common tasks do not require navigating through unrelated modules.

Measure task completion, error rate, time-on-task, and user confidence rather than judging only visual attractiveness.

---

## 22. Final design recommendation

Keep the current visual foundation: navy sidebar, teal primary actions, light workspace, white surfaces, and restrained typography. It already communicates a calm and professional property-management product.

The biggest UX evolution should be from a **dashboard of statistics** to a **dashboard of operational decisions**:

- What is happening today?
- What is not ready?
- What requires attention?
- What can I do immediately?

Make room state accurate, alerts actionable, forms forgiving, and navigation predictable. Support small-property simplicity without sacrificing the search, calendar, table, and workflow efficiency that larger front desks require.

---

## 23. Separate mobile-app design document

A separate companion document should be created later for the mobile app, with its own:
- Mobile navigation and information architecture.
- Owner-on-the-go dashboard.
- Push notification behavior.
- Mobile room/task cards.
- Touch-first reservation and check-in flows.
- Offline/poor-connectivity considerations.
- Mobile-specific accessibility and interaction patterns.

This web specification should remain the source of truth for the web experience; mobile should adapt the workflows rather than simply shrink desktop screens.
