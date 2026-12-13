# Rimba Platform — Cross-Package Architecture & Entity Relationship (ER) Summary

## 1. Package Overview & Model Inventory

### 1.1 `rimba/operation` (Core Manufacturing & ISA-95 Operations)
Defines the physical plant, equipment, materials, products, engineering recipes, master person identity, and shop-floor execution.

* **`HierarchyScope` (`hierarchy_scopes`):** Defines the ISA-95 physical and functional plant hierarchy (Enterprise → Site → Area → Work Center → Work Unit).
* **`OperationsRole` (`operations_roles`):** Defines high-level functional authority categories on the shop floor (Management, Engineering, Quality, Operator, Logistics).
* **`JobRole` (`job_roles`):** Defines specific atomic job competencies required to perform manufacturing tasks (e.g., `JR-OP-WB`), serving as the bridge to qualifications.
* **`Equipment` (`equipment`):** Represents physical shop-floor machine classes or functional equipment groups.
* **`AssetModel` (`asset_models`):** Stores manufacturer make, model, and technical specifications for equipment types.
* **`Asset` (`assets`):** Tracks individual serialized physical machines on the floor via unique asset tags and maintenance status.
* **`Material` (`materials`):** Represents raw materials, consumables, wafers, and components used in production.
* **`Product` (`products`):** Defines finished goods and intermediate assemblies manufactured by the plant.
* **`BomItem` (`bom_items`):** Defines the Bill of Materials linking required `Material` quantities to a `Product` or process.
* **`Specification` (`specifications`):** Stores engineering tolerances, quality parameters, and target recipe values.
* **`WorkInstruction` & `WorkInstructionScope` (`work_instructions`, `work_instruction_scopes`):** Stores standard operating procedures (SOPs) and maps them to specific equipment, products, or hierarchy scopes.
* **`Process`, `ProcessSegment`, & `ProcessStep` (`processes`, `process_segments`, `process_steps`):** Models the routing workflow from macro production processes down to individual execution steps.
* **`Person` (`people`):** Stores the core master identity record of an individual in the system (linked one-to-one with a Laravel `User`).
* **`WorkOrder` (`work_orders`):** Represents a scheduled manufacturing lot or batch released to the shop floor.
* **`TaskAssignment` (`task_assignments`):** Assigns specific work order steps or floor tasks to personnel for execution.

---

### 1.2 `rimba/organization` (Enterprise Structure & Operating Blueprint)
Defines the structural and temporal design of the company—excluding actual people—so positions, schedules, and role requirements are standardized.

* **`CompanyCalendar` (`org_company_calendars`):** Defines operating days of the week (e.g., 24/7 fab vs. 5-day office) and calculates working-day deadlines.
* **`CalendarEvent` (`org_calendar_events`):** Records exceptions on a calendar, including public holidays, planned plant shutdowns, preventive maintenance windows, and audit periods.
* **`WorkShift` (`org_work_shifts`):** Defines daily shift time blocks, break durations, overnight crossovers, and rotation patterns.
* **`TeamType` (`org_team_types`):** Provides a hierarchical lookup catalog based on the **APQC Process Classification Framework (PCF)** (Categories 1.0–13.0) to classify teams across operating and support functions.
* **`Department` (`org_departments`):** Models the functional management hierarchy, cost centers, and default operating calendars.
* **`Team` (`org_teams`):** Groups operational shift crews, engineering squads, and enterprise support teams under a `Department` and `TeamType`.
* **`JobPosition` (`org_job_positions`):** Represents a budgeted organizational seat (with headcount quota, reporting line, shift, and calendar) and maps to the required `JobRole`s via `org_job_position_job_role`.

---

### 1.3 `rimba/workforce` (Human Capital & Employment Lifecycle)
Manages the entire lifecycle of filling `JobPosition` seats—from hiring demand through onboarding, internal mobility, and exit.

* **`ManpowerRequisition` (`wf_manpower_requisitions`):** Tracks formal hiring demand against a `JobPosition`'s headcount quota, justification type, and approval workflow.
* **`Candidate` (`wf_candidates`):** Tracks external or internal applicants moving through recruitment stages (`applied` → `screening` → `interview` → `offer` → `hired`).
* **`JobContract` (`wf_job_contracts`):** Stores the legal employment agreement for a `Person` (permanent, fixed-term, probation, contractor), including contract dates and weekly hours.
* **`PositionAssignment` (`wf_position_assignments`):** Links a `Person` and `JobContract` to a specific `JobPosition` for a defined period (`assigned_from` to `assigned_to`), triggering required `JobRole` qualifications upon activation and releasing headcount when ended.
* **`SeparationRecord` (`wf_separation_records`):** Records staff exits (resignation, retirement, termination, end of contract), automatically closing active contracts and freeing up occupied `JobPosition` seats.

---

### 1.4 `rimba/qualification` (Competency Assessment & Compliance Gate)
Ensures that personnel assigned to `JobRole`s are tested, certified, and kept up to date before executing shop-floor operations.

* **`QualificationTest` (`qualification_tests`):** Defines the theoretical or practical assessment required to verify competency for a specific `JobRole` or SOP.
* **`QualificationAttempt` (`qualification_attempts`):** Tracks an individual `Person`'s test session, score, pass/fail status, and attempt count.
* **`QualificationAttemptLog` (`qualification_attempt_logs`):** Captures granular question-by-question answers, timestamps, and audit trails for compliance verification.
* **`QualificationTestResult` (`qualification_test_results`):** Issues formal certification records and certificate codes upon passing a `QualificationTest`.
* **`PersonQualification` (`person_qualifications`):** Tracks a `Person`'s active qualification status and expiry date per `JobRole`, acting as the compliance gate for shop-floor task execution.

