# Yearly Planner

A privacy-first, open-access, bilingual (**English / မြန်မာ**) yearly planner and printable PDF studio built with **Laravel 13**, **Blade**, **Alpine.js**, **Tailwind CSS v4**, **PostgreSQL**, and **mPDF**.

**Author:** Yan Naing Myint  
**Facebook:** https://www.facebook.com/yannaingcw  
**Repository:** https://github.com/orcakrilozona-cv/yearlyplanner
**License:** [MIT License](LICENSE)

Users plan directly in their browser with zero accounts or server-side user storage, and can export print-ready multi-layout PDFs on demand without persisting personal planner content on the server.

---

## Features

- **Zero-account, browser-resident workspace**: Planner state is automatically persisted to browser `localStorage` (`yearly-planner.v2`, with automatic migration from `yearly-planner.v1`) and detects concurrent edits across tabs via the `storage` event.
- **Three planner & PDF layouts**:
  - **Matrix**: All 12 months in a single-page overview (`4×3` in landscape, `3×4` in portrait for PDF).
  - **Quarterly**: Q1–Q4 breakdown (`2` quarters per page across `2` pages in PDF) with quarter focus fields, quarter focus filters in the UI, and per-quarter highlights & key dates in PDF.
  - **Monthly**: A cover page with a 12-month index and yearly overview followed by 12 dedicated monthly spreads featuring per-month editable focus, monthly goals & priorities, monthly notes & reflection, and chronological month agendas in both UI and PDF.
- **Bilingual UI & PDF exports (`EN` / `မြန်မာ`)**: Topbar language switcher translates the entire interface, calendar labels, themes, holiday presets, and PDF outputs between English and Burmese (with `Pyidaungsu` Unicode font shaping via `mPDF`).
- **Full calendar customization**:
  - Supports any year from `1900` to `2200` (with leap-year calculations and day-of-year progress tracking).
  - Configurable **Monday** or **Sunday** week start, with ISO / Sunday week numbers.
  - Single-day and multi-day span events (up to `1,000` events) with quick duration presets (`1d`, `3d`, `1w`), details, and inline title/subtitle editing.
  - Up to `20` customizable color-coded categories (defaults: `Work`, `Personal`, `Milestones`), live search, and category filtering.
  - Printable metadata panels: owner/organization, subtitle, description, yearly vision/focus, general notes, and key milestones.
- **5 database-seeded visual themes**:
  - **Executive Minimalist** (`executive-minimalist`)
  - **Modern Nordic** (`modern-nordic`)
  - **Cybernetic Dark HUD** (`cybernetic-dark-hud`)
  - **Classic Academic** (`classic-academic`)
  - **Christmas** (`christmas`) — includes seasonal corner artwork, CSS snowfall (disabled under `prefers-reduced-motion`), and Christmas Day highlights.
- **Year-aware public holiday overlays**:
  - Read-only presets served from PostgreSQL and resolved per year using `HolidayCalculator`:
    - `mm` — Myanmar Public Holidays
    - `sg` — Singapore Public Holidays
    - `us` — United States Federal Holidays
    - `global` — International Observances
- **Client-side JSON backup & restore**: Export and re-import planner state (`yearly-planner-{year}.json`, up to 5 MiB) entirely in the browser using `Blob` and `FileReader`.
- **Universal calendar export**: Download a local RFC 5545-compatible `.ics` file containing planned events and currently loaded read-only holiday overlays for import into Google Calendar, Apple Calendar, Outlook, and other calendar applications. No calendar export data is sent to the server.
- **Stateless PDF export**: Generates **A4**, **A3**, or **Letter** PDFs in **landscape** or **portrait** orientation via `mpdf/mpdf` (`MpdfPlannerPdfService`) with OpenType Myanmar script shaping. Requests are limited to 2 MiB by default (`PDF_EXPORT_MAX_BYTES`), with at most two concurrent renders by default (`PDF_EXPORT_MAX_CONCURRENT`).
- **Keyboard shortcuts**: `/` (focus search), `1` / `2` / `3` (switch Matrix / Quarterly / Monthly layout), `t` (jump to today), `n` (add entry).

---

## Privacy & Security Architecture

Yearly Planner is designed so personal planning content is never stored on the server:

