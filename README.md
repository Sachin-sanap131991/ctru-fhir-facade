# CTRU FHIR Facade

[![tests](https://github.com/Sachin-sanap131991/ctru-fhir-facade/actions/workflows/tests.yml/badge.svg)](https://github.com/Sachin-sanap131991/ctru-fhir-facade/actions/workflows/tests.yml)
![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777bb4)
![Laravel 13](https://img.shields.io/badge/Laravel-13-ff2d20)
![FHIR R4](https://img.shields.io/badge/HL7%20FHIR-R4-e8502a)

An HL7 **FHIR R4** interoperability layer for the CTRU Clinical Trial portal (CHAKRA project).
It reads the internal CRMS records and serves them as standard FHIR resources. It also provides
regulatory adaptors for **CTRI** (registry sync) and **CDSCO** (24-hour SAE reporting), and keeps
a tamper-evident audit trail of every regulatory export.

Built with PHP 8.4+, Laravel 13, SQLite and PHPUnit. FHIR JSON is produced by small, hand-written
mapper classes, because PHP has no mature FHIR library comparable to HAPI.

![Overview: each serious adverse event's reporting delay against the 24-hour CDSCO limit](docs/screenshots/overview.png)

### At a glance

| Requirement | How it is met |
|---|---|
| FHIR R4 reads | `ResearchStudy/{id}`, `ResearchSubject?study={id}` (searchset Bundle), `AdverseEvent/{id}` |
| DPDP privacy | Allow-list query scope: `hospital_patient_id`, gender and birth year are never loaded; subjects are identified only by screening code |
| CTRI export | `ResearchStudy/{id}/$export-ctri` returns a transaction Bundle: study, phase, ethics approval, per-site enrollment |
| CDSCO 24h rule | `AdverseEvent/$report-cdsco` recomputes latency, flags `LATE_DISPATCH` over 24 h and writes an escalation alert |
| Audit trail | Middleware logs timestamp, caller, action and the SHA-256 of every export in a hash-chained, append-only table |
| Errors | Every `/fhir` error is a FHIR `OperationOutcome` (404, 400, 401, 405) |
| Tests | 44 PHPUnit tests, run on every push by GitHub Actions |
| Run | `docker compose up` or `composer setup && php artisan serve`, then open `/docs` |

<table>
<tr>
<td><img src="docs/screenshots/console.png" alt="API console: a late SAE report with its hash headers"></td>
<td><img src="docs/screenshots/audit-log.png" alt="Audit log with a verified hash chain"></td>
</tr>
<tr>
<td align="center">Try the API: real requests, plain-English summary</td>
<td align="center">Audit log: hash chain re-verified live</td>
</tr>
</table>

---

## 1. Run it

### Option A: Docker (no PHP needed, works on Windows, macOS and Linux)

**1. Install Docker**

| OS | What to install |
|---|---|
| Windows 10/11 | [Docker Desktop for Windows](https://docs.docker.com/desktop/setup/install/windows-install/). Keep the default "Use WSL 2" option; restart if the installer asks. |
| macOS | [Docker Desktop for Mac](https://docs.docker.com/desktop/setup/install/mac-install/) (pick Apple Silicon or Intel). |
| Linux | [Docker Engine](https://docs.docker.com/engine/install/) with the Compose plugin. |

Start Docker Desktop and wait until it says **Engine running** (whale icon steady).
Check it from a **new** terminal (PowerShell on Windows, Terminal on macOS):

```bash
docker --version
docker compose version
```

**2. Get the code**

```bash
git clone https://github.com/Sachin-sanap131991/ctru-fhir-facade.git
cd ctru-fhir-facade
```

No Git? Download the ZIP from the green **Code** button on GitHub, unzip it, and open a terminal in that folder.

**3. Start it**

```bash
docker compose up --build
```

The first build takes a few minutes. It is ready when the log shows `Server running on [http://0.0.0.0:8000]`.
On start the container creates the SQLite database, runs the migrations and loads the seed file.
Both steps are idempotent, so restarts keep the audit trail.

**4. Use it**

- Open **http://localhost:8000/docs** in a browser: overview, API console and audit log.
- The FHIR API itself is at `http://localhost:8000/fhir`.

**5. Run the tests** (in a second terminal, same folder)

```bash
docker compose run --rm fhir-facade php artisan test
```

Expected result: `Tests: 44 passed`. Tests use an in-memory database, so they never touch the running app's data.

**Everyday commands**

| Task | Command |
|---|---|
| Run in the background | `docker compose up -d` |
| See the logs | `docker compose logs -f` |
| Check the audit hash chain | `docker compose exec fhir-facade php artisan audit:verify` |
| Read SAE escalation alerts (created by the first late or unverifiable report) | `docker compose exec fhir-facade sh -c "cat storage/logs/escalation-*.log"` |
| Stop (data is kept) | `docker compose down` |
| Stop and wipe all data | `docker compose down -v` |

**Troubleshooting**

- *`docker` is not recognized / command not found*: Docker Desktop is not running, or the terminal was
  opened before it was installed. Start Docker Desktop and open a new terminal.
- *Port 8000 is already in use*: stop whatever uses it, or change the left number in `docker-compose.yml`
  (`"8080:8000"`) and open `http://localhost:8080/docs` instead.
- *Windows: WSL 2 error on first start*: run `wsl --update` in an admin PowerShell, then restart Docker Desktop.
- Windows line endings are handled: `.gitattributes` keeps shell scripts LF, and the image strips any `\r`
  from the startup script anyway.

### Option B: Local PHP

Requirements: PHP ≥ 8.4.1 with `pdo_sqlite`, and Composer.

```bash
composer setup            # install, .env, app key, SQLite file, migrate + seed
php artisan serve         # http://localhost:8000
php artisan test          # 44 tests
composer lint             # Laravel Pint style check
```

Seed data lives in [`database/seeders/data/crms_seed.json`](database/seeders/data/crms_seed.json).
Reset with `php artisan migrate:fresh --seed`.

### API console

Open **http://localhost:8000/docs** in a browser. The page shows:

- **Overview** (opens first): the trials, and each SAE's reporting delay drawn against the 24-hour limit,
  with a button to the console;
- **Try the API**: a console where you pick an endpoint, edit the inputs and send real requests to the running
  server. It shows the status, the `X-Payload-SHA256` and `X-Audit-Entry` headers, and the
  formatted FHIR JSON;
- **Audit log**: the latest audit entries (time, caller, action, payload SHA-256, entry hash), with the
  hash chain re-verified each time the tab opens. Same check as `php artisan audit:verify`.

The overview uses the SAE clock directly, so opening the page writes nothing to the audit log.
Fonts load from Google Fonts; without internet the page falls back to system fonts.

---

## 2. Endpoints

| Method | Path | Returns | Audited |
|---|---|---|---|
| GET | `/fhir/ResearchStudy/{id}` | `ResearchStudy` | no |
| GET | `/fhir/ResearchSubject?study={id}` | `Bundle` (searchset) of `ResearchSubject` | no |
| GET | `/fhir/AdverseEvent/{id}` | `AdverseEvent` | no |
| GET | `/fhir/ResearchStudy/{id}/$export-ctri` | `Bundle` (transaction) for CTRI | **yes** |
| POST | `/fhir/AdverseEvent/$report-cdsco` | `Parameters` with the compliance verdict | **yes** |

All responses use `Content-Type: application/fhir+json`. Every error under `/fhir` (404, 400, 401,
405, 500) is returned as a FHIR `OperationOutcome` with the matching HTTP status.

Regulatory exports require an `X-Caller-Id` header (the calling identity written to the audit trail).

### curl examples

```bash
B=http://localhost:8000/fhir

# Reads
curl -s $B/ResearchStudy/trial-001
curl -s "$B/ResearchSubject?study=trial-001"
curl -s $B/AdverseEvent/ae-902

# 404 → OperationOutcome
curl -si $B/ResearchStudy/trial-999

# CTRI registration bundle (audited)
curl -si -H 'X-Caller-Id: ctri-sync@ctru' "$B/ResearchStudy/trial-001/\$export-ctri"

# CDSCO SAE dispatch (audited). ae-901 → COMPLIANT_WITHIN_24H, ae-902 → LATE_DISPATCH
curl -s -X POST "$B/AdverseEvent/\$report-cdsco" \
  -H 'Content-Type: application/fhir+json' \
  -H 'X-Caller-Id: cdsco-dispatcher' \
  -d '{"resourceType":"Parameters","parameter":[{"name":"adverseEvent","valueReference":{"reference":"AdverseEvent/ae-902"}}]}'

# Escalation alerts and audit-chain check
tail storage/logs/escalation-*.log
php artisan audit:verify
```

With Docker, run the last two through `docker compose exec fhir-facade …`.

---

## 3. Design

```
app/
├── Fhir/
│   ├── Mappers/            ResearchStudy, ResearchSubject, AdverseEvent: one class per resource
│   ├── Terminology/        Enums mapping internal codes → FHIR codes (status, phase)
│   ├── Bundles.php         searchset / transaction builders
│   ├── OperationOutcome.php
│   ├── Instant.php         Strict ISO-8601 timestamp parsing (offset required)
│   ├── References.php      Literal and identifier-only (pseudonymous) references
│   └── Systems.php         Code-system and identifier-namespace URIs
├── Services/
│   ├── Ctri/               CTRI transaction bundle builder
│   └── Cdsco/              SAE reporting clock (pure) + reporter
├── Audit/AuditTrail.php    Append-only, hash-chained audit log
├── Http/
│   ├── Controllers/Fhir/   Thin controllers: bind, delegate, respond
│   ├── Middleware/AuditRegulatoryExport.php   The audit interceptor
│   └── Requests/           Input validation for search and $report-cdsco
├── Events, Listeners/      SAE escalation event → escalation log
└── Exceptions/FhirExceptionRenderer.php      Every /fhir error → OperationOutcome
```

The layers are kept apart. **Controllers** only handle HTTP. **Services** hold the regulatory rules.
**Mappers** only translate data. The SAE clock does no I/O, so every edge case is a plain unit test.

---

## 4. Mapping decisions

### Trial → `ResearchStudy`

| Source | FHIR | Note |
|---|---|---|
| `id` | `id` | |
| `protocol_title` | `title` | |
| `status` | `status` | `recruiting` → `active` (R4 has no "recruiting" code); `approved` → `approved` |
| `phase` | `phase` | `Phase III` → `phase-3`, `Phase II` → `phase-2` (HL7 `research-study-phase`) |
| `sponsor_name` | `sponsor.display` | No Organization resource exists to reference |
| `ctri_registration_id` | `identifier` (use `official`) | |
| `ethics_committee_approval_no` | `identifier` (use `secondary`) | R4 has no dedicated element |
| `target_enrollment` | `enrollment` → contained `Group` (`actual: false`, `quantity`) | R4 models enrollment as `Reference(Group)` |
| `participating_sites_count` | extension `participating-sites-count` | Declared count; the seed only names one site per trial |
| `created_at` | not mapped | Record creation time, not a study period |

### Subject → `ResearchSubject`

| Source | FHIR | Note |
|---|---|---|
| `subject_screening_code` | `id`, `identifier`, `individual.identifier` | The only identity that leaves the system |
| `trial_id` | `study` → `ResearchStudy/{id}` | |
| `status` | `status` | `enrolled` → `on-study` |
| `enrollment_date` | `period.start` | |
| `site_institution` | extension `site-institution` | Needed for site metrics; not personal data |
| `hospital_patient_id` | **never mapped or selected** | Direct identifier, see §5 |
| `gender`, `birth_year` | **not mapped** | Data minimisation, see §5 |

R4 makes `ResearchSubject.individual` a required `Reference(Patient)`. Serving a Patient resource
would expose exactly the demographics we must withhold. So it is a **logical reference**: it carries
`type: Patient` plus the screening-code identifier, and no Patient resource exists.

### Adverse event → `AdverseEvent`

| Source | FHIR | Note |
|---|---|---|
| `event_description` | `event.text` | |
| `severity: SERIOUS` + `is_life_threatening` | `seriousness` | `SeriousIsLifeThreatening` / `Serious` / `Non-serious` |
| `occurred_at` | `date` | |
| `reported_at` | `recordedDate` | |
| `trial_id` | `study` → `ResearchStudy/{id}` | Link by reference |
| `subject_screening_code` | `subject` (logical reference by identifier) | R4 `subject` cannot target ResearchSubject |
| `statutory_clock_hours`, `expected_compliance_status` | not mapped | Recomputed by the service, see §6 |

`actuality` is always `actual`, because R4 requires it. The source field `severity: SERIOUS` is a
regulatory *seriousness* flag, not a clinical *intensity* (ICH E2A keeps the two apart). That is
why FHIR `severity` (mild/moderate/severe) is left empty: the source does not record it.

### CTRI transaction bundle (`$export-ctri`)

This is a `Bundle` of type `transaction`, and every entry is a `PUT` with a stable id, so the
registry can replay the same sync safely. It contains:

- the `ResearchStudy`, with phase, CTRI and ethics-approval identifiers, target enrollment and declared site count;
- one `Location` per enrolling site;
- one `Group` per site (`actual: true`) whose `quantity` is the number of subjects enrolled there.

Counts are aggregated in SQL. No participant-level resource is sent to CTRI.

The seed has no ethics committee name or approval date, so only the approval number is sent.
Identifier namespaces use a placeholder `ctru.chakra.example` domain until NRCeS/ABDM publish
official URIs ([`app/Fhir/Systems.php`](app/Fhir/Systems.php)).

---

## 5. Privacy (DPDP Act 2023)

`hospital_patient_id` is a direct identifier, so it must stay at the hospital. Privacy is enforced
**by design**, using an allow-list:

1. **Never loaded.** External code reads subjects only through `TrialSubject::scopeShareable()`,
   which selects a fixed list of columns. The identifier is never read from the database for an API call.
2. **Never mapped.** Each mapper names the fields it emits; nothing is copied wholesale.
3. **Backstop.** The model's `$hidden` also strips it from any accidental `toArray()` or `toJson()`.
4. **Aggregates only to CTRI.** The registry gets site counts, not subjects.
5. **Tested.** `DataMaskingTest` calls every endpoint, including both exports, and checks that no raw
   body contains the key name, the `MRN-` prefix or any real hospital id from the database.

`gender` and `birth_year` are also withheld. No required output needs them. With a small site
cohort, sex plus birth year can be enough to re-identify a participant, so under the DPDP
principle of data minimisation they are not shared. The adverse-event link uses the screening code, so no
internal subject key ever crosses the boundary.

---

## 6. CDSCO 24-hour SAE clock

The service computes `reported_at − occurred_at` itself
([`SaeReportingClock`](app/Services/Cdsco/SaeReportingClock.php)). It never trusts the stored
`statutory_clock_hours`. If that stored value disagrees with the computed latency, a data-quality
warning is logged.

| Seed event | Computed latency | Result |
|---|---|---|
| ae-901 | 5.75 h | `COMPLIANT_WITHIN_24H` |
| ae-902 | 51.75 h | `LATE_DISPATCH`, plus an escalation alert |

On `LATE_DISPATCH` (or `UNVERIFIABLE`) a `SaeEscalationRequired` event is raised. Its listener writes
a `CRITICAL` entry to a dedicated log, `storage/logs/escalation-YYYY-MM-DD.log`. Email or pager
alerts would be added as further listeners, with no change to the business logic.

### Edge cases

| Case | Decision | Why |
|---|---|---|
| Exactly 24h 00m 00s | **Compliant** | The rule is "within 24 hours"; only latency *exceeding* 24 h is late. 24h + 1s is late. |
| Precision | Decided on whole **seconds**; hours shown rounded to 2 dp | Rounding must never flip a verdict. |
| Time zones | Both instants converted to absolute time before subtracting | `09:00+05:30` → `03:00Z` is 23.5 h, not 18 h. |
| Timestamp without offset | `UNVERIFIABLE` + escalation | `2026-03-12T14:30` could be UTC or IST, a 5.5 h ambiguity that can flip the verdict. We refuse to guess. |
| Missing `occurred_at` / `reported_at` | `UNVERIFIABLE` + escalation | Compliance cannot be proven, so it is treated as a possible breach and not as fine. |
| `reported_at` before `occurred_at` | `UNVERIFIABLE` + escalation | Data-integrity error. |
| Impossible date (`2026-02-30`) | `UNVERIFIABLE` + escalation | Rejected by the strict parser. |
| Non-serious event | `NOT_APPLICABLE`, no escalation | The 24 h statutory clock applies to SAEs only. |
| Window length | `config/fhir.php` (`sae_reporting_window_hours`) | A rule change should not need a code change. |

Timestamps are stored as the original ISO-8601 text, so the offset the site sent is never lost.

---

## 7. Audit trail

The middleware [`AuditRegulatoryExport`](app/Http/Middleware/AuditRegulatoryExport.php) wraps both
regulatory exports. For every call it appends a row with these fields:

| Field | Content |
|---|---|
| `recorded_at` | UTC timestamp, in microseconds |
| `caller` | `X-Caller-Id`. Required, and limited to a safe character set so it cannot inject into logs |
| `action` | `ctri.export` or `cdsco.sae-report` |
| `request_method`, `request_path`, `response_status` | What was asked and what happened. Failed exports (e.g. 404) are logged too |
| `payload_sha256` | SHA-256 of the **exact response bytes** |
| `previous_hash`, `entry_hash` | Hash chain |

The payload hash is also returned in the `X-Payload-SHA256` response header, so the receiver can
check integrity on their side.

**Immutability** has three layers:
1. The Eloquent model throws on update and delete.
2. SQLite triggers reject `UPDATE` and `DELETE` on `audit_logs`, even from raw SQL.
3. Each entry hashes its own fields together with the previous entry's hash. Editing, deleting or
   reordering any row therefore breaks the chain from that point. `php artisan audit:verify`
   recomputes the chain and reports the first broken entry.

---

## 8. Tests

`php artisan test` runs 44 tests (227 assertions) against an in-memory SQLite database seeded from the fixture.
GitHub Actions runs Pint and the full suite on every push ([`.github/workflows/tests.yml`](.github/workflows/tests.yml)).

| Required test | Where |
|---|---|
| 1. `hospital_patient_id` never in FHIR output | `tests/Feature/DataMaskingTest.php` |
| 2. Reports > 24 h get `LATE_DISPATCH` | `tests/Unit/SaeReportingClockTest.php` (all edge cases above), `tests/Feature/CdscoReportTest.php` (end to end, including the escalation) |
| 3. Unknown study → 404 `OperationOutcome` | `tests/Feature/NotFoundTest.php` |

The suite also covers the audit trail (payload hash, chain, forgery detection, blocked
updates/deletes, missing caller → 401), the resource shapes in `FhirResourceTest`, and the
docs page in `ApiDocsTest`.

---

## 9. Production next steps

These are out of scope for this assessment, but would be needed before going live:

- Caller identity from mTLS or SMART-on-FHIR OAuth instead of a plain header.
- Validate output against the official R4 `StructureDefinition`s (for example with the HL7 validator in CI).
- Publish the custom extensions as StructureDefinitions, and swap the placeholder namespaces for NRCeS/ABDM URIs.
- Anchor the audit chain head periodically to external WORM storage, so a full rewrite is detectable too.
- Add a `CapabilityStatement` at `GET /fhir/metadata`.
