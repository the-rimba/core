# 05: FOUNDATION & TESTING SPECIFICATION (RIMBA 4 PACKAGES)
**Prerequisites:** All concerns (`01` through `04`) implemented.  
**Generation Target:** Module Service Providers / Cargo Workspace manifests, Typed Error Enums, and Mandatory ISA-95 Interlock Test Suites.

---

## 1. MODULE BOOTSTRAPPING & WIRING

### PHP Laravel (`composer.json` & `bootstrap/providers.php`)
* Map PSR-4 namespace `"Rimba\": "modules/Rimba/"` in root `composer.json`.
* Register 4 Service Providers in `bootstrap/providers.php`:
  1. `Rimba\Operation\Providers\OperationServiceProvider`
  2. `Rimba\Organization\Providers\OrganizationServiceProvider`
  3. `Rimba\Workforce\Providers\WorkforceServiceProvider`
  4. `Rimba\Qualification\Providers\QualificationServiceProvider`

### Rust Cargo Workspace (`Cargo.toml` & `apps/web/src/main.rs`)
* Workspace members: `["apps/web", "crates/rimba_shared", "crates/rimba_operation", "crates/rimba_organization", "crates/rimba_workforce", "crates/rimba_qualification"]`.
* Mount routers in `apps/web`:
  * `.nest("/operation", rimba_operation::router())`
  * `.nest("/organization", rimba_organization::router())`
  * `.nest("/workforce", rimba_workforce::router())`
  * `.nest("/qualification", rimba_qualification::router())`

---

## 2. TYPED DOMAIN ERROR TAXONOMY
* `ComplianceGateBlockedError` (Expired, revoked, or missing `PersonQualification`) -> `422 Unprocessable Entity`
* `InactiveSeatAssignmentError` (No active `PositionAssignment` in `rimba/workforce`) -> `422 Unprocessable Entity`
* `HeadcountQuotaExceededError` (`occupied >= JobPosition.headcount_quota`) -> `409 Conflict`
* `AssetNotOperationalError` (`Asset.status != 'operational'`) -> `409 Conflict`

---

## 3. MANDATORY AUTOMATED INTERLOCK & LIFECYCLE TESTS
Agents MUST generate automated integration tests verifying the full Rimba cross-package lifecycle:

1. **`test_full_e2e_hiring_to_shop_floor_execution_lifecycle`:**
   * Creates a `JobPosition` (`headcount_quota = 1`) linked to `JobRole` `JR-OP-WB` in `rimba/organization`.
   * Hires a `Candidate` in `rimba/workforce` and activates `PositionAssignment`.
   * Verifies `rimba/qualification` automatically creates a `PersonQualification` record with status `pending_assessment`.
   * Attempts `AssignTaskToPersonAction` in `rimba/operation` -> asserts rejection with `ComplianceGateBlockedError`.
   * Submits passing `QualificationAttempt` -> verifies `PersonQualification` becomes `qualified`.
   * Retries `AssignTaskToPersonAction` -> asserts `TaskAssignment` succeeds.
2. **`test_headcount_quota_enforces_seat_limits_and_releases_on_separation`:**
   * Fills a `JobPosition` with `headcount_quota = 1`; asserts a second concurrent `ActivatePositionAssignmentAction` fails with `HeadcountQuotaExceededError`.
   * Executes `ProcessSeparationAction` for the first employee; asserts seat vacancy is released and the second assignment can now activate.
3. **`test_qualification_expiry_immediately_blocks_new_shop_floor_tasks`:**
   * Advances system clock past `PersonQualification.valid_until`, runs `ScanQualificationExpirationsJob`, and asserts `AssignTaskToPersonAction` is immediately blocked.
4. **`test_zero_cross_package_orm_model_imports`:**
   * Static AST/regex check verifying zero files in any `rimba/*` package import ORM models from another `rimba/*` package.