1. **Client-only persistence**: Planner metadata, notes, categories, and events live in Alpine.js state and browser `localStorage`. Derived holiday overlays are excluded from the stored envelope (`storageEnvelope()`).
2. **Stateless PDF rendering (`POST /export/pdf`)**:
   - Validated by `ExportPlannerRequest` with strict field allowlisting, real calendar date checks, year range checks (`1900–2200`), and collection caps (`20` categories, `1,000` events, `500` holidays).
   - Validation failures throw an immediate JSON `422` response so rejected planner payloads are never flashed into Laravel session state.
   - `PreventRequestBodyLogging` middleware clears `$request->request` and JSON parameter bags in a `finally` block after the request finishes.
   - Server-side `MpdfPlannerPdfService` overrides `theme_variables` from the active `PlannerTheme` record and resolves `holidays` from the active `HolidayPreset` when `holiday_preset` is selected (preventing tampered client colors, titles, or dates).
   - `LimitPdfRequestBody` rejects declared export bodies over the configured 2 MiB default before validation or rendering, and `LimitPdfConcurrency` caps simultaneous mPDF renders when the cache store supports locks.
3. **Anonymous aggregate metrics only**: PostgreSQL stores only seeded themes, read-only holiday presets, and anonymous daily export counts (`export_metrics` keyed by `theme_slug`, `layout_type`, `paper_size`, and `exported_date`).
4. **HTTP security & rate limiting**:
   - `SecurityHeaders` middleware sets `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, a `Content-Security-Policy`, and HSTS on production HTTPS requests.
   - Named rate limiters in `AppServiceProvider`: `planner-export` (`5` requests/minute) and `holiday-presets` (`60` requests/minute).

---

## Tech Stack

- **Backend**: PHP `^8.3`, Laravel `^13.17`, `mpdf/mpdf` `^8.3`
- **Frontend**: Blade, Alpine.js `^3.17.6`, Tailwind CSS `^4.0.0`, Vite `^8.0.0`
- **Typography**: `Pyidaungsu` (`2.5.3` Regular & Bold) for Myanmar Unicode PDF shaping, `Instrument Sans` via Bunny Fonts
- **Database**: PostgreSQL (intended production store) / SQLite (supported for local dev & PHPUnit tests)
- **Tooling**: PHPUnit `^12.5`, Node.js built-in test runner (`node --test`), Laravel Pint `^1.27`

## Project metadata

- **Author:** Yan Naing Myint
- **Facebook:** https://www.facebook.com/yannaingcw
- **Repository:** https://github.com/orcakrilozona-cv/yearlyplanner


## Requirements

- PHP `>= 8.3` with standard Laravel extensions (`pdo_pgsql` and/or `pdo_sqlite`, `mbstring`, `xml`, and the extensions required by mPDF)
- Composer
- Node.js & npm
- PostgreSQL (or SQLite for local development)

---

## Setup

### 1. Install dependencies & configure environment

```sh
composer install
cp .env.example .env
php artisan key:generate
```

Configure PostgreSQL in `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=yearly_planner
DB_USERNAME=postgres
DB_PASSWORD=your-password

SESSION_DRIVER=array
CACHE_STORE=array
QUEUE_CONNECTION=sync
```

> **Local SQLite option**: For quick local development without PostgreSQL, set `DB_CONNECTION=sqlite` in `.env` (and remove/comment the `DB_HOST`–`DB_PASSWORD` lines) and ensure `database/database.sqlite` exists (`touch database/database.sqlite`).

### 2. Migrate, seed, build assets, and run

```sh
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

For hot-reloading during development, run `npm run dev` alongside `php artisan serve` (or use `composer run dev`).

### Automated deployment

The executable [`deploy.sh`](deploy.sh) updates a checked-out release from Git and runs the required Composer, npm, and Laravel commands automatically:

```sh
./deploy.sh
```

The default workflow is:

1. Verify Git, PHP, Composer, npm, `.env`, `composer.lock`, and `package-lock.json`.
2. Require the configured branch (`main` by default), a clean worktree, and a fast-forward-only update.
3. Run `git fetch --prune` and `git pull --ff-only`.
4. Optionally run `composer audit` and `npm audit`.
5. Enable Laravel maintenance mode.
6. Run `composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader`.
7. Run `npm ci --include=dev --ignore-scripts` and `npm run build`.
8. Run `php artisan optimize:clear`.
9. Run `php artisan migrate --force`.
10. Run `php artisan db:seed --force` by default.
11. Create `public/storage` when needed.
12. Run `php artisan optimize`.
13. Optionally restart queue workers.
14. Leave maintenance mode and optionally check the configured health endpoint.

