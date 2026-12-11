# Rimba Operations Core (`rimba/operations-core`)

An ITIL-inspired Manufacturing Operations Definition, Service Knowledge Management System (SKMS), and Task Dispatch Engine built for **Laravel 13** and **Filament 5**.

Classes use the `Rimba\Operation` namespace. When upgrading an existing
installation, update persisted polymorphic type values using the former
`Rimba\OperationsCore` or `Rimba\OperationsFilament` namespaces, and drain
queued jobs containing the former class names before upgrading.

## Core Pillars
1. **Equipment**: Physical hierarchy (`Site -> Line -> WorkStation`) where Operators work.
2. **Asset & AssetModel**: Serialized physical tools/machines and hardware models (`CI Class` / `CI`) where Technician instructions attach.
3. **Product**: Finished goods and revisions.
4. **Material**: Raw ingredients, sub-assemblies, and consumables.
5. **Process & SKMS**: Routings, BOM items, and polymorphic Work Instructions (`WorkInstructionScope`).
6. **Person & Task Dispatch**: Staff qualifications (`PersonQualification`), readiness checks (`TaskDispatchService`), and task assignments (`TaskAssignment`).

## Installation in Your Monorepo
1. Add this folder as a path repository to your application's `composer.json`:
   ```json
   "repositories": [
       { "type": "path", "url": "rimba/operation" }
   ]
   ```
2. Require the package:
   ```bash
   composer require rimba/operations-core:@dev
   ```
3. Register the Filament 5 Plugin in your PanelProvider (e.g., `AdminPanelProvider.php`):
   ```php
   ->plugins([
       \Rimba\Operation\Filament\OperationsCorePlugin::make(),
   ])
   ```
4. Run migrations and seed starter data:
   ```bash
   php artisan migrate
   php artisan db:seed --class="Rimba\\Operation\\Database\\Seeders\\OperationsStarterSeeder"
   ```

## ISA-95 operations

The package includes ISA-95 hierarchy scopes, job roles, specifications,
process segments, work orders, and Spatie-based permissions and policies.
Records use integer IDs. Qualifications belong to a person and a specific
target; operation and execution require a valid qualification belonging to
the person linked to the authenticated user.

Publish the Spatie Permission migrations, then run application migrations
before the package migrations:

```bash
php artisan migrate --path=database/migrations
php artisan migrate
```

Configure `permission.models.role` to use
`Rimba\Operation\Models\OperationsRole`, then seed permissions before roles:

```bash
php artisan db:seed --class="Rimba\\Operation\\Database\\Seeders\\OperationsPermissionSeeder"
php artisan db:seed --class="Rimba\\Operation\\Database\\Seeders\\OperationsJobRoleSeeder"
```

Applications can add `Rimba\Operation\Concerns\HasOperationsAuthorization`
to their user model alongside Spatie's `HasRoles` trait. Team-scoped role
seeding is disabled by default and requires Spatie teams to be configured.

## Additional Filament resources

The `Rimba\Operation` plugin contains resources from the ISA-95
package. Its forms and relation managers still need to be adapted to the
manufacturing schema and person-based qualifications. Do not register it yet.

After that integration, the plugin can be registered in a panel with:

```php
->plugins([
    \Rimba\Operation\OperationsFilamentPlugin::make(),
])
```
