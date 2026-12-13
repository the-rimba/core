# 01: DATA & PERSISTENCE SPECIFICATION (RIMBA 4 PACKAGES)
**Prerequisites:** Read `00-INDEX.md` first.  
**Generation Target:** Database migrations, ORM Models/Entities, Cache wrappers, and Object Storage keys.

---

## 1. PACKAGE: `rimba/operation` (Core Manufacturing & ISA-95 Operations)
* **Cache Keys:** `op:hierarchy_tree` (TTL: `3600s`), `op:person_summary:{person_id}` (TTL: `600s`).
* **Object Storage:** `operation/work-instructions/{work_instruction_id}/{filename}` (SOP PDFs/diagrams).

### Models & Tables
1. **`HierarchyScope`** (`table: hierarchy_scopes`)
   * `id`: `UUIDv7` (PK), `parent_id`: `UUIDv7` (Nullable, Self-FK), `level`: `ENUM('enterprise', 'site', 'area', 'work_center', 'work_unit')`, `code`: `VARCHAR(64)` (Unique), `name`: `VARCHAR(150)`, `materialized_path`: `VARCHAR(512)` (Indexed).
2. **`OperationsRole`** (`table: operations_roles`)
   * `id`: `UUIDv7` (PK), `code`: `VARCHAR(50)` (Unique — e.g., `MANAGEMENT`, `ENGINEERING`, `QUALITY`, `OPERATOR`, `LOGISTICS`), `name`: `VARCHAR(120)`.
3. **`JobRole`** (`table: job_roles`)
   * `id`: `UUIDv7` (PK), `operations_role_id`: `UUIDv7` (Local FK -> `operations_roles.id`), `code`: `VARCHAR(64)` (Unique — e.g., `JR-OP-WB`), `name`: `VARCHAR(150)`, `requires_certification`: `BOOLEAN` (Default: `true`).
4. **`Equipment`** (`table: equipment`)
   * `id`: `UUIDv7` (PK), `hierarchy_scope_id`: `UUIDv7` (Local FK -> `hierarchy_scopes.id`), `code`: `VARCHAR(64)` (Unique), `name`: `VARCHAR(150)`.
5. **`AssetModel`** (`table: asset_models`)
   * `id`: `UUIDv7` (PK), `equipment_id`: `UUIDv7` (Local FK -> `equipment.id`), `manufacturer`: `VARCHAR(120)`, `model_number`: `VARCHAR(120)`, `specs_json`: `JSONB`.
6. **`Asset`** (`table: assets`)
   * `id`: `UUIDv7` (PK), `asset_model_id`: `UUIDv7` (Local FK -> `asset_models.id`), `hierarchy_scope_id`: `UUIDv7` (Local FK -> `hierarchy_scopes.id`), `asset_tag`: `VARCHAR(64)` (Unique, Indexed), `serial_number`: `VARCHAR(120)`, `status`: `ENUM('operational', 'maintenance', 'calibration', 'retired')`.
7. **`Material`** (`table: materials`)
   * `id`: `UUIDv7` (PK), `code`: `VARCHAR(64)` (Unique), `name`: `VARCHAR(150)`, `material_type`: `ENUM('raw', 'consumable', 'wafer', 'component')`, `uom`: `VARCHAR(20)`.
8. **`Product`** (`table: products`)
   * `id`: `UUIDv7` (PK), `sku`: `VARCHAR(64)` (Unique, Indexed), `name`: `VARCHAR(200)`, `product_type`: `ENUM('intermediate', 'finished_good')`, `status`: `ENUM('draft', 'active', 'obsolete')`.
9. **`BomItem`** (`table: bom_items`)
   * `id`: `UUIDv7` (PK), `product_id`: `UUIDv7` (Local FK -> `products.id`), `material_id`: `UUIDv7` (Local FK -> `materials.id`), `quantity_required`: `DECIMAL(12, 4)`, `scrap_factor_pct`: `DECIMAL(5, 2)`.
10. **`Specification`** (`table: specifications`)
    * `id`: `UUIDv7` (PK), `product_id`: `UUIDv7` (Local FK -> `products.id`), `parameter_name`: `VARCHAR(120)`, `target_value`: `VARCHAR(100)`, `min_tolerance`: `DECIMAL(12, 4)` (Nullable), `max_tolerance`: `DECIMAL(12, 4)` (Nullable), `unit`: `VARCHAR(32)`.