The script uses `set -Eeuo pipefail`, refuses tracked or unexpected untracked changes by default, does not execute npm lifecycle scripts during deployment, and restores normal application mode if a deployment command fails.

Optional environment variables:

| Variable | Default | Purpose |
| :--- | :--- | :--- |
| `DEPLOY_REMOTE` | `origin` | Git remote to update from. |
| `DEPLOY_BRANCH` | `main` | Branch to deploy. |
| `DEPLOY_ALLOW_DIRTY` | `false` | Set to `true` only when intentionally deploying with local changes. |
| `RUN_DB_SEED` | `true` | Set to `false` to skip `db:seed --force`. |
| `RUN_STORAGE_LINK` | `true` | Set to `false` to skip `storage:link`. |
| `RESTART_QUEUE_WORKERS` | `false` | Set to `true` to run `php artisan queue:restart`. |
| `RUN_SECURITY_AUDIT` | `false` | Set to `true` to run Composer and npm audits before maintenance mode. |
| `DEPLOY_HEALTHCHECK_URL` | empty | Optional URL such as `https://planner.example.com/up` checked after deployment. |

Example:

```sh
RUN_SECURITY_AUDIT=true \\
RESTART_QUEUE_WORKERS=true \\
DEPLOY_HEALTHCHECK_URL=https://planner.example.com/up \\
./deploy.sh
```

Do not put secrets in command history or in the script. Keep database credentials, application keys, and service credentials in the server environment or secret manager.

### Cache migration after Laravel 13 upgrades

Laravel 13 disables arbitrary class unserialization from cache by default. Yearly Planner therefore caches active planner themes as plain arrays under the versioned key `planner:themes:v3`; it does not cache Eloquent models or collections. This avoids incomplete-object errors from older serialized cache entries such as `planner:themes:v2`.

After a manual deployment or Laravel/framework upgrade, refresh the framework caches:

```sh
php artisan optimize:clear
php artisan optimize
```

The automated deployment script runs these commands automatically. Do not enable arbitrary cache class unserialization to work around stale entries; deploy the primitive-array cache contract instead.

---

## Production Installation

### 1. Install production dependencies & build assets

```sh
composer install --no-dev --optimize-autoloader
# Vite requires the development dependencies to compile the production bundle.
npm ci --include=dev --ignore-scripts
npm run build
```

### 2. Configure the production environment

Copy `.env.example` to `.env` (if not already provisioned by your platform), generate an application key (`php artisan key:generate`), and set production values:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://planner.example.com
TRUSTED_PROXIES=10.0.0.0/8,192.168.0.0/16

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=yearly_planner
DB_USERNAME=yearly_planner_user
DB_PASSWORD=strong-secret-password

# Use a shared cache store (e.g. Redis) so rate limiters and theme/preset caches work across instances
CACHE_STORE=redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=null

# Use a durable/shared session driver so CSRF tokens work across workers
SESSION_DRIVER=redis
SESSION_STORE=redis
SESSION_SECURE_COOKIE=true

PDF_EXPORT_MAX_BYTES=2097152
PDF_EXPORT_MAX_CONCURRENT=2
PDF_EXPORT_LOCK_SECONDS=120
# PDF_EXPORT_TEMP_DIR=/absolute/private/path (optional; default: storage/app/private/mpdf)

