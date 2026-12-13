# 04: INTERFACE & DELIVERY SPECIFICATION (RIMBA 4 PACKAGES)
**Prerequisites:** `02-DOMAIN-CONTRACTS.md` and `03-ASYNC-INTEGRATION.md` implemented.  
**Generation Target:** HTTP Routers, Request Validators, Thin Controllers/Handlers, and Inertia.js Frontend Pages.

---

## 1. PACKAGE ROUTES, VALIDATION & INERTIA PAGES

### Package 1: `rimba/operation` (Prefix: `/operation`)

| Method | URI | Validation Rules | Inertia Page / Response |
| :--- | :--- | :--- | :--- |
| `GET` | `/operation/hierarchy` | `parent_id: nullable,uuid` | `Inertia::render("Operation/Hierarchy/Index", { scopes })` |
| `GET` | `/operation/work-orders` | `status: nullable,string`, `scope_id: nullable,uuid` | `Inertia::render("Operation/WorkOrders/Index", { workOrders })` |
| `POST` | `/operation/work-orders/{id}/release` | `id: uuid` | Redirect back with flash message |
| `POST` | `/operation/task-assignments` | `work_order_id: required,uuid`, `process_step_id: required,uuid`, `person_id: required,uuid`, `asset_id: nullable,uuid` | Redirect back (or `422` if Qualification/Assignment Interlock fails) |

### Package 2: `rimba/organization` (Prefix: `/organization`)

| Method | URI | Validation Rules | Inertia Page / Response |
| :--- | :--- | :--- | :--- |
| `GET` | `/organization/calendars` | None | `Inertia::render("Organization/Calendars/Index", { calendars, events })` |
| `GET` | `/organization/departments` | None | `Inertia::render("Organization/Departments/Tree", { departments, teamTypes })` |
| `GET` | `/organization/positions` | `department_id: nullable,uuid` | `Inertia::render("Organization/Positions/Index", { positions, shifts, jobRoles })` |
| `POST` | `/organization/positions` | `department_id: required,uuid`, `position_code: required,unique`, `title: required,string`, `headcount_quota: required,integer,min:1`, `job_role_ids: required,array,min:1` | Redirect `/organization/positions` |

### Package 3: `rimba/workforce` (Prefix: `/workforce`)

| Method | URI | Validation Rules | Inertia Page / Response |
| :--- | :--- | :--- | :--- |
| `GET` | `/workforce/requisitions` | `status: nullable,string` | `Inertia::render("Workforce/Requisitions/Index", { requisitions, positions })` |
| `POST` | `/workforce/candidates/{id}/hire` | `contract_type: required,in:permanent,fixed_term,probation,contractor`, `start_date: required,date`, `weekly_hours: required,numeric,gt:0`, `assigned_from: required,date` | Redirect `/workforce/assignments` |
| `POST` | `/workforce/assignments/{id}/activate` | `id: uuid` | Redirect back (triggers `PositionAssignmentActivated`) |
| `POST` | `/workforce/separations` | `person_id: required,uuid`, `job_contract_id: required,uuid`, `separation_type: required,in:resignation,retirement,termination,end_of_contract`, `last_working_date: required,date` | Redirect `/workforce/assignments` |

### Package 4: `rimba/qualification` (Prefix: `/qualification`)

| Method | URI | Validation Rules | Inertia Page / Response |
| :--- | :--- | :--- | :--- |
| `GET` | `/qualification/matrix` | `person_id: nullable,uuid`, `job_role_id: nullable,uuid` | `Inertia::render("Qualification/Matrix/Index", { qualifications })` |
| `POST` | `/qualification/attempts/{id}/submit` | `answers: required,array,min:1`, `answers.*.question_code: required,string`, `answers.*.answer: required` | `Inertia::render("Qualification/Attempts/Result", { attempt, result })` |
| `POST` | `/qualification/revoke` | `person_id: required,uuid`, `job_role_id: required,uuid`, `reason: required,string,max:500` | Redirect back with flash message |