11. **`WorkInstruction` & `WorkInstructionScope`** (`tables: work_instructions`, `work_instruction_scopes`)
    * `WorkInstruction`: `id` (PK), `document_code` (Unique), `title`, `version`, `storage_path`, `status` (`draft`/`published`/`archived`).
    * `WorkInstructionScope`: `id` (PK), `work_instruction_id` (Local FK), `hierarchy_scope_id` (Nullable Local FK), `product_id` (Nullable Local FK), `equipment_id` (Nullable Local FK).
12. **`Process`, `ProcessSegment`, & `ProcessStep`** (`tables: processes`, `process_segments`, `process_steps`)
    * `Process`: `id` (PK), `product_id` (Local FK), `code` (Unique), `version`, `is_active` (`BOOLEAN`).
    * `ProcessSegment`: `id` (PK), `process_id` (Local FK), `sequence_no` (`INT`), `name`.
    * `ProcessStep`: `id` (PK), `process_segment_id` (Local FK), `required_job_role_id` (Local FK -> `job_roles.id`), `equipment_id` (Nullable Local FK), `work_instruction_id` (Nullable Local FK), `sequence_no` (`INT`), `instructions_summary` (`TEXT`).
13. **`Person`** (`table: people` — Master Person Identity)
    * `id`: `UUIDv7` (PK), `auth_user_id`: `UUIDv7` (Unique Scalar Ref -> Auth `users.id`), `employee_code`: `VARCHAR(50)` (Unique, Indexed), `full_name`: `VARCHAR(150)`, `email`: `VARCHAR(255)` (Unique), `is_active`: `BOOLEAN` (Default: `true`).
14. **`WorkOrder`** (`table: work_orders`)
    * `id`: `UUIDv7` (PK), `wo_number`: `VARCHAR(50)` (Unique, Indexed), `product_id`: `UUIDv7` (Local FK), `process_id`: `UUIDv7` (Local FK), `hierarchy_scope_id`: `UUIDv7` (Local FK), `lot_number`: `VARCHAR(64)`, `planned_qty`: `DECIMAL(12, 4)`, `status`: `ENUM('planned', 'released', 'in_progress', 'hold', 'completed', 'cancelled')`, `scheduled_start_at`, `scheduled_end_at`.
15. **`TaskAssignment`** (`table: task_assignments`)
    * `id`: `UUIDv7` (PK), `work_order_id`: `UUIDv7` (Local FK), `process_step_id`: `UUIDv7` (Local FK), `person_id`: `UUIDv7` (Local FK -> `people.id`), `asset_id`: `UUIDv7` (Nullable Local FK -> `assets.id`), `person_name_snapshot`: `VARCHAR(150)`, `status`: `ENUM('assigned', 'in_progress', 'completed', 'aborted')`, `started_at`, `completed_at`.

---

## 2. PACKAGE: `rimba/organization` (Enterprise Structure & Operating Blueprint)
* **Cache Keys:** `org:apqc_tree` (TTL: `86400s`), `org:position_roles:{job_position_id}` (TTL: `600s`).

### Models & Tables
1. **`CompanyCalendar`** (`table: org_company_calendars`)
   * `id`: `UUIDv7` (PK), `code`: `VARCHAR(50)` (Unique), `name`: `VARCHAR(120)`, `timezone`: `VARCHAR(64)`, `working_days_mask`: `SMALLINT` (Bitmask Mon-Sun, e.g., `127` for 24/7 fab, `31` for Mon-Fri office).
2. **`CalendarEvent`** (`table: org_calendar_events`)
   * `id`: `UUIDv7` (PK), `company_calendar_id`: `UUIDv7` (Local FK -> `org_company_calendars.id`), `event_type`: `ENUM('public_holiday', 'planned_shutdown', 'preventive_maintenance', 'audit_window')`, `title`: `VARCHAR(150)`, `start_date`: `DATE`, `end_date`: `DATE`, `is_non_working`: `BOOLEAN`.
3. **`WorkShift`** (`table: org_work_shifts`)
   * `id`: `UUIDv7` (PK), `code`: `VARCHAR(32)` (Unique), `name`: `VARCHAR(100)`, `start_time`: `TIME`, `end_time`: `TIME`, `break_minutes`: `INT`, `is_overnight`: `BOOLEAN`.
4. **`TeamType`** (`table: org_team_types` — APQC PCF Categories 1.0–13.0)
   * `id`: `UUIDv7` (PK), `parent_id`: `UUIDv7` (Nullable Self-FK), `pcf_code`: `VARCHAR(32)` (Unique — e.g., `1.0`, `4.3.2`), `name`: `VARCHAR(200)`, `category_group`: `ENUM('operating', 'management_support')`.