LOG_CHANNEL=daily
LOG_LEVEL=warning
```

> **Note on CSRF & sessions**: `POST /export/pdf` uses Laravel's `web` middleware group (including CSRF protection via `<meta name="csrf-token">`). If running multiple app workers or behind a load balancer, configure a shared or stateless session driver (such as `redis` or `cookie`) rather than `array`.

### 3. Migrate, seed, and cache framework configuration

```sh
php artisan migrate --force
php artisan db:seed --force
php artisan optimize
```

### 4. Permissions, web server & reverse proxy

- Point your web server's document root (Nginx / Apache / FrankenPHP / Caddy) to the `public/` directory and pass PHP requests to PHP-FPM (`>= 8.3`).
- Ensure `storage/`, `storage/app/private/mpdf/`, and `bootstrap/cache/` are writable by the PHP process user. The mPDF temporary directory is created or secured with owner-only permissions and must remain outside the public web root.
- Serve the application over **HTTPS** (`SecurityHeaders` automatically sends `Strict-Transport-Security` when `APP_ENV=production` and `$request->isSecure()` is true).
- When running behind a reverse proxy or load balancer, set `TRUSTED_PROXIES` to the proxy CIDRs or addresses in `.env`; do not use `*` unless every network path to the application is controlled. This configures HTTPS detection and per-IP rate limiting (`planner-export`, `holiday-presets`) to use the intended client information.
- Set `PDF_EXPORT_MAX_BYTES` no higher than the web server/PHP `post_max_size`; the application rejects larger declared request bodies before PDF rendering. Keep the default shared cache store (`redis` or database) for rate limiting and the PDF concurrency funnel.
- Configure an explicit log rotation/retention policy and back up PostgreSQL regularly (verifying restoration). Generated PDFs and planner payloads are intentionally never cached or persisted.

---

## Routes & API Endpoints

| Method | URI | Name | Middleware | Description |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/` | `planner.index` | `web`, `SecurityHeaders` | Renders the browser-resident planner workspace with cached active themes and holiday preset catalog. |
| `GET` | `/api/presets/holidays/{code}/{year?}` | `api.presets.holidays` | `web`, `throttle:holiday-presets` | Returns read-only, year-resolved holiday JSON (`mm`, `sg`, `us`, `global`; `year` `1900`–`2200`, defaulting to current year) with `Cache-Control: public, max-age=3600, s-maxage=3600`. |
| `POST` | `/export/pdf` | `planner.export` | `web`, `PreventRequestBodyLogging`, `throttle:planner-export`, `LimitPdfRequestBody`, `LimitPdfConcurrency` | Validates planner payload and streams a stateless PDF download (`matrix`, `quarterly`, or `monthly`) with a 2 MiB default body cap, bounded concurrent rendering, and `Cache-Control: no-store, private`. |
| `GET` | `/up` | — | — | Built-in Laravel health check endpoint. |

Calendar `.ics` export is intentionally browser-only: use **Style & workspace settings → Export .ics**. The generated file contains all currently active events and loaded holiday overlays for the selected year and is never uploaded to the application.

---

## Database Schema

All application tables are created by migrations in `database/migrations/` and populated by `DatabaseSeeder`:

- `planner_themes` — Visual theme definitions (`slug`, `name`, `description`, `preview_badge_color`, `css_variables` `jsonb`, `is_active`).
- `holiday_presets` — Preset catalog (`code`, `name`, `region`, `is_active`).
- `holiday_preset_items` — Holiday rules linked to a preset (`rule_type`: `fixed`, `nth_weekday`, `last_weekday`, `easter_offset`; `month`, `day`, `weekday`, `occurrence`, `offset_days`, nullable `year`, `title`, `category_color`).
- `export_metrics` — Anonymous daily export counters with a unique index on `(theme_slug, layout_type, paper_size, exported_date)`.

---

## Project Structure

```text
app/
├── Contracts/PlannerPdfService.php          # PDF service contract
├── HolidayRuleType.php                      # Enum: fixed, nth_weekday, last_weekday, easter_offset
├── Http/
│   ├── Controllers/
│   │   ├── PlannerController.php            # Workspace view & PDF export endpoint
│   │   └── PresetApiController.php          # Read-only holiday preset JSON endpoint
│   ├── Middleware/
│   │   ├── PreventRequestBodyLogging.php    # Clears export payload after request handling
│   │   └── SecurityHeaders.php              # CSP, HSTS, nosniff, Referrer & Permissions policies
│   └── Requests/ExportPlannerRequest.php    # Strict validation & payload allowlist
├── Models/
│   ├── ExportMetric.php
│   ├── HolidayPreset.php
│   ├── HolidayPresetItem.php
│   └── PlannerTheme.php
├── Providers/AppServiceProvider.php         # Service bindings & rate limiters
└── Services/
    ├── MpdfPlannerPdfService.php            # Stateless mPDF generation & metric tracking
    ├── HolidayCalculator.php                # Rule-based & year-specific date resolver
    ├── HolidayPresetService.php             # Cached preset catalog & resolution
    └── PdfPlannerViewBuilder.php            # Theme colors, contrast, and calendar grid builder
database/
├── migrations/                              # Themes, holiday presets/items, export metrics
└── seeders/DatabaseSeeder.php               # Seeds 5 themes and 4 holiday presets
resources/
├── css/app.css                              # Theme styles, responsive workspace, dialogs, animations
├── js/
│   ├── app.js                               # Alpine.js `plannerApp` component & browser interactions
│   ├── calendar-export.js                   # Local RFC 5545 `.ics` calendar generator
│   └── planner-state.js                     # Pure state normalization, validation, & backup logic
└── views/
    ├── layouts/app.blade.php
    ├── planner/                             # Main workspace, month cards, notes, modals
    └── pdf/                                 # mPDF templates for matrix, quarterly, and monthly layouts
routes/
└── web.php                                  # Application routes
deploy.sh                                    # Fast-forward Git pull and automated deployment
tests/
├── Feature/PlannerTest.php                  # HTTP, privacy, validation, preset, and PDF export tests
└── js/
    ├── planner-state.test.js                 # Node.js state & backup normalization tests
    └── calendar-export.test.js                # RFC 5545 calendar export tests
```

