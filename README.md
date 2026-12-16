# De Honingboekhouding

A Laravel application that imports messy honey-harvest CSV files from the members of
beekeepers' association *De Zoemende Zode*, normalizes them into a single SQLite
database, and provides an export and reports (terminal, JSON API and a browser page).

---

## Table of contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
  - [Import](#1-import)
  - [Export](#2-export)
  - [Report (terminal)](#3-report-terminal)
  - [Report (browser and JSON)](#4-report-browser-and-json)
- [How it works](#how-it-works)
- [Database schema](#database-schema)
- [Data cleaning](#data-cleaning)
- [Assumptions](#assumptions)
- [Design decisions](#design-decisions)
- [Quality and testing](#quality-and-testing)
- [Known limitations and future work](#known-limitations-and-future-work)

---

## Requirements

| Tool     | Version                                |
|----------|----------------------------------------|
| PHP      | 8.3+ (required by Laravel 13)          |
| Composer | 2.x                                    |
| SQLite   | 3.35+ (with the `pdo_sqlite` extension) |

No Node.js or frontend build step is needed.

---

## Installation

```bash
git clone https://github.com/rakin-tanis/De-Honingboekhouding.git honingboekhouding
cd honingboekhouding

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate --seed
```

The seeders load:

- the **6 known CSV templates** (column mappings), and
- the **6 canonical apiaries** with all known spelling variants (aliases).

---

## Usage

### 1. Import

Import one or more CSV files. The delimiter and the template are detected automatically.

```bash
php artisan honey:import dataset/*.csv
php artisan honey:import dataset/01_standaard_export_01.csv ../dataset/05_backup_tab_01.csv
```

At the end, the command prints a summary and up to 20 row-level messages
(rejected rows and duplicates), each with its file name and line number.

The import is **idempotent**. Importing the same file twice adds nothing the second time:

```text
Total: 539 records.
0 harvests successfully imported.
Error Details(539):
| 01_standaard_export_01.csv | 2 | Already in database |
...
```

Expected result for the full dataset (36 files, a fresh database):

| Total rows | Imported | Duplicates | Rejected |
|-----------:|---------:|-----------:|---------:|
| 19,404     | 19,403   | 1          | 0        |

The single duplicate is row 2 of `05_backup_tab_01.csv`, an exact copy of row 2 of
`01_standaard_export_01.csv`.

### 2. Export

Export all normalized data as one clean CSV file:

```bash
php artisan honey:export                       # storage/app/exports/harvests.csv
php artisan honey:export /path/to/output.csv
php artisan honey:export --force               # overwrite an existing file
```

The output file has:

- one delimiter (`,`) and UTF-8 encoding;
- one date format (`YYYY-MM-DD`);
- one weight unit (kg, in its own column);
- canonical apiary names;
- deterministic ordering (date, apiary, member, colony).

The file is first written to a temporary file and then renamed, so an interrupted
export never leaves a half-written file behind.

### 3. Report (terminal)

```bash
php artisan honey:report               # uses the latest year in the data
php artisan honey:report --year=2025
```

The command shows:

1. the total yield per apiary per year;
2. the top 5 best-performing colonies of the chosen year;
3. members who have not submitted anything in the chosen season.

### 4. Report (browser and JSON)

Start the built-in PHP web server:

```bash
php artisan serve
# or, without Artisan:
php -S 127.0.0.1:8000 -t public
```

| URL                                 | Description                                         |
|-------------------------------------|-----------------------------------------------------|
| `GET /reports`                      | Plain HTML page that loads the data asynchronously (`fetch`) |
| `GET /api/reports`                  | JSON for the latest year                            |
| `GET /api/reports?year=2025`        | JSON for a given year (`422` if the year is invalid) |

Example response:

```json
{
  "year": 2025,
  "available_years": [2025],
  "yield_per_apiary_per_year": [
    { "year": 2025, "apiary": "Bosrand", "total_grams": 48106370 }
  ],
  "top_colonies": [
    { "member": "Owen de Groot", "colony": "VOLK-12", "harvests": 14, "total_grams": 251300 }
  ],
  "members_without_harvests": []
}
```

The API returns weights in **grams as integers**. Formatting (kg, Dutch number
format) is the job of the client.

---

## How it works

```text
CSV file
  │
  ├─ CsvService           detect delimiter, strip BOM, read rows lazily (generator)
  ├─ TemplateService      header signature → known template → map columns to canonical fields
  ├─ HarvestService       normalize one row → HarvestDto (typed, validated)
  │     ├─ DateParser         8 date notations → DateTimeImmutable
  │     ├─ WeightParser       kg / g / "21700g" / "14,4" → integer grams
  │     ├─ ApiaryService      spelling variant → canonical apiary
  │     └─ MemberService      member name → member id (created on first sight)
  ├─ duplicate check      in this run (in memory) and in the database (by signature)
  └─ batch insert         500 rows per query
        │
        ▼
     SQLite  ──►  ExportHarvestsCommand (CSV)
             ──►  ReportService ──► ReportCommand (terminal)
                                └─► ReportController (JSON) ──► /reports (HTML + fetch)
```

### Project structure

```text
app/
├── Console/Commands/    ImportHarvestsCommand, ExportHarvestsCommand, ReportCommand
├── Dto/                 HarvestDto, CsvTemplateDto, ErrorDetailDto
├── Http/Controllers/    ReportController
├── Models/              Harvest, Member, Apiary, ApiaryAlias, CsvTemplateMapping
├── Normalizers/         DateParser, WeightParser
├── Services/            CsvService, TemplateService, HarvestService, ApiaryService,
│                        MemberService, ReportService
└── Utils/               Utils (string helpers)
database/
├── migrations/
└── seeders/             CsvTemplateMappingSeeder, ApiarySeeder
resources/views/         reports.blade.php
```

---

## Database schema

```text
members                 apiaries                apiary_aliases
─────────────           ─────────────           ─────────────────
id                      id                      id
name                    name (unique)           name
name_key (unique)                               apiary_id → apiaries

harvests                                        csv_template_mappings
─────────────────────────────                   ─────────────────────
id                                              id
date                                            signature (unique)
member_id  → members                            name
apiary_id  → apiaries                           headers (json)
colony                                          columns (json)
weight_in_grams (integer)                       default_unit
nectar, quality, notes (nullable)
source_file
signature (unique)
```

- **`harvests.signature`** is a SHA-256 hash of the normalized
  `(member, colony, apiary, date, weight)`. It makes imports idempotent and lets
  the import report *which* rows were skipped as duplicates.
- **`members.name`** keeps the original spelling for display.
  **`members.name_key`** is the normalized form (lowercase, single spaces) used for matching.
- Weights are stored as **integer grams**, which avoids floating-point rounding errors.

---

## Data cleaning

| Problem in the source files                           | How it is handled |
|-------------------------------------------------------|-------------------|
| 4 delimiters (`,` `;` `\|` TAB)                       | Detected from the header line |
| UTF-8 BOM                                             | Stripped from the first header |
| 6 different templates (names, order, number of columns) | Header signature → template mapping stored in the database |
| Unknown template                                      | File is skipped with a clear error; other files continue |
| Dates in 8 notations, Dutch month names (`14 september 2025`, `7 jul 2025`) | `DateParser`; invalid dates (e.g. 31-02) are rejected |
| Weights in kg, grams, `21700g`, `605 g`, `14,4`       | `WeightParser`; a unit suffix in the value wins over the unit column |
| 30 spelling variants of 6 apiaries (`AdK`, `Kerk`, `achter d kerk` …) | Alias table, compared case- and whitespace-insensitively |
| Extra whitespace in names                             | Trimmed and collapsed |
| Exact duplicate rows across files                     | Detected by signature and reported, not inserted |
| `Lidnummer` / `MemberID` is not consistent (one ID used for several names) | Ignored; members are identified by name |

---

## Assumptions

These points are not specified in the assignment. I made a decision and documented it here.

1. **Season = calendar year.** All harvest dates fall between April and September.
   "This season" in the report means the selected year (default: the latest year
   in the data).
2. **Dates are day-first** (`02-07-2025` = 2 July 2025). No date in the dataset
   contradicts this.
3. **A weight without a unit is in kilograms**, unless the template defines a default unit.
4. **A colony is identified by member + colony label.** The templates use five
   numbering schemes (`VOLK-12`, `v12`, `V-112`, `Bijen 12`, `Koningin M`), and the
   same label is used by many members. Nothing in the data links these schemes, so
   colonies are **not merged across templates**.
5. **Same member, colony, apiary and date, but a different weight = two separate
   harvests.** This occurs a few times across files. Dropping one of them would lose data.
6. **"Best performing" = highest total yield** in the selected year. Ties are
   ordered by member and colony name, so the result is deterministic.
7. **Nectar and quality are stored as given** (only whitespace is cleaned). The
   quality column uses five different scales (`4/5`, `9`, `Perfect`, `zeer goed`, …)
   and converting between them would be guesswork.
8. With the provided dataset, **every member submitted data in 2025**, so the
   "members without submissions" report is empty for 2025. It does list members
   for other years (e.g. `--year=2024`).

---

## Design decisions

### Why Laravel?

- **Artisan commands** for `import`, `export` and `report`, with argument parsing,
  tables and colored output built in.
- **Migrations and seeders** make the schema and the reference data (templates,
  apiary aliases) reproducible.
- **Query builder** for the reports and batch inserts. **Validation** and JSON
  responses for the API with very little code.
- **Testing tools** (`RefreshDatabase`, `getJson`, `assertJson…`) and **Larastan**
  for static analysis.
- It is also the framework the team works with.

**Trade-off:** Laravel is heavier than a few plain PHP scripts. For a project with a
CLI, a database, an API and tests, I think its structure is worth it.

### Other decisions

- **Templates in the database, not in code.** A new template means a new seeder
  row, not a code change. (A possible next step: let the user map an unknown
  template interactively.)
- **DTOs between parsing and persistence.** `HarvestService::normalize()` returns
  a `readonly` `HarvestDto` and never touches the database. Normalization can be
  unit-tested without a database, and a DTO that exists is always valid.
- **Streaming everywhere.** CSV files are read with a generator, the export uses
  `lazy()`, and inserts happen in batches of 500. Memory use stays flat
  regardless of file size.
- **No silent data loss.** The import checks that the number of inserted rows
  matches the expected number and fails loudly if it does not. Every row is
  accounted for: imported, duplicate, or rejected (with a reason).
- **Data-safe migrations.** The migration that introduces the `members` table
  backfills existing harvests, and its `down()` restores the original column.
- **Services return raw data.** `ReportService` returns integers in grams. The
  terminal command and the browser page format the numbers themselves.
- **Plain HTML + `fetch`.** No build step. Values are inserted with
  `textContent`, never `innerHTML`, to avoid XSS from CSV content.

---

## Quality and testing

```bash
php artisan test          # PHPUnit
composer analyse          # Larastan / PHPStan
./vendor/bin/pint         # code style
```

| Area              | Tests |
|-------------------|-------|
| `DateParser`      | All notations from the dataset, invalid dates, unknown months |
| `WeightParser`    | Units, suffixes, decimal comma, invalid values |
| Import            | Idempotency, duplicate detection across files |
| `ReportService`   | Totals, top colonies per member, members without harvests |
| API               | JSON structure, invalid year (422), empty database |

---

## Known limitations and future work

- **Colonies are not linked across templates** (see assumption 4). Once the
  association provides a mapping, a `colony_aliases` table (like the apiary
  aliases) can merge them.
- **Quality scores are not normalized** to one scale.
- **Nectar names are mixed Dutch/English** (`Summer` in `export_app`). A small
  mapping table would fix this.
- **Unknown templates are rejected.** An interactive mapping step
  (Laravel Prompts) could let the treasurer map new columns once and reuse the result.
- **Unknown apiary spellings are rejected** per row. They are reported with a line
  number, so they can be added to the alias table.
- The browser page has no authentication. This is fine for local use, but it
  would be needed before deploying it anywhere.