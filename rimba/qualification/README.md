# Rimba Operations Qualification (`rimba/operations-qualification`)

A modular domain package for **Laravel 13** and **Filament v5** managing operator qualification tests, shuffleable assessment sets, interactive Assessment Runner, Spatie Activity Log auditing, and the Competency Matrix Widget.

Classes use the `Rimba\Qualification` namespace. When upgrading an existing
installation, update persisted polymorphic type values using the former
`Rimba\OperationsQualification` namespace, and drain queued jobs containing
the former class names before upgrading.

## Included Components
- **Migrations**: `qualification_tests`, `qualification_attempts`, `qualification_attempt_logs`, `qualification_test_results`
- **Models**: Eloquent models with `LogsActivity` (`spatie/laravel-activitylog`), JSON schema casting, and Crockford Base32 / canonical code support.
- **Events & Listeners**: `QualificationAttemptSubmitted` -> `EvaluateQualificationAttempt` (auto-grading, result issuance, and expiration calculation).
- **Filament v5 Resources**: `QualificationTestResource`, `QualificationAttemptResource`, `QualificationTestResultResource`.
- **Assessment Runner**: Interactive Filament Page (`AssessmentRunner`) supporting question/option shuffling, media references, live progress tracking, and instant scoring.
- **Competency Matrix Widget**: `CompetencyMatrixWidget` displaying personnel vs. qualification status (`Valid`, `Expiring Soon`, `Expired`, `Not Qualified`).

The assessment runner associates attempts with the configured `person_model`.
When that model is not the authenticated user model, it resolves the person
using `person_user_column` (default `user_id`) and requires exactly one match.
The host application must configure these values and link accounts accordingly.
Correct answers remain in the server-side attempt snapshot, and configured time
limits are checked when an attempt is submitted.