---

## Testing & Verification

```sh
# Run PHPUnit suite (uses SQLite :memory: via phpunit.xml)
php artisan test

# Run JavaScript state/backup unit tests
npm run test:js

# Verify registered routes and production asset build
php artisan route:list
npm run build
```

Code formatting can be checked with Laravel Pint:

```sh
./vendor/bin/pint --test
```

---

## License & Credits

### License

This project is licensed under the **[MIT License](LICENSE)** ([OSI MIT License](https://opensource.org/license/MIT)) — Copyright © 2026 [Yan Naing Myint](https://www.facebook.com/yannaingcw).

### AI Credits

- **[Claude Fable 5.2](https://www.anthropic.com)** — Anthropic
- **[Gemini Hydrogen](https://deepmind.google/technologies/gemini/)** — Google DeepMind

### Core Tech Stack & Typography

- **[PHP](https://www.php.net)** (`^8.3`) — Server-side runtime
- **[Laravel](https://laravel.com)** (`^13.17`) — Application framework
- **[PostgreSQL](https://www.postgresql.org)** — Production system database
- **[SQLite](https://www.sqlite.org)** — Local development & test database
- **[Pyidaungsu Font](https://www.mcf.org.mm/pyidaungsu-font)** (`2.5.3` Regular & Bold) — Myanmar Unicode typography for PDF exports
- **[Bunny Fonts — Instrument Sans](https://fonts.bunny.net)** — Interface typography

### Composer Packages

| Package | Version | Scope | Link |
| :--- | :--- | :--- | :--- |
| `laravel/framework` | `^13.17` | Production | https://laravel.com |
| `mpdf/mpdf` | `^8.3` | Production | https://mpdf.github.io |
| `laravel/tinker` | `^3.0` | Production | https://github.com/laravel/tinker |
| `phpunit/phpunit` | `^12.5.12` | Dev | https://phpunit.de |
| `laravel/pint` | `^1.27` | Dev | https://laravel.com/docs/pint |
| `laravel/boost` | `^2.11` | Dev | https://github.com/laravel/boost |
| `laravel/pail` | `^1.2.5` | Dev | https://github.com/laravel/pail |
| `laravel/pao` | `^1.0.6` | Dev | https://github.com/laravel/pao |
| `fakerphp/faker` | `^1.23` | Dev | https://fakerphp.github.io |
| `mockery/mockery` | `^1.6` | Dev | https://github.com/mockery/mockery |
| `nunomaduro/collision` | `^8.6` | Dev | https://github.com/nunomaduro/collision |

### npm Packages

| Package | Version | Scope | Link |
| :--- | :--- | :--- | :--- |
| `alpinejs` | `^3.17.6` | Runtime | https://alpinejs.dev |
| `tailwindcss` | `^4.0.0` | Dev | https://tailwindcss.com |
| `@tailwindcss/vite` | `^4.0.0` | Dev | https://tailwindcss.com |
| `vite` | `^8.0.0` | Dev | https://vite.dev |
| `laravel-vite-plugin` | `^3.1` | Dev | https://laravel.com/docs/vite |
| `concurrently` | `^10.0.3` | Dev | https://github.com/open-cli-tools/concurrently |
| `@laravel/multiplex` | `^0.4.1` | Optional | https://www.npmjs.com/package/@laravel/multiplex |
