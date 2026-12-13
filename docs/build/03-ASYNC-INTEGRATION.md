# 03: ASYNC & INTEGRATION SPECIFICATION (RIMBA 4 PACKAGES)
**Prerequisites:** `02-DOMAIN-CONTRACTS.md` implemented.  
**Generation Target:** Event Bus definitions, Cross-Package Event Listeners, Durable Workflows, WebSockets, and Scheduled Jobs.

---

## 1. STANDARD EVENT ENVELOPE
All Rimba events serialize to JSON with:
```json
{
  "event_id": "UUIDv7",
  "event_type": "rimba.<package>.<entity>.<action>",
  "schema_version": 1,
  "occurred_at": "ISO-8601 UTC Timestamp",
  "correlation_id": "UUIDv7",
  "payload": {}
}
```

---

## 2. MASTER RIMBA CROSS-PACKAGE EVENT REGISTRY

| Event Type | Producer | Subscriber(s) | Payload Schema |
| :--- | :--- | :--- | :--- |
| `rimba.workforce.assignment.activated` | `rimba/workforce` | `rimba/qualification` | `{ "assignment_id": "UUID", "person_id": "UUID", "job_position_id": "UUID", "required_job_role_ids": ["UUID"] }` |
| `rimba.workforce.person.separated` | `rimba/workforce` | `rimba/operation`, `rimba/qualification` | `{ "person_id": "UUID", "last_working_date": "YYYY-MM-DD" }` |
| `rimba.qualification.role.certified` | `rimba/qualification` | `rimba/operation` | `{ "person_id": "UUID", "job_role_id": "UUID", "certificate_code": "string", "valid_until": "ISO-8601" }` |
| `rimba.qualification.role.expired_or_revoked` | `rimba/qualification` | `rimba/operation` | `{ "person_id": "UUID", "job_role_id": "UUID", "reason": "string" }` |
| `rimba.operation.work_instruction.published` | `rimba/operation` | `rimba/qualification` | `{ "work_instruction_id": "UUID", "document_code": "string", "version": "string" }` |
| `rimba.operation.task.blocked_by_compliance` | `rimba/operation` | `rimba/qualification` | `{ "person_id": "UUID", "job_role_id": "UUID", "work_order_id": "UUID" }` |

---

## 3. PACKAGE ASYNC HANDLERS, WORKFLOWS & SCHEDULES

### Package 1: `rimba/operation`
* **Listeners:**
  * On `rimba.workforce.person.separated` -> Marks `Person.is_active = false` and aborts any open `'assigned'` `TaskAssignment` rows for that person.
  * On `rimba.qualification.role.expired_or_revoked` -> Flags active `TaskAssignment` rows requiring that `job_role_id` and pauses task execution.
* **Broadcasting (WebSockets):**
  * Channel `private-rimba.operation.work-order.{work_order_id}` broadcasts `TaskStatusUpdated` in real time to shop-floor terminals.

### Package 2: `rimba/organization`
* **Scheduler:** Daily at `01:00 UTC` -> `RefreshCompanyCalendarCacheJob` (pre-computes upcoming 90-day working schedules).

### Package 3: `rimba/workforce`
* **Durable Workflows (`CandidateOnboardingWorkflow`):**
  1. Triggered when `Candidate.stage` transitions to `'hired'`.
  2. Executes `HireCandidateAction` -> waits for `rimba.qualification.role.certified` events for all mandatory `JobRole`s on the assigned `JobPosition`.
  3. Sends reminder escalation if mandatory qualifications remain `'pending_assessment'` 3 days prior to `assigned_from`.
* **Scheduler:** Daily at `00:05 UTC` -> `ActivateScheduledAssignmentsJob` (transitions `'scheduled'` `PositionAssignment` rows where `assigned_from <= today` into `'active'`).

### Package 4: `rimba/qualification`
* **Listeners:**
  * On `rimba.workforce.assignment.activated` -> Calls `ProvisionRoleRequirementsAction(payload.person_id, payload.required_job_role_ids)`.
  * On `rimba.operation.work_instruction.published` -> Flags linked `QualificationTest` records for SOP revision review.
* **Scheduler:** Hourly -> `ScanQualificationExpirationsJob`:
  1. Transitions `'qualified'` rows where `valid_until <= now() + 14 days` to `'expiring_soon'`.
  2. Transitions rows where `valid_until <= now()` to `'expired'`, clears `qual:gate:*` Redis cache, and emits `rimba.qualification.role.expired_or_revoked`.
