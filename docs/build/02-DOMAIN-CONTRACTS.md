# 02: DOMAIN & APPLICATION SPECIFICATION (RIMBA 4 PACKAGES)
**Prerequisites:** `01-DATA-PERSISTENCE.md` implemented.  
**Generation Target:** Public Contracts (`Contracts/` or `api.rs`), DTOs, Single-Purpose Actions, Interlock Guards, and Authorization Policies.

---

## 1. PACKAGE: `rimba/operation`
### Public Contract (`OperationContract`)
* `getPersonSummary(person_id: UUIDv7) -> Option<PersonSummaryDTO { id, employee_code, full_name, is_active }>`
* `getJobRoleSummary(job_role_id: UUIDv7) -> Option<JobRoleSummaryDTO { id, code, name, requires_certification }>`
* `getHierarchyScopeSummary(scope_id: UUIDv7) -> Option<HierarchyScopeDTO { id, level, code, name }>`
* `provisionPersonIdentity(ProvisionPersonDTO { auth_user_id, employee_code, full_name, email }) -> Result<PersonSummaryDTO, OperationError>`

### Actions & Shop-Floor Interlock Guards
* `ReleaseWorkOrderAction(work_order_id: UUIDv7)`: Validates `Product` is `active`, `Process` is `active`, and locks revision snapshot.
* `AssignTaskToPersonAction(TaskAssignDTO { work_order_id, process_step_id, person_id, asset_id }) -> Result<TaskAssignmentDTO, OperationError>`:
  * **CRITICAL INTERLOCK GUARD 1 (Active Seat Check):** Calls `WorkforceContract::hasActiveAssignment(person_id)` -> rejects if person has no active `PositionAssignment`.
  * **CRITICAL INTERLOCK GUARD 2 (Competency Gate):** Resolves `ProcessStep.required_job_role_id` and calls `QualificationContract::isPersonQualifiedForRole(person_id, job_role_id)` -> rejects with `ComplianceGateBlockedError` if not `qualified` or `valid_until < now()`.
  * **CRITICAL INTERLOCK GUARD 3 (Asset Status):** Verifies `Asset.status == 'operational'`.

---

## 2. PACKAGE: `rimba/organization`
### Public Contract (`OrganizationContract`)
* `getJobPositionBlueprint(job_position_id: UUIDv7) -> Option<PositionBlueprintDTO { id, position_code, title, headcount_quota, default_work_shift_id, required_job_role_ids: Vec<UUIDv7> }>`
* `calculateWorkingDeadline(calendar_id: UUIDv7, start_date: Date, working_days: Int) -> Date` (Skips non-working `working_days_mask` days and `CalendarEvent` where `is_non_working == true`).

### Actions & Business Logic
* `CreateJobPositionAction(CreatePositionDTO)`: Validates `hierarchy_scope_id` via `OperationContract`, creates `JobPosition`, and attaches `org_job_position_job_role` records.
* `SeedApqcTeamTypesAction()`: Idempotently loads APQC PCF Categories 1.0–13.0 hierarchy into `org_team_types`.

---

## 3. PACKAGE: `rimba/workforce`
### Public Contract (`WorkforceContract`)
* `hasActiveAssignment(person_id: UUIDv7) -> bool`
* `getOccupiedHeadcount(job_position_id: UUIDv7) -> Int` (Count of `PositionAssignment` where `status == 'active'`).
* `getActivePositionForPerson(person_id: UUIDv7) -> Option<ActiveAssignmentDTO { assignment_id, job_position_id, effective_work_shift_id }>`.

### Actions & Business Logic
* `ApproveManpowerRequisitionAction(req_id: UUIDv7, approver_person_id: UUIDv7)`: Verifies `getOccupiedHeadcount(pos_id) + requested_headcount <= PositionBlueprintDTO.headcount_quota`.
* `HireCandidateAction(candidate_id: UUIDv7, contract_dto: CreateContractDTO, assign_from: Date)`:
  1. Calls `OperationContract::provisionPersonIdentity(...)` if external hire.
  2. Creates `JobContract` (`status = 'active'`).
  3. Creates `PositionAssignment` (`status = 'active'` if `assign_from <= today`, else `'scheduled'`).
  4. Emits `PositionAssignmentActivated` if active immediately.
* `ActivatePositionAssignmentAction(assignment_id: UUIDv7)`:
  1. Verifies headcount quota is not exceeded.
  2. Transitions `PositionAssignment.status` -> `'active'`.
  3. Fetches `required_job_role_ids` from `OrganizationContract::getJobPositionBlueprint(job_position_id)`.
  4. Emits `PositionAssignmentActivated { assignment_id, person_id, job_position_id, required_job_role_ids }`.
* `ProcessSeparationAction(SeparationDTO { person_id, job_contract_id, separation_type, last_working_date })`:
  1. Creates `SeparationRecord`.
  2. Sets `JobContract.status = 'terminated'` and `end_date = last_working_date`.
  3. Sets all active `PositionAssignment.status = 'ended'` and `assigned_to = last_working_date`.
  4. Emits `PersonSeparated { person_id, last_working_date }` (releases seat occupancy immediately).

---

## 4. PACKAGE: `rimba/qualification`
### Public Contract (`QualificationContract`)
* `isPersonQualifiedForRole(person_id: UUIDv7, job_role_id: UUIDv7) -> bool` (Checks `status == 'qualified'` AND `valid_until > now()`).
* `getPersonQualificationMatrix(person_id: UUIDv7) -> Vec<PersonQualificationDTO>`.

### Actions & Business Logic
* `ProvisionRoleRequirementsAction(person_id: UUIDv7, job_role_ids: Vec<UUIDv7>)`: For each `job_role_id`, upserts `PersonQualification` with `status = 'pending_assessment'` if no valid unexpired record exists.
* `SubmitQualificationAttemptAction(attempt_id: UUIDv7, answers: Vec<AnswerInputDTO>)`:
  1. Evaluates answers, writes immutable `QualificationAttemptLog` rows, and computes `score_pct`.
  2. If `score_pct >= passing_score_pct`: marks `status = 'passed'`, generates `QualificationTestResult` (`certificate_code`), upserts `PersonQualification` (`status = 'qualified'`, `valid_from = now()`, `valid_until = now() + validity_days`), invalidates `qual:gate:{person_id}:{job_role_id}` cache, and emits `QualificationCertified`.
  3. Else: marks `status = 'failed'` and emits `QualificationFailed`.
* `RevokePersonQualificationAction(person_id: UUIDv7, job_role_id: UUIDv7, reason: String)`: Immediately sets `PersonQualification.status = 'revoked'`, clears Redis cache, and emits `QualificationRevoked`.