5. **`Department`** (`table: org_departments`)
   * `id`: `UUIDv7` (PK), `parent_id`: `UUIDv7` (Nullable Self-FK), `hierarchy_scope_id`: `UUIDv7` (Scalar Ref -> `rimba/operation::hierarchy_scopes.id`, No DB FK), `company_calendar_id`: `UUIDv7` (Local FK), `code`: `VARCHAR(50)` (Unique), `name`: `VARCHAR(150)`, `cost_center`: `VARCHAR(50)`.
6. **`Team`** (`table: org_teams`)
   * `id`: `UUIDv7` (PK), `department_id`: `UUIDv7` (Local FK -> `org_departments.id`), `team_type_id`: `UUIDv7` (Local FK -> `org_team_types.id`), `hierarchy_scope_id`: `UUIDv7` (Scalar Ref -> `rimba/operation::hierarchy_scopes.id`, No DB FK), `code`: `VARCHAR(50)` (Unique), `name`: `VARCHAR(150)`.
7. **`JobPosition` & Pivot `org_job_position_job_role`** (`tables: org_job_positions`, `org_job_position_job_role`)
   * `JobPosition`: `id` (PK), `department_id` (Local FK), `team_id` (Nullable Local FK), `reports_to_position_id` (Nullable Self-FK), `default_work_shift_id` (Local FK), `company_calendar_id` (Local FK), `position_code` (Unique), `title`, `headcount_quota` (`INT`, Check >= 1), `is_active` (`BOOLEAN`).
   * `org_job_position_job_role`: `id` (PK), `job_position_id` (Local FK), `job_role_id` (Scalar Ref -> `rimba/operation::job_roles.id`, No DB FK), `is_mandatory` (`BOOLEAN`, Default: `true`).

---

## 3. PACKAGE: `rimba/workforce` (Human Capital & Employment Lifecycle)
* **Cache Keys:** `wf:active_assignment:{person_id}` (TTL: `300s`), `wf:position_occupancy:{job_position_id}` (TTL: `300s`).

### Models & Tables
1. **`ManpowerRequisition`** (`table: wf_manpower_requisitions`)
   * `id`: `UUIDv7` (PK), `req_number`: `VARCHAR(50)` (Unique), `job_position_id`: `UUIDv7` (Scalar Ref -> `rimba/organization::org_job_positions.id`, No DB FK), `requested_headcount`: `INT` (Check >= 1), `justification_type`: `ENUM('new_budget', 'replacement', 'expansion', 'temporary')`, `status`: `ENUM('draft', 'pending_approval', 'approved', 'open', 'filled', 'cancelled')`, `approved_by_person_id`: `UUIDv7` (Nullable Scalar Ref -> `rimba/operation::people.id`).
2. **`Candidate`** (`table: wf_candidates`)
   * `id`: `UUIDv7` (PK), `manpower_requisition_id`: `UUIDv7` (Local FK -> `wf_manpower_requisitions.id`), `full_name`: `VARCHAR(150)`, `email`: `VARCHAR(255)`, `phone`: `VARCHAR(50)`, `is_internal`: `BOOLEAN`, `hired_person_id`: `UUIDv7` (Nullable Scalar Ref -> `rimba/operation::people.id`), `stage`: `ENUM('applied', 'screening', 'interview', 'offer', 'hired', 'rejected')`.
3. **`JobContract`** (`table: wf_job_contracts`)
   * `id`: `UUIDv7` (PK), `person_id`: `UUIDv7` (Scalar Ref -> `rimba/operation::people.id`, No DB FK), `contract_number`: `VARCHAR(50)` (Unique), `contract_type`: `ENUM('permanent', 'fixed_term', 'probation', 'contractor')`, `start_date`: `DATE`, `end_date`: `DATE` (Nullable), `weekly_hours`: `DECIMAL(5, 2)`, `status`: `ENUM('draft', 'active', 'expired', 'terminated')`.
4. **`PositionAssignment`** (`table: wf_position_assignments`)
   * `id`: `UUIDv7` (PK), `person_id`: `UUIDv7` (Scalar Ref -> `rimba/operation::people.id`, No DB FK), `job_contract_id`: `UUIDv7` (Local FK -> `wf_job_contracts.id`), `job_position_id`: `UUIDv7` (Scalar Ref -> `rimba/organization::org_job_positions.id`, No DB FK), `work_shift_id`: `UUIDv7` (Nullable Scalar Ref -> `rimba/organization::org_work_shifts.id`, No DB FK), `assigned_from`: `DATE`, `assigned_to`: `DATE` (Nullable), `status`: `ENUM('scheduled', 'active', 'ended')`.
