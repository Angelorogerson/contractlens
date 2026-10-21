# Architektur

```mermaid
flowchart LR
  B[Browser<br/>React + Inertia] -- Session + CSRF --> C[Controllers<br/>Form Requests · Policies]
  P[CI-Pipeline] -- Bearer Token --> A["POST /api/ci/:api/check"]
  C --> S[Services]
  A --> S
  S --> D[Domain/Spec<br/>Parser → Validator → Normalizer → DiffEngine → Impact → Verdict]
  S --> Q[(Queue: jobs)]
  Q --> J[Jobs<br/>AnalyzeVersion · CompareVersions · MigrationNote]
  J --> S
  S --> M[(MariaDB)]
  S --> F[(storage/app/private/specs)]
```

- **Domain** (`app/Domain/Spec`): framework-freier Kern. `SpecParser` → `SpecLimits` → `SpecValidator` (V01–V11) → `Normalizer` (Fingerprints) → `DiffEngine` (R01–R12 + Kaskadenfilter) → `ImpactCalculator` → `VerdictCalculator`.
- **Services** (`app/Services`) verbinden Domain, Eloquent und Queue, zum Beispiel `ComparisonVerdictService`, `CiCheckService` und `MigrationNoteService`.
- **Jobs** laufen über die Datenbank-Queue (`#[Tries(1)]`). Die UI fragt den Status per Inertia-Polling ab.
- **Entscheidung** für eine eigene Engine: [ADR 0001](adr/0001-eigene-diff-engine.md).
- **Schemas**: [CI-Antwort](schemas/ci-check-result.schema.json), [Migrationshinweis](schemas/migration-note.schema.json).
