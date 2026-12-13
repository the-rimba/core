# 00: RIMBA PLATFORM — ARCHITECTURE INDEX & AGENT INVARIANTS
**Document ID:** `RIMBA-ARCH-INDEX`  
**Target Runtimes:** Language-Agnostic Dual-Target (PHP 8.3+ / Laravel 11+ AND Rust 1.80+ / Axum / Loco)  
**Frontend Protocol:** Inertia.js (JSON Props over HTTP) + WebSockets  
**Build Order:** Execute `01` -> `02` -> `03` -> `04` -> `05` sequentially.

## 1. MANDATORY AGENT INVARIANTS
AI agents generating code for Rimba MUST strictly enforce these rules:
1. **Vertical Package Isolation:** Never place models, handlers, controllers, or migrations in global root folders. All code lives inside `modules/<Package>/` (PHP) or `crates/<package>/` (Rust).
2. **Zero Cross-Package ORM/SQL Joins:** Package A MUST NEVER execute SQL joins against Package B's tables, nor import Package B's internal ORM models/entities.
3. **Scalar External References:** Cross-package foreign keys (e.g., `job_position_id`, `person_id`, `job_role_id`, `hierarchy_scope_id`) MUST be stored as plain scalar `UUIDv7` columns without database-level `FOREIGN KEY` constraints across package boundaries.
4. **Read-Snapshot Denormalization:** Store point-in-time display snapshots (e.g., `person_name_snapshot`, `job_role_code_snapshot`) locally on transactional/execution tables to avoid N+1 cross-package queries.
5. **Strict Communication Channels:**
   - **Synchronous Reads / Interlock Guards:** Allowed ONLY via Public Contracts (`Contracts/` in PHP, `pub mod api` in Rust) flowing strictly downward along the Dependency DAG.
   - **Asynchronous Writes / Lifecycle Triggers:** Allowed ONLY via immutable JSON Domain Events.
6. **Downward Layer Dependency:** Inside each package: `C1 (Interface)` -> `C2 (Domain)` -> `C3 (Persistence)`. Lower layers NEVER import upper layers.

## 2. RIMBA PACKAGE DEPENDENCY DAG
```text
Level 0 (Core ISA-95 & Master Identity):   [ rimba/operation ]
                                              ▲     ▲     ▲
Level 1 (Enterprise Blueprint):               │     │     └─── [ rimba/organization ]
                                              │     │                    ▲
Level 2 (Competency & Compliance Gate):       │     └── [ rimba/qualification ]
                                              │                          ▲
Level 3 (Human Capital Lifecycle):            └──────── [ rimba/workforce ] ──(Events)──▶ [ rimba/qualification ]
```

## 3. DUAL-LANGUAGE DIRECTORY MAPPING

| Concern File | PHP Laravel Path (`modules/Rimba/<Pkg>/`) | Rust Crate Path (`crates/rimba_<pkg>/`) |
| :--- | :--- | :--- |
| **`01-DATA-PERSISTENCE.md`** | `Models/`, `Database/Migrations/`, `Cache/`, `Storage/` | `src/models/`, `migrations/`, `src/cache.rs`, `src/storage.rs` |
| **`02-DOMAIN-CONTRACTS.md`** | `Actions/`, `Services/`, `Policies/`, `DTOs/`, `Contracts/` | `src/actions/`, `src/services/`, `src/policies/`, `src/dto.rs`, `src/api.rs` |
| **`03-ASYNC-INTEGRATION.md`** | `Events/`, `Listeners/`, `Jobs/`, `Workflows/`, `Console/` | `src/events.rs`, `src/listeners.rs`, `src/jobs.rs`, `src/workflows.rs` |
| **`04-INTERFACE-DELIVERY.md`** | `Http/Controllers/`, `Http/Requests/`, `Http/Middleware/`, `routes.php` | `src/http/handlers.rs`, `src/http/requests.rs`, `src/http/routes.rs` |
| **`05-FOUNDATION-TESTING.md`** | `Providers/`, `Exceptions/`, `Tests/Feature/`, `Tests/Unit/` | `src/lib.rs`, `src/error.rs`, `tests/` |