5. **`SeparationRecord`** (`table: wf_separation_records`)
   * `id`: `UUIDv7` (PK), `person_id`: `UUIDv7` (Scalar Ref -> `rimba/operation::people.id`, No DB FK), `job_contract_id`: `UUIDv7` (Local FK -> `wf_job_contracts.id`), `separation_type`: `ENUM('resignation', 'retirement', 'termination', 'end_of_contract')`, `last_working_date`: `DATE`, `reason_notes`: `TEXT` (Nullable), `processed_at`: `TIMESTAMP`.

---

## 4. PACKAGE: `rimba/qualification` (Competency Assessment & Compliance Gate)
* **Cache Keys:** `qual:gate:{person_id}:{job_role_id}` (Boolean validity + expiry timestamp, TTL: `300s`).

### Models & Tables
1. **`QualificationTest`** (`table: qualification_tests`)
   * `id`: `UUIDv7` (PK), `job_role_id`: `UUIDv7` (Scalar Ref -> `rimba/operation::job_roles.id`, No DB FK), `work_instruction_id`: `UUIDv7` (Nullable Scalar Ref -> `rimba/operation::work_instructions.id`, No DB FK), `code`: `VARCHAR(64)` (Unique), `title`: `VARCHAR(200)`, `assessment_type`: `ENUM('theoretical', 'practical', 'combined')`, `passing_score_pct`: `DECIMAL(5, 2)`, `validity_days`: `INT` (Check >= 1), `max_attempts`: `INT` (Default: `3`), `is_active`: `BOOLEAN`.
2. **`QualificationAttempt`** (`table: qualification_attempts`)
   * `id`: `UUIDv7` (PK), `qualification_test_id`: `UUIDv7` (Local FK -> `qualification_tests.id`), `person_id`: `UUIDv7` (Scalar Ref -> `rimba/operation::people.id`, No DB FK), `assessor_person_id`: `UUIDv7` (Nullable Scalar Ref -> `rimba/operation::people.id`, No DB FK), `attempt_number`: `INT`, `score_pct`: `DECIMAL(5, 2)` (Nullable), `status`: `ENUM('in_progress', 'passed', 'failed', 'voided')`, `started_at`: `TIMESTAMP`, `submitted_at`: `TIMESTAMP` (Nullable).
3. **`QualificationAttemptLog`** (`table: qualification_attempt_logs` — **Immutable Compliance Audit Trail**)
   * `id`: `UUIDv7` (PK), `qualification_attempt_id`: `UUIDv7` (Local FK -> `qualification_attempts.id`, Cascade Delete), `question_code`: `VARCHAR(64)`, `submitted_answer_json`: `JSONB`, `is_correct`: `BOOLEAN`, `points_awarded`: `DECIMAL(6, 2)`, `answered_at`: `TIMESTAMP`.
4. **`QualificationTestResult`** (`table: qualification_test_results`)
   * `id`: `UUIDv7` (PK), `qualification_attempt_id`: `UUIDv7` (Unique Local FK -> `qualification_attempts.id`), `person_id`: `UUIDv7` (Scalar Ref -> `rimba/operation::people.id`, No DB FK), `job_role_id`: `UUIDv7` (Scalar Ref -> `rimba/operation::job_roles.id`, No DB FK), `certificate_code`: `VARCHAR(64)` (Unique), `issued_at`: `TIMESTAMP`, `expires_at`: `TIMESTAMP`.
5. **`PersonQualification`** (`table: person_qualifications` — **Shop-Floor Compliance Gate**)
   * `id`: `UUIDv7` (PK), `person_id`: `UUIDv7` (Scalar Ref -> `rimba/operation::people.id`, No DB FK), `job_role_id`: `UUIDv7` (Scalar Ref -> `rimba/operation::job_roles.id`, No DB FK), `latest_result_id`: `UUIDv7` (Nullable Local FK -> `qualification_test_results.id`), `status`: `ENUM('pending_assessment', 'qualified', 'expiring_soon', 'expired', 'revoked')`, `valid_from`: `TIMESTAMP` (Nullable), `valid_until`: `TIMESTAMP` (Nullable), `updated_at`: `TIMESTAMP`.
   * *Constraints:* `UNIQUE(person_id, job_role_id)`.