---

## 2. Cross-Package Entity Relationship Diagram

```text
====================================================================================================
  1. RIMBA/ORGANIZATION (Structural & Temporal Blueprint)
====================================================================================================
  [org_company_calendars] 1 ──── * [org_calendar_events]
         │ (1)
         ├──────────────────────────────────────┐
         ▼ (*)                                  ▼ (*)
  [org_departments] ◄──(self: parent_id)   [org_job_positions] ◄──(self: reports_to_position_id)
         │ (1)                                  ▲ (*)   │ (*)
         ▼ (*)                                  │       ├──► [org_work_shifts] (default_work_shift_id)
  [org_teams] ──────────► [org_team_types]      │       └──► [org_job_position_job_role] (pivot)
         │ (1)             (APQC PCF Tree)      │                        │
         └──────────────────────────────────────┘                        │
                                                                         ▼ (*)
====================================================================================================
  2. RIMBA/OPERATION (ISA-95 Manufacturing & Master Identity)            [job_roles]
====================================================================================================
  [hierarchy_scopes] ◄──(linked to Departments, Teams, Scopes)           ▲ (1)
         │                                                               │
         ▼ (*)                                                           │
  [work_instruction_scopes] ──► [work_instructions]                      │
                                       │                                 │
  [products] 1 ── * [bom_items] * ── 1 [materials]                       │
       │                                                                 │
       ▼ (1)                                                             │
  [processes] 1 ── * [process_segments] 1 ── * [process_steps] ──────────┘ (required job_role_id)
       │                                              │
       ▼ (1)                                          ▼ (*)
  [work_orders] 1 ───────────────────────── * [task_assignments] ──► [assets] ──► [asset_models]
                                                      │                                 │
                                                      ▼ (*)                             ▼ (*)
  [users] (Laravel Auth) 1 ◄──────────► 1 [people] (Master Identity)               [equipment]
                                            ▲ (1)
====================================================================================================
  3. RIMBA/WORKFORCE (Human Capital & Seat Occupancy Lifecycle)
====================================================================================================
  [org_job_positions] 1 ◄──── * [wf_manpower_requisitions] 1 ── * [wf_candidates]
         ▲ (1)                                                        │ (hired_person_id)
         │                                                            ▼
  [wf_position_assignments] * ── 1 [wf_job_contracts] * ────────── 1 [people]
         │                                                            ▲ (1)
         └──► [org_work_shifts] (shift override)                      │
                                                              [wf_separation_records]
====================================================================================================
  4. RIMBA/QUALIFICATION (Competency & Compliance Gate)
====================================================================================================
  [job_roles] 1 ◄──────────── * [qualification_tests] 1 ──── * [qualification_attempts]
         ▲ (1)                           │                              │ (1)
         │                               ▼ (1)                          ▼ (*)
[person_qualifications] * ── 1 [qualification_test_results]   [qualification_attempt_logs]
         │
         └──► [people] (person_id + job_role_id + valid_until expiry gate)
```
---

## 3. Key Cross-Package Foreign Key Bridges

| Source Package & Column | Target Package & Column | Purpose |
| :--- | :--- | :--- |
| `org_departments.hierarchy_scope_id` | `hierarchy_scopes.id` | Maps department governance to ISA-95 physical/functional scope. |
| `org_teams.hierarchy_scope_id` | `hierarchy_scopes.id` | Maps shift crews and support teams to ISA-95 plant areas. |
| `org_job_position_job_role.job_role_id` | `job_roles.id` | Defines mandatory/optional competency roles required for a seat. |
| `wf_manpower_requisitions.job_position_id` | `org_job_positions.id` | Tracks recruitment demand against budgeted `headcount_quota`. |
| `wf_position_assignments.job_position_id` | `org_job_positions.id` | Records temporal occupancy of an organizational seat. |
| `wf_position_assignments.work_shift_id` | `org_work_shifts.id` | Overrides the position or team's default shift for an individual. |
| `wf_job_contracts.person_id` | `people.id` | Links legal employment contract terms to master person identity. |
| `wf_position_assignments.person_id` | `people.id` | Links seat occupancy and derived job roles to master person identity. |
| `wf_separation_records.person_id` | `people.id` | Triggers contract closure and releases active `JobPosition` vacancies. |
| `qualification_tests.job_role_id` | `job_roles.id` | Associates competency assessments with specific functional job roles. |
| `person_qualifications.person_id` & `job_role_id` | `people.id` & `job_roles.id` | Stores verified certification validity (`valid_until`) for floor gating. |
| `task_assignments.person_id` | `people.id` | Dispatches shop-floor tasks gated by active assignment + valid qualification. |

---

## 4. End-to-End Lifecycle Flow

1. **Blueprint (`rimba/organization`):** A `JobPosition` is defined under a `Department` and APQC `Team`, assigned a `WorkShift` and `CompanyCalendar`, and linked to required `JobRole`s.
2. **Staffing (`rimba/workforce`):** A `ManpowerRequisition` hires a `Candidate` into a `Person` with a `JobContract`, creating a time-bounded `PositionAssignment`.
3. **Certification (`rimba/qualification`):** Activating `PositionAssignment` fires `PositionAssignmentActivated`, resolving required `JobRole`s and triggering `QualificationTest` attempts to issue a valid `PersonQualification`.
4. **Execution (`rimba/operation`):** `TaskAssignment` dispatches `WorkOrder` steps to `people` only when they hold an active `