# Tourism Platform

A reusable WordPress foundation for tourism and travel company websites: one custom block theme (`travel-starter`), one custom plugin that owns all business logic and data (`tourism-core`), a Docker Compose development stack, and a documented one-site-per-client production model.

New here? Start with the short guide: [OVERVIEW.md](OVERVIEW.md) (what each part does and how to run it step by step).

- [Status: what is implemented and what was verified](#status-what-is-implemented-and-what-was-verified)
- [1. Project overview](#1-project-overview)
- [2. Architecture overview](#2-architecture-overview)
- [3. Technology stack](#3-technology-stack)
- [4. Repository structure](#4-repository-structure)
- [5. Installation guide](#5-installation-guide)
- [6. Configuration reference](#6-configuration-reference)
- [7. Database documentation](#7-database-documentation)
- [8. Theme documentation](#8-theme-documentation)
- [9. Plugin documentation](#9-plugin-documentation)
- [10. Booking workflow](#10-booking-workflow)
- [11. API documentation](#11-api-documentation)
- [12. DevOps documentation](#12-devops-documentation)
- [13. Testing](#13-testing)
- [14. Troubleshooting](#14-troubleshooting)
- [15. Production readiness checklist](#15-production-readiness-checklist)
- [16. Future roadmap](#16-future-roadmap)

---

## Status: what is implemented and what was verified

Every feature in this document is labelled **Implemented** (the code exists and is covered by the checks listed under *Verified*) or **Planned** (not built). Nothing in the *Planned* list is described anywhere else as working.

| Area | Status |
| --- | --- |
| Block theme `travel-starter`: header, footer, 19 patterns, 19 templates, 2 style variations, accessible navigation, lightbox gallery | Implemented |
| Content model: tours, destinations, hotels (optional), testimonials, FAQs, inquiries; categories, tags, destination types; native custom fields | Implemented |
| Corporate mode (booking off): contact form, WhatsApp button, SEO structured data | Implemented |
| Inquiry booking (default booking mode): server-validated request, reference number, status workflow, admin screens, e-mail notifications | Implemented |
| Instant booking: departures with capacity, server-calculated price, atomic seat reservation. Off by default; enable per site and per tour | Implemented (see the MariaDB note below) |
| REST API `tourism/v1` (inquiries, quote, departures, bookings, staff booking management) | Implemented |
| Payment layer: provider interface, registry, signed and idempotent webhook processing, payment tables and status rules | Implemented as infrastructure. **No payment provider ships with the platform and no public route starts a checkout.** |
| A working Paymob or Stripe integration | **Planned**: needs merchant credentials and a provider test account |
| Development stack (Docker Compose), production per-site stack, Nginx files, backup, restore and health-check scripts | Implemented |
| CI pipeline (GitHub Actions) | Implemented; **its first run on GitHub has not happened yet** |
| Multi-language, multi-currency per site, object storage, Kubernetes manifests, custom React blocks | **Planned** (section 16) |

### Verified in the build environment

| Check | Result |
| --- | --- |
| PHP syntax (all PHP files), JSON validity, JavaScript syntax, shell syntax | pass |
| Unit tests (`tests/unit`) | 19 tests, 647 assertions, 0 failed |
| Integration tests (`tests/integration`) on a real WordPress 7.1.5, PHP 8.3 | 36 tests, 268 assertions, 0 failed |
| Browser tests (`tests/e2e`, Chromium via Playwright) | 32 checks, 0 failed (forms, keyboard, no-JavaScript, admin, accessibility basics) |
| WordPress Coding Standards (PHPCS), PHPStan level 5, ESLint | pass, no errors |
| Backup and restore script logic against a stand-in `docker` command (`tests/ops/scripts-logic.sh`) | pass |
| `docker compose config` on the development file | pass |

### Not verified in the build environment

The environment used to build this repository could not pull Docker images (outbound network was restricted), had no MariaDB server and no Nginx. Be aware of what that means:

- The integration and browser tests ran on WordPress with the **SQLite database adapter**, not MariaDB. Row locks, the `CHECK` constraint on seats, foreign keys and transaction isolation therefore have **not** been exercised against a real MariaDB here.
- `tests/concurrency` (dozens of competing booking requests against real row locks), `tests/ops/backup-restore.sh` (a real backup and restore), `tests/ops/validate-deployment.sh` (`nginx -t` on the generated virtual host) and ShellCheck are wired into CI and **have not been run yet**.
- The containers themselves (the `docker compose up` path, health checks, the WP-CLI container, the production stack) were validated only as configuration.

**Treat the first green run of the CI workflow as the acceptance test for the MariaDB-dependent parts**, and do not run instant booking for a paying client until the concurrency job has passed. Section 13 lists how to run the same checks locally.

---

## 1. Project overview

### What it does

It lets an agency build several premium tourism websites from one tested codebase. Content (tours, destinations, itineraries, galleries, testimonials, FAQs, articles) is managed in the WordPress editor. The same code can run as:

- **A corporate website** (booking off): the visitor browses tours and destinations, reads articles and contacts the company through a form or WhatsApp.
- **A website with booking**: the visitor searches tours, picks a date and party size, sees a server-calculated price and submits a request. In *inquiry* mode the company reviews it and confirms by hand. In *instant* mode the request is confirmed only if the server can reserve the seats on a published departure.

### The business problem

Tourism companies need a distinctive site, but each one is a small project. Rebuilding the booking logic, the data model, the deployment and the security each time is slow and error-prone, and commercial themes mix presentation with data, so a redesign loses content. This repository separates the two: the **plugin** holds everything that must survive a redesign, the **theme** holds only presentation, and the **infrastructure** files give every client an isolated, backed-up deployment.

### Capabilities

- Tours with price, child price, group discounts, duration, highlights, itinerary, inclusions, meeting point and gallery.
- Tour search by text, destination, category, duration band, price range, travel date and travellers, with sorting.
- Booking with server-side price calculation, booking reference, status workflow, audit history and e-mail notifications.
- Admin screens for bookings and departures, plus a custom role for booking staff.
- GDPR-style personal data export and erase tools wired into WordPress.
- Structured data (`TouristTrip`, `BreadcrumbList`) and breadcrumbs. Titles, meta descriptions, Open Graph tags and sitemaps are left to WordPress core and an SEO plugin (section 9).
- Per-client branding through `theme.json` style variations.

### Intended users

| Who | What they do with it |
| --- | --- |
| Agency developers | Clone, brand and deploy a client site; extend with filters and modules |
| DevOps | Run the Compose stacks, Nginx, backups and CI |
| Client editors | Manage content in WordPress with no code |
| Client booking staff | Work the booking list and departures |

---

## 2. Architecture overview

The platform has four layers: the **frontend** (theme templates, patterns, CSS and a small amount of vanilla JavaScript), the **WordPress application** (core, the `tourism-core` plugin, the theme), the **data layer** (MariaDB for content and bookings, the uploads volume for media) and **DevOps** (Docker, Nginx, scripts, CI).

### 2.1 High-level system

```mermaid
flowchart LR
    visitor["Visitor<br/>browser"] -->|HTTPS| nginx["Nginx on the VPS<br/>TLS, headers, rate limits"]
    staff["Client staff<br/>wp-admin"] -->|HTTPS| nginx
    nginx -->|"HTTP, 127.0.0.1 only"| wp["WordPress container<br/>Apache + PHP 8.3"]
    wp --> db[("MariaDB container<br/>content and bookings")]
    wp --> media[("wp_data volume<br/>uploads, wp-config")]
    wp -->|SMTP| mail["Client SMTP provider"]
    wp -.->|"planned: hosted checkout"| pay["Payment provider"]
    pay -.->|"signed webhook"| nginx
    cron["Host cron<br/>backup, health check, WP-Cron"] --> wp
    cron --> backups[("Backups on the host,<br/>copied off the server")]
    ci["GitHub Actions"] -.->|"tests, release archives"| repo["Git repository"]
```

Dotted lines are not implemented as working flows: the payment provider is planned (section 16).

| Component | Responsibility |
| --- | --- |
| Nginx (host) | The only public entry point. Terminates TLS, adds security headers, rate-limits logins and form posts, forwards to the site's loopback port |
| WordPress container | Serves pages, runs the plugin and theme, runs WP-CLI jobs through a separate CLI container |
| MariaDB container | Stores WordPress content and the booking tables. Reachable only on the site's internal Docker network |
| `wp_data` volume | WordPress files, uploads and `wp-config.php`. The platform code is mounted into it separately |
| SMTP provider | Delivers booking and inquiry e-mails (WordPress `wp_mail`, configured by environment variables) |
| Host cron | Runs scheduled WordPress tasks, nightly backups and the health check |
| GitHub Actions | Runs every check and builds the release archives |

### 2.2 WordPress application

```mermaid
flowchart TB
    subgraph core["WordPress core"]
        rest["REST API"]
        blocks["Block editor and renderer"]
        mail["wp_mail"]
        users["Users, roles, nonces"]
    end
    subgraph plugin["tourism-core plugin (all business logic)"]
        content["Content<br/>PostTypes, Taxonomies, Fields"]
        bookingmod["Booking<br/>BookingService, Pricing, Departures"]
        forms["Forms<br/>FormHandler, SubmissionGuard"]
        api["API<br/>RestController"]
        payments["Payments<br/>interface, registry, webhooks"]
        notif["Notifications, Privacy, SEO"]
        adminmod["Admin screens"]
        blocksmod["Dynamic blocks tourism-core/*"]
        db["Database<br/>Migrator, Transaction"]
    end
    theme["travel-starter theme<br/>templates, parts, patterns, CSS"]
    mu["mu-plugin: SMTP from environment"]
    tables[("tour_* tables")]
    theme -->|"places blocks"| blocksmod
    blocksmod --> content
    blocksmod --> forms
    forms --> bookingmod
    api --> bookingmod
    adminmod --> bookingmod
    bookingmod --> db
    payments --> bookingmod
    db --> tables
    notif --> mail
    plugin --> rest
    plugin --> users
    mu --> mail
    blocks --> theme
```

The plugin is a list of modules (`Core\Plugin::modules()`); each implements `Core\Module::register()` and attaches its own hooks. Modules can be added, replaced or removed with the `tourism_core_modules` filter.

### 2.3 Theme and plugin separation

```mermaid
flowchart LR
    subgraph theme["travel-starter (replaceable)"]
        tpl["Templates and patterns<br/>layout, typography, colours"]
        css["theme.css, theme.json"]
    end
    subgraph plugin["tourism-core (permanent)"]
        blk["Blocks: tour-facts, tour-itinerary, booking-form,<br/>tour-search, gallery, faqs, ..."]
        data["Data: tours, destinations, bookings"]
        logic["Rules: pricing, availability, status, security"]
    end
    tpl -->|"the only contract:<br/>block names tourism-core/*"| blk
    blk --> data
    blk --> logic
    other["Any other theme"] -.->|"fallback appends the<br/>essential blocks"| blk
```

The contract between the two is the set of `tourism-core/*` blocks and their `tc-` CSS classes. The theme contains no database access, no pricing and no form handling (its PHP is a few small files: asset registration and one render filter). The plugin contains no theme styling beyond a small stylesheet for its own forms. If the active theme does not declare `add_theme_support( 'tourism-core-templates' )`, the plugin appends the essential blocks (facts, itinerary, gallery and the booking or contact form) to tour, destination and hotel pages, so changing theme never removes the booking form. An integration test covers the fallback, and it was also checked by hand under WordPress's default Twenty Twenty-Five theme.

### 2.4 Booking workflow

```mermaid
sequenceDiagram
    autonumber
    actor V as Visitor
    participant B as Browser (forms.js)
    participant R as REST /bookings
    participant S as BookingService
    participant D as MariaDB
    participant M as Notifier
    V->>B: choose tour, date, travellers
    B->>R: POST /quote
    R-->>B: price calculated on the server
    V->>B: send details
    B->>R: POST /bookings (nonce, token)
    R->>R: nonce, honeypot, rate limit
    R->>S: create(input)
    S->>S: validate and sanitize
    S->>D: replay or duplicate check
    alt inquiry mode
        S->>D: INSERT booking as pending
    else instant mode
        S->>D: UPDATE departure seats (atomic, conditional)
        S->>D: INSERT booking as confirmed
    end
    S->>M: booking_created action
    M-->>V: e-mail (not a confirmation if pending)
    R-->>B: 201 with reference and honest message
    Note over V,D: Staff later confirm, reject or cancel in wp-admin or via REST
```

Booking and payment status rules are in section 10.

### 2.5 Database relationships

See the ER diagram in [section 7](#7-database-documentation).

### 2.6 Docker Compose (development)

```mermaid
flowchart TB
    host["Developer machine"]
    subgraph compose["docker compose project: tourism-platform"]
        subgraph front["network: frontend"]
            wp["wordpress<br/>wordpress:7.1-php8.3-apache"]
            cli["wpcli (profile cli)<br/>wordpress:cli-2.12-php8.3"]
            pma["phpmyadmin (profile tools)"]
            mp["mailpit (profile tools)"]
        end
        subgraph back["network: backend (internal, no internet)"]
            db[("db<br/>mariadb:11.8")]
        end
    end
    host -->|"127.0.0.1:8080"| wp
    host -->|"127.0.0.1:8081"| pma
    host -->|"127.0.0.1:8025"| mp
    wp --- db
    cli --- db
    pma --- db
    wp -->|SMTP 1025| mp
    vol1[("db_data")] --- db
    vol2[("wp_data")] --- wp
    vol2 --- cli
    src["./plugins, ./themes, ./infrastructure<br/>bind mounts"] --- wp
```

### 2.7 Production deployment

```mermaid
flowchart TB
    internet(("Internet")) -->|"80, 443"| nginx["Nginx on the VPS<br/>certbot certificates"]
    subgraph vps["One VPS"]
        nginx -->|"127.0.0.1:8101"| a_wp
        nginx -->|"127.0.0.1:8102"| b_wp
        subgraph siteA["/srv/sites/client-a (own compose project, networks, volumes, .env)"]
            a_wp["wordpress"] --- a_db[("mariadb")]
        end
        subgraph siteB["/srv/sites/client-b"]
            b_wp["wordpress"] --- b_db[("mariadb")]
        end
        rel["/srv/platform/releases/vX.Y.Z<br/>read-only code shared by sites"] -.->|"mounted read-only"| a_wp
        rel -.-> b_wp
        cron["cron: backup, health check, WP-Cron"] --> siteA
        cron --> siteB
        backups[("/srv/backups<br/>mode 600")]
        cron --> backups
    end
    backups -.->|"copy off the server<br/>(your tool)"| offsite[("Off-site storage")]
    monitor["External uptime monitor"] -.-> internet
```

### 2.8 CI/CD

```mermaid
flowchart LR
    push["push or pull request"] --> q["quality<br/>PHPCS, PHPStan, ESLint, unit tests,<br/>ShellCheck, script logic"]
    push --> p["php-compatibility<br/>PHP 8.1 and 8.4"]
    push --> c["production-config<br/>generate a site, compose config, nginx -t"]
    q --> i["integration<br/>Compose stack on MariaDB:<br/>browser, integration, concurrency,<br/>backup and restore"]
    q --> pk
    p --> pk["package<br/>(not on pull requests)<br/>plugin and theme zip archives"]
    c --> pk
    i --> pk
```

There is no automatic deployment job: releasing to a client is a deliberate, manual step (section 12), because an unattended deploy to a booking site is a risk this project does not need yet.

---

## 3. Technology stack

| Technology | What and why | Role and communication | Required? |
| --- | --- | --- | --- |
| **WordPress 7.1** | The CMS clients already know; block editor, REST API, roles, media library, a large maintained ecosystem | Hosts theme and plugin; talks to MariaDB through `$wpdb`, to browsers over HTTP, to SMTP through `wp_mail` | Required |
| **PHP 8.3** (plugin requires 8.1+) | Supported by WordPress; typed, namespaced, object-oriented code | Runs inside the WordPress container under Apache | Required |
| **MariaDB 11.8** | Free, MySQL-compatible, InnoDB transactions and row locks used for seat reservation | Used by WordPress and the plugin's `tour_*` tables over the internal Docker network | Required (MySQL 8 also works in principle; not tested) |
| **Gutenberg and `theme.json`** | The built-in editor; a block theme needs no page builder and no extra plugin | Theme templates and patterns are block markup; plugin blocks render on the server | Required |
| **Vanilla JavaScript** | A few small scripts, no build step: form enhancement, lightbox, admin helpers, editor block registration | Browser to REST API (`fetch`); progressive enhancement, forms also work without JavaScript | Included (the public forms also work without JavaScript) |
| **WordPress REST API** | Standard routing, authentication and permission callbacks | `tourism/v1` routes for the browser and for staff tools | Required |
| **WP-CLI** | Scriptable installation and maintenance | Official `wordpress:cli` container sharing the site volume and network | Optional (used by setup and CI) |
| **Docker Engine and Compose v2** | Identical environments, isolated per-client stacks | Runs all services; networks keep the database private | Required for the supplied dev and production setup |
| **Apache (inside the official WordPress image)** | Keeps the container to one process, no PHP-FPM wiring to maintain | Receives proxied requests from host Nginx on a loopback port | Required (part of the image) |
| **Nginx (on the host)** | TLS, headers, rate limits, one public entry point for many sites | Proxies to each site's loopback port | Required in production only |
| **Certbot / Let's Encrypt** | Free TLS certificates | Issues certificates for Nginx via the HTTP challenge | Required in production (any certificate source works) |
| **phpMyAdmin** | Convenient database browser for developers | Connects to `db` on the backend network; bound to localhost | Optional (profile `tools`, development only) |
| **Mailpit** | Catches development e-mail so nothing real is sent | Receives SMTP from WordPress; web UI on localhost | Optional (profile `tools`) |
| **Git and GitHub Actions** | Version control and free CI for public and private repositories | Runs `.github/workflows/ci.yml` | Git required; Actions optional |
| **PHP_CodeSniffer + WPCS, PHPStan + WordPress stubs, ESLint** | Coding standard, static analysis, JavaScript lint | Installed with Composer or npm in CI; development only | Optional (recommended) |
| **Playwright (Python) + Chromium** | Real-browser tests | Drives the running site | Optional (tests only) |
| **Composer** | Installs the development tools. The plugin itself has no runtime dependencies and ships its own small PSR-4 autoloader | Development only | Optional |

Deliberately not used: Elementor or any page builder, a commercial theme, React or a separate frontend (the blocks are rendered on the server, so there is no technical reason for it yet), WordPress Multisite, Kubernetes, and paid field plugins.

---

## 4. Repository structure

```text
tourism-platform/
├── docker-compose.yml          development stack
├── .env.example                development settings (placeholders)
├── composer.json               development tools only
├── phpcs.xml.dist             coding standard
├── phpstan.neon.dist          static analysis
├── eslint.config.mjs          JavaScript lint rules
├── .github/workflows/ci.yml
├── themes/travel-starter/
├── plugins/tourism-core/
├── infrastructure/
└── tests/
```

| Path | What it is |
| --- | --- |
| `docker-compose.yml` | The development stack: `db`, `wordpress`, and the profile-gated `wpcli`, `phpmyadmin`, `mailpit`. Bind-mounts the plugin and theme so edits apply immediately |
| `.env.example` | Every development variable with a placeholder value. `init-env.sh` copies it to `.env` (ignored by Git) with random passwords |
| `composer.json` | Development-only dependencies (WPCS, PHPStan, WordPress stubs). Nothing here is needed on a server. There is no `composer.lock` yet: run `composer install` once and commit the lock file to pin versions |
| `phpcs.xml.dist`, `phpstan.neon.dist`, `eslint.config.mjs` | Configuration of the quality tools, with each exclusion explained in the file |
| `.github/workflows/ci.yml` | The CI pipeline (section 12.9) |
| `.gitignore`, `.gitattributes`, `.editorconfig` | `.env`, dumps, backups, keys and logs are ignored; line endings and indentation are fixed |
| `themes/travel-starter/` | The theme (section 8): `theme.json`, `templates/`, `parts/`, `patterns/`, `styles/`, `assets/` (CSS, JS, two self-hosted OFL fonts, one hero image), `inc/` (two small PHP files) |
| `plugins/tourism-core/` | The plugin (section 9). `tourism-core.php` bootstraps; `includes/` holds namespaced classes by concern (`Core`, `PostTypes`, `Taxonomies`, `Fields`, `Booking`, `Customers`, `Payments`, `Notifications`, `Database`, `API`, `Blocks`, `Forms`, `Inquiries`, `Tours`, `SEO`, `Support`); `admin/` the wp-admin screens and their assets; `public/assets/` the form script and styles; `uninstall.php` |
| `infrastructure/docker/` | `mu-plugins/smtp-from-env.php` (SMTP from environment variables, kept outside the plugin and theme because it is an infrastructure concern), `php/uploads.ini` (upload limits), `php/production.ini` (hides errors, secure cookies) |
| `infrastructure/compose/site.yml` | The production Compose file for **one** client site (limits, log rotation, read-only platform code) |
| `infrastructure/nginx/` | Shared Nginx files (`tourism-http.conf`, `tourism-proxy.conf`, `tourism-security-headers.conf`) and per-site templates (`site.conf.template`, `site-bootstrap.conf.template`) |
| `infrastructure/deployment/` | `new-site.sh` (creates one site's directory, secrets and Nginx config), `site.env.example`, `cron.example` |
| `infrastructure/scripts/` | `init-env.sh`, `setup-wp.sh` (install and activate), `backup.sh`, `restore.sh`, `health-check.sh`, `check.sh` (all static checks), `lib.sh` (shared helpers) |
| `infrastructure/demo/` | `seed.php` (idempotent sample content, refuses to run in production), `make-artwork.py` (regenerates the demo images), `images/` (original illustrations, no third-party photos) |
| `tests/unit/` | Pure logic tests (pricing, status rules, validation, colour contrast) with no WordPress |
| `tests/integration/` | Tests run inside WordPress with `wp eval-file` (database, REST, forms, privacy, payments with a test double, theme independence) |
| `tests/concurrency/` | Competing booking requests from separate processes (needs MariaDB) |
| `tests/e2e/browser.py` | Real-browser tests for a disposable site |
| `tests/ops/` | Backup/restore end-to-end, deployment file validation, script logic tests |
| `tests/sqlite-site/` | Builds a throwaway WordPress on SQLite for machines without Docker |
| `tests/lib/harness.php`, `tests/phpstan/constants.php` | The small test harness (no PHPUnit dependency) and constants for static analysis |

**Differences from the suggested layout.** Tests live in the top-level `tests/` rather than inside `plugins/tourism-core/tests/` because they exercise the plugin, the theme and the infrastructure together, and the plugin archive should not ship them. The development Compose file is the root `docker-compose.yml` (so `docker compose` finds it) and the production one is `infrastructure/compose/site.yml`. The custom autoloader replaces a Composer runtime dependency.

---

## 5. Installation guide

This guide sets up the **development** stack on a Linux machine. Production is section 12.

Convention used throughout: a command beginning with `sudo` needs root privileges. Every other command runs as your ordinary user, from the repository directory unless stated.

### 5.1 Prerequisites

- A 64-bit Linux machine. The commands below are for Ubuntu or Debian; on another distribution install Docker Engine and the Compose plugin with that distribution's packages, then continue at 5.3.
- About 4 GB of RAM and 5 GB of free disk space.
- Internet access for the first start (it downloads the container images).
- `git` and `curl`.

```bash
sudo apt-get update
sudo apt-get install -y git curl ca-certificates
```

### 5.2 Install Docker Engine and the Compose plugin

Skip this if `docker compose version` already works. The steps follow Docker's official instructions for Ubuntu (<https://docs.docker.com/engine/install/ubuntu/>); for Debian replace `ubuntu` with `debian` in the repository line. If they differ from the official page, the official page wins.

```bash
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo "${UBUNTU_CODENAME:-$VERSION_CODENAME}") stable" | sudo tee /etc/apt/sources.list.d/docker.list >/dev/null
sudo apt-get update
sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
```

To run Docker without `sudo`, add yourself to the `docker` group, then log out and back in:

```bash
sudo usermod -aG docker "$USER"
```

Membership of the `docker` group is equivalent to root access on that machine. On a shared computer, use `sudo docker ...` instead.

### 5.3 Verify Docker and Compose

```bash
docker --version
docker compose version        # Compose v2; 2.20 or newer is recommended
docker run --rm hello-world   # prints "Hello from Docker!"
```

If `docker run` says "permission denied", see section 14.1.

### 5.4 Clone the repository

```bash
git clone <your-repository-url> tourism-platform
cd tourism-platform
```

### 5.5 Configure the environment

```bash
./infrastructure/scripts/init-env.sh
```

This creates `.env` from `.env.example` with random database and administrator passwords and file mode 600. It never overwrites an existing `.env`. Open `.env` and review it (section 6 explains each variable). Two things to check:

- `WP_SITE_URL` must use the same port as `WP_PORT` (default `http://localhost:8080`).
- The administrator login is `WP_ADMIN_USER` / `WP_ADMIN_PASSWORD` from `.env`. Never commit `.env`; Git ignores it.

### 5.6 Start the stack and install WordPress

```bash
./infrastructure/scripts/setup-wp.sh --demo
```

What it does, in order: starts `db` and `wordpress` and waits until both are healthy; installs WordPress if it is not installed yet (the password is passed on standard input, not as an argument); activates the `tourism-core` plugin; activates the `travel-starter` theme on a fresh install only; sets pretty permalinks; with `--demo` it enables inquiry booking and adds clearly labelled sample content (5 destinations, 6 tours, testimonials marked as placeholders, FAQs, articles and pages). It is safe to run again: it does not reinstall, reset settings or overwrite content. The first run takes a few minutes because it pulls images.

Run it without `--demo` to get an empty site: the plugin and theme are active, booking is off (corporate mode), and you build your own content. Use `--activate-theme` to switch an already-installed site to `travel-starter`.

### 5.7 Open the site

| What | URL |
| --- | --- |
| Website | <http://localhost:8080> |
| WordPress admin | <http://localhost:8080/wp-admin/> (credentials in `.env`) |
| Booking list and departures | wp-admin, **Bookings** in the menu |
| Plugin settings | wp-admin, **Settings, Tourism Platform** |

### 5.8 Optional tools (development only)

```bash
docker compose --profile tools up -d phpmyadmin mailpit
```

| Tool | URL | Notes |
| --- | --- | --- |
| phpMyAdmin | <http://localhost:8081> | Log in with `DB_USER` / `DB_PASSWORD` from `.env` |
| Mailpit | <http://localhost:8025> | Shows every e-mail WordPress sends (booking confirmations, inquiries). The default `SMTP_HOST=mailpit` points WordPress at it |

Both listen on `127.0.0.1` only. The database container has no published port at all. Without Mailpit running (or another SMTP server configured), e-mail cannot be sent: the booking is still saved, and the failure is recorded in the booking's history as `email_failed`.

### 5.9 WP-CLI

WP-CLI runs in a throwaway container that shares the site's files, network and environment:

```bash
docker compose run --rm wpcli wp plugin list
docker compose run --rm wpcli wp theme list
docker compose run --rm wpcli wp option get tourism_core_schema_version   # 2
docker compose run --rm wpcli wp post list --post_type=tc_tour --fields=ID,post_title,post_status
docker compose run --rm wpcli wp user list
```

### 5.10 Stop, start, reset

```bash
docker compose stop              # stop, keep everything
docker compose up -d             # start again
docker compose down              # remove containers, KEEP data (volumes)
docker compose down --volumes    # DESTRUCTIVE: also deletes the database and uploads
```

`down --volumes` permanently deletes this development site's content and bookings. Use it only to start over.

### 5.11 Without Docker (testing only)

`tests/sqlite-site/create.sh` builds a throwaway WordPress on SQLite for machines where Docker is not available. It needs PHP 8.1+ with `pdo_sqlite`, an unpacked WordPress release and the SQLite integration plugin; the script header explains the arguments. It is for running the tests and previewing the theme, **not** a supported way to run a site (it does not use MariaDB).

---

## 6. Configuration reference

### 6.1 Development `.env`

Values in `.env.example` are placeholders. `init-env.sh` replaces the passwords and the admin user with random ones.

| Variable | Purpose | Example placeholder | Required | Safe to change? |
| --- | --- | --- | --- | --- |
| `COMPOSE_PROJECT_NAME` | Prefix for container, network and volume names | `tourism-platform` | No (has a default) | Only before the first start. Changing it later creates new, empty volumes (the old data stays in the old ones) |
| `WP_PORT` | Host port for the website, bound to `127.0.0.1` | `8080` | No | Yes. Update `WP_SITE_URL` before install, or the site URL afterwards (section 14.2) |
| `PMA_PORT` | Host port for phpMyAdmin | `8081` | No | Yes |
| `MAILPIT_PORT` | Host port for the Mailpit web UI | `8025` | No | Yes |
| `DB_NAME` | Database name | `tourism` | Yes | Only before the first start (see note) |
| `DB_USER` | Database user for WordPress | `tourism` | Yes | Only before the first start |
| `DB_PASSWORD` | That user's password | `change-me-db-password` | Yes | Only before the first start |
| `DB_ROOT_PASSWORD` | MariaDB root password, used by backups and maintenance | `change-me-root-password` | Yes | Only before the first start |
| `DB_TABLE_PREFIX` | WordPress table prefix; the platform's tables become `<prefix>tour_*` | `wp_` | No | Only before installation |
| `WP_SITE_URL` | URL used by `setup-wp.sh` at the first install | `http://localhost:8080` | Yes for `setup-wp.sh` | Before install. Afterwards use wp-admin or WP-CLI |
| `WP_SITE_TITLE` | Site title at install | `Atlas and Oar Travel` | Yes for `setup-wp.sh` | Before install; later in wp-admin |
| `WP_ADMIN_USER` | First administrator's login | `change-me-admin` | Yes for `setup-wp.sh` | Before install |
| `WP_ADMIN_PASSWORD` | Its password | `change-me-admin-password` | Yes for `setup-wp.sh` | Before install; later change it in WordPress |
| `WP_ADMIN_EMAIL` | Its e-mail address | `admin@example.test` | Yes for `setup-wp.sh` | Before install |
| `WP_DEBUG` | `1` writes PHP errors to the debug log (never to the page) | `1` | No | Yes. Keep `0` or empty outside development |
| `SMTP_HOST` | Outgoing mail server. Empty means PHP's default mailer | `mailpit` | No | Yes |
| `SMTP_PORT` | Its port | `1025` | No | Yes |
| `SMTP_SECURE` | `tls`, `ssl` or empty | *(empty)* | No | Yes |
| `SMTP_USER`, `SMTP_PASSWORD` | SMTP login; leave empty for none | *(empty)* | No | Yes |
| `SMTP_FROM`, `SMTP_FROM_NAME` | Sender address and name | `bookings@example.test` | No | Yes |

**Database variables are read only when MariaDB creates an empty data directory.** Editing `DB_PASSWORD` in `.env` afterwards does not change the password stored in the existing `db_data` volume, and WordPress will fail to connect (section 14.3). To change a password later, change it in MariaDB and in `.env` together.

Variables that Compose passes to the containers (`WORDPRESS_DB_HOST`, `WORDPRESS_DB_NAME`, `WORDPRESS_CONFIG_EXTRA`, ...) are built from the table above inside `docker-compose.yml`. Do not set them in `.env`.

Settings the development stack adds to `wp-config.php` through `WORDPRESS_CONFIG_EXTRA`: `WP_ENVIRONMENT_TYPE=local` (the demo seeder and the destructive tests refuse to run on anything else), `WP_DEBUG_LOG`, `WP_DEBUG_DISPLAY=false`, `DISALLOW_FILE_EDIT=true`.

### 6.2 Production per-site `.env`

Created by `infrastructure/deployment/new-site.sh` from `site.env.example` (mode 600, random passwords). One file per site, never committed.

| Variable | Purpose | Example placeholder | Required | Safe to change? |
| --- | --- | --- | --- | --- |
| `SITE_SLUG` | Compose project name; prefixes containers, networks, volumes | `example-tours` | Yes | No, after the first start (it names the volumes) |
| `SITE_DOMAIN` | Public host name; sets `WP_HOME`, `WP_SITEURL` and the Nginx server name | `www.example.com` | Yes | Only together with Nginx, DNS and the WordPress URLs |
| `SITE_PORT` | Loopback port Nginx forwards to (`127.0.0.1:<port>`); unique per site | `8101` | Yes | Yes, with the matching Nginx file |
| `PLATFORM_RELEASE` | Directory with the platform code mounted read-only. Changing it deploys or rolls back this one site | `/srv/platform/releases/v1.0.0` | Yes | Yes, that is the deployment mechanism |
| `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `DB_TABLE_PREFIX` | As in development, with generated passwords | `wordpress` / `change-me-...` | Yes | As in development |
| `WP_CPUS`, `WP_MEMORY`, `DB_CPUS`, `DB_MEMORY` | Resource limits for the two containers | `1.0`, `768M`, `1.0`, `512M` | No | Yes. Raise them for busy sites |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_SECURE`, `SMTP_USER`, `SMTP_PASSWORD`, `SMTP_FROM`, `SMTP_FROM_NAME` | The client's mail provider | `smtp.example.com`, `587`, `tls` | Required for booking e-mails to leave the server | Yes |

The production Compose file also sets `WP_ENVIRONMENT_TYPE=production`, `FORCE_SSL_ADMIN`, `DISALLOW_FILE_EDIT`, `DISABLE_WP_CRON` (host cron runs WordPress tasks), `WP_DEBUG_DISPLAY=false` and `WP_AUTO_UPDATE_CORE=minor`.

### 6.3 Plugin settings (not environment variables)

Stored in one option, `tourism_core_settings`, edited at **Settings, Tourism Platform** and filterable with `tourism_core_settings`.

| Setting | Default | Meaning |
| --- | --- | --- |
| Booking enabled | off | Off = corporate site: tour pages show the contact form, and the booking REST routes do not exist |
| Instant booking enabled | off | Allows tours set to *instant* to confirm automatically when seats can be reserved |
| Hotels enabled | off | Registers the Hotels post type |
| Structured data | on | JSON-LD for tours and breadcrumbs |
| Currency | `USD` | ISO 4217 code used for all prices of this site |
| Reference prefix | `TRV` | Start of booking references, for example `TRV-261201-5KKAW6` |
| Notification e-mail | site admin e-mail | Receives new booking and inquiry notices |
| Company e-mail, phone, address, WhatsApp number, social links | empty | Shown by the contact-details and WhatsApp blocks |

### 6.4 Other switches

| Name | Where | Purpose |
| --- | --- | --- |
| `TOURISM_CORE_REMOVE_DATA` | `wp-config.php` constant | Set to `true` **before deleting the plugin** to drop the booking tables, inquiries, settings and capabilities. Without it, deleting the plugin keeps all data. Irreversible: back up first |
| `PHPCS`, `PHPSTAN`, `ESLINT` | environment for `check.sh` | Override the command used for that tool |
| `TC_ALLOW_DESTRUCTIVE_TESTS=1` | environment for integration, browser and concurrency tests | Required: those tests delete bookings. The integration and concurrency tests also refuse to run unless WordPress reports a `local` or `development` environment; the browser tests refuse any host other than localhost |
| `TC_BASE_URL`, `TC_ADMIN_USER`, `TC_ADMIN_PASSWORD`, `TC_E2E_ARTIFACTS` | browser tests | Target site (must be localhost), administrator login, screenshot folder |
| `TC_PORT`, `TC_ADMIN_PASSWORD` | `tests/sqlite-site/` scripts | Port and administrator password of the throwaway SQLite site |
| `TC_START_DELAY` | concurrency test | Seconds to let worker processes boot before they fire together (default 25) |
| `MAX_BACKUP_AGE_HOURS`, `MAX_DISK_PERCENT`, `MIN_CERT_DAYS` | `health-check.sh` | Alert thresholds (26 hours, 85 percent, 14 days) |
| `SITES_ROOT` | `new-site.sh` | Base directory for client sites (default `/srv/sites`) |

---

## 7. Database documentation

### 7.1 Engine and ownership

MariaDB 11.8 with InnoDB and `utf8mb4`. WordPress keeps content (tours, destinations, testimonials, FAQs, articles, inquiries) in its own tables (`wp_posts`, `wp_postmeta`, `wp_terms`, ...). The plugin keeps **transactional booking data in six dedicated tables**, because bookings need constraints, transactions, row locks and cheap indexed queries that `wp_postmeta` cannot give. All plugin tables are named `<prefix>tour_<name>` (with the default prefix, `wp_tour_bookings`). The platform adds no foreign keys to WordPress core tables, so a tour can be trashed or deleted without touching booking history; bookings store the tour id plus a snapshot of the title.

**Customers are a dedicated table, not WordPress users.** A traveller who sends a request does not need a login, and creating accounts would widen the attack surface. A customer row holds only e-mail, name and phone. It is keyed by e-mail and is never overwritten by a later public form (so a stranger cannot change someone else's record by typing their e-mail).

### 7.2 Tables

| Table | Purpose | Important columns |
| --- | --- | --- |
| `tour_customers` | One row per e-mail address | `email` (unique), `full_name`, `phone`, `created_at`, `updated_at` |
| `tour_departures` | Scheduled departure of a tour on a date, with capacity (used by instant booking) | `tour_id`, `departure_date`, `capacity`, `seats_reserved`, `price_adult` (optional override), `status` (`open` or `closed`) |
| `tour_bookings` | Every booking request or confirmed booking | `booking_reference` (unique), `idempotency_key` (unique), `fingerprint`, `customer_id`, `tour_id`, `tour_title`, `departure_id`, `travel_date`, `adults`, `children`, `travelers_count`, `seats_held`, `booking_type` (`inquiry` or `instant`), `total_price`, `currency`, `price_is_final`, `price_breakdown` (JSON of the server quote), `booking_status`, `contact_name`, `contact_phone`, `customer_notes`, `created_at`, `updated_at` |
| `tour_booking_events` | Append-only audit history | `booking_id`, `event_type` (`created`, `status_changed`, `price_set`, `email_failed`), `from_status`, `to_status`, `actor_id` (0 = visitor or system), `note`, `created_at` |
| `tour_payments` | One row per payment attempt (written only by a payment provider module) | `booking_id`, `payment_provider`, `transaction_reference`, `amount`, `currency`, `payment_status`, `created_at`, `updated_at` |
| `tour_webhook_events` | Provider event ids already processed (idempotency) | `provider`, `event_id`, `created_at` |

Money columns are `DECIMAL(12,3)` so currencies with three decimals fit; the code does all arithmetic in integer minor units (`Support\Money`) and converts with the currency's real number of decimals. All timestamps are UTC. Inquiries from the contact form are not in these tables: they are private `tc_inquiry` posts.

### 7.3 Relationships

```mermaid
erDiagram
    TOUR_CUSTOMERS ||--o{ TOUR_BOOKINGS : "makes"
    TOUR_DEPARTURES |o--o{ TOUR_BOOKINGS : "seats held on"
    TOUR_BOOKINGS ||--o{ TOUR_BOOKING_EVENTS : "history"
    TOUR_BOOKINGS ||--o{ TOUR_PAYMENTS : "paid by"
    WP_POSTS ||..o{ TOUR_DEPARTURES : "tour_id, no foreign key"
    WP_POSTS ||..o{ TOUR_BOOKINGS : "tour_id, no foreign key"

    TOUR_CUSTOMERS {
        bigint id PK
        varchar email UK
        varchar full_name
        varchar phone
        datetime created_at
        datetime updated_at
    }
    TOUR_DEPARTURES {
        bigint id PK
        bigint tour_id
        date departure_date
        int capacity
        int seats_reserved
        decimal price_adult
        varchar status
    }
    TOUR_BOOKINGS {
        bigint id PK
        varchar booking_reference UK
        char idempotency_key UK
        char fingerprint
        bigint customer_id FK
        bigint tour_id
        bigint departure_id FK
        date travel_date
        smallint adults
        smallint children
        smallint seats_held
        varchar booking_type
        decimal total_price
        char currency
        tinyint price_is_final
        varchar booking_status
    }
    TOUR_BOOKING_EVENTS {
        bigint id PK
        bigint booking_id FK
        varchar event_type
        varchar from_status
        varchar to_status
        bigint actor_id
    }
    TOUR_PAYMENTS {
        bigint id PK
        bigint booking_id FK
        varchar payment_provider
        varchar transaction_reference
        decimal amount
        char currency
        varchar payment_status
    }
    TOUR_WEBHOOK_EVENTS {
        bigint id PK
        varchar provider
        varchar event_id
    }
```

`tour_webhook_events` stands alone on purpose: it only records which provider events were already handled.

### 7.4 Indexes and constraints

| Table | Indexes and constraints | Reason |
| --- | --- | --- |
| `tour_customers` | `UNIQUE (email)` | One customer per address; lookup on booking |
| `tour_departures` | `UNIQUE (tour_id, departure_date)`; `KEY (departure_date, status)`; `CHECK (seats_reserved <= capacity)` | One departure per tour and day; availability searches; the database itself refuses overbooking |
| `tour_bookings` | `UNIQUE (booking_reference)`; `UNIQUE (idempotency_key)`; `KEY (booking_status, created_at)`; `KEY (tour_id, travel_date)`; `KEY (fingerprint, created_at)`; `KEY (customer_id)`; `KEY (departure_id)`; foreign keys to customers and departures | Reference lookup; replay protection; admin list by status; per-tour views; duplicate-window query; joins |
| `tour_booking_events` | `KEY (booking_id, created_at)`; foreign key to bookings, `ON DELETE CASCADE` | History view |
| `tour_payments` | `UNIQUE (payment_provider, transaction_reference)`; `KEY (booking_id)`; foreign key to bookings | One row per provider transaction |
| `tour_webhook_events` | `UNIQUE (provider, event_id)` | Duplicate delivery is detected by a failed insert |

### 7.5 Installation and upgrades

The schema is created by `Database\Migrator`:

- It runs on plugin activation and again on `init` if the stored schema version is behind the code, so deploying a new release upgrades the database without a manual step.
- The installed version is the option `tourism_core_schema_version` (currently **2**: migration 1 creates customers, departures, bookings and booking events; migration 2 adds payments and webhook events). Check it with `wp option get tourism_core_schema_version`.
- Migrations are numbered and run in order, each followed by a check that the expected tables exist. A lock option (`tourism_core_migration_lock`, stale after five minutes) stops two requests migrating at once.
- If a migration fails, the version is **not** advanced, the error is stored in `tourism_core_schema_error`, the message is logged, and an admin notice and the settings page show it. Until it is fixed, booking requests are refused with a 503 message asking visitors to contact the company, and the booking form is replaced by the contact form.
- All migration SQL is static DDL with `CREATE TABLE IF NOT EXISTS`, so re-running a failed migration after fixing the cause is safe.

To add a migration: add a `migration_3_...()` method returning the statements and the tables it creates, register it in `migrations()`, and add a test. Never edit an old migration.

All runtime queries use `$wpdb->prepare()`; table names go in through the `%i` identifier placeholder.

### 7.6 Backup and restore

Use `infrastructure/scripts/backup.sh` and `restore.sh` (section 12.7): they dump the database consistently with `--single-transaction`, verify the dump is complete, record SHA-256 checksums and refuse to restore a damaged or modified backup. For a manual dump of the development database:

```bash
docker compose exec -T db sh -c 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb-dump -uroot --single-transaction "$MARIADB_DATABASE"' | gzip -9 > dump.sql.gz
```

Dumps contain customer data. They are ignored by Git (`*.sql`, `*.sql.gz`), must be stored with restricted permissions and encrypted when moved off the server.

### 7.7 Personal data

The plugin registers with WordPress's **Export Personal Data** and **Erase Personal Data** tools. Export lists a customer's bookings. Erase anonymizes the customer and the contact fields of their bookings once those bookings are no longer active (confirmed and pending bookings are retained and reported as retained, because the business still needs them). The booking history rows are kept for audit.

---

## 8. Theme documentation

### 8.1 Architecture

`travel-starter` is a **block theme**: layout lives in HTML templates made of block markup, design tokens live in `theme.json`, and there is no page builder. The theme is presentation only. Its PHP is three small files:

| File | What it does |
| --- | --- |
| `functions.php` | Only loads the two files below. No logic |
| `inc/setup.php` | Registers the editor stylesheet, enqueues `assets/css/theme.css` (versioned by file time), registers the lightbox script, registers a pattern category and one group style, and declares `add_theme_support( 'tourism-core-templates' )` |
| `inc/presentation.php` | Hides pattern groups marked `travelStarterRequires` when the plugin's post type is not active; loads the lightbox script only on pages that render a gallery; removes the "Category:" prefix from archive titles; sets the excerpt length |

Everything that changes data, prices or bookings is in the plugin. Deactivating the plugin leaves a working site: the tourism sections of the homepage disappear instead of breaking (checked by hand during development; there is no automated test for it).

### 8.2 Template hierarchy

WordPress picks the most specific template that exists. The theme provides:

| Request | Template |
| --- | --- |
| Front page | `front-page.html` (hero, search strip, destinations, featured tours, how it works, testimonials, FAQs, journal, call to action) |
| Posts page, archives, search | `home.html`, `archive.html`, `search.html` |
| Single article | `single.html` |
| Page | `page.html`; optional `page-wide.html` and `page-contact.html` (choose in the page's **Template** setting) |
| Tours | `archive-tc_tour.html` (search and results), `single-tc_tour.html` |
| Destinations | `archive-tc_destination.html`, `single-tc_destination.html` (lists the destination's tours) |
| Hotels (when enabled) | `archive-tc_hotel.html`, `single-tc_hotel.html` |
| Taxonomy pages | `taxonomy-tc_tour_category.html`, `taxonomy-tc_tour_tag.html`, `taxonomy-tc_destination_type.html` |
| Anything else | `index.html`; 404s use `404.html` |
| Header and footer | `parts/header.html`, `parts/footer.html` (thin wrappers around the `travel-starter/header` and `travel-starter/footer` patterns, so the markup lives in one place) |

### 8.3 Components

The 19 patterns in `patterns/` are the reusable building blocks, and editors can insert them from the pattern library (category *Travel Starter*): `hero`, `home-destinations`, `home-featured-tours`, `how-it-works`, `home-testimonials`, `home-faqs`, `home-journal`, `cta-band`, `about-story`, `booking-jump` (a mobile shortcut to the booking form), `destination-tours`, `not-found`, `journal-title`, the query-loop patterns `loop-tours`, `loop-destinations`, `loop-posts`, `loop-search`, plus `header` and `footer`.

Tours, forms, galleries, FAQs, testimonials and contact details come from the plugin's blocks (`tourism-core/*`, section 9.6), styled by the theme through `tc-` classes in `assets/css/theme.css`. The gallery lightbox (`assets/js/gallery.js`) is a native `<dialog>` with keyboard support; it is enqueued only when a gallery is on the page.

### 8.4 Design system

All tokens are in `theme.json`; change them there, not in CSS.

| Token | Values |
| --- | --- |
| Colour | `base #FAFAF7`, `surface #FFFFFF`, `mist #E8EFED`, `contrast #132A2F` (text), `muted #4C6368`, `primary #0F5E6B`, `primary-dark #0A434D`, `accent #EDAA3A`, `line #CBD8D5`. The unit test `ContrastTest` checks the text-on-background pairs against WCAG AA for the default palette and both variations |
| Typography | Headings: **Bitter** (serif). Body: **DM Sans**. Both are SIL OFL fonts, self-hosted as Latin-subset WOFF files in `assets/fonts/` with their licences, so there are no third-party requests. Sizes: small 0.9rem, medium 1.0625rem, large 1.3rem, x-large 2rem, xx-large 2.6rem, display 4.25rem |
| Spacing | Six steps (`10` 0.5rem to `60` fluid 3.5-6.5rem), used by templates and patterns |
| Layout | Content width 720px, wide width 1200px; header switches to a hamburger menu below 1000px |
| Radius and shadow | 4, 8 and 16 px radii; one floating shadow |
| Components | Buttons, tour and destination cards, search strip, numbered steps, itinerary with route line, forms, FAQ accordions, testimonials, WhatsApp floating button |
| Accessibility | Skip link, landmarks, one `h1` per page, visible focus, buttons and menu controls at least 44px tall, form labels, errors announced through a live region, `prefers-reduced-motion` and print styles. Checked by the browser tests (status, landmarks, one `h1`, alt text, labels, no horizontal scroll at 1366px and 375px) |

### 8.5 Gutenberg support

Block templates, template parts and patterns are edited in **Appearance, Editor**. The editor loads the same stylesheet (`add_editor_style`), so content looks the same while editing. The browser test loads all 40 templates, parts and patterns in the real block editor and fails if any block markup is invalid.

### 8.6 Customising branding for a client

1. **Quick rebrand: style variations.** Two ship with the theme in `styles/`: *Desert* (plum and sand) and *Forest* (green). Pick one under **Appearance, Editor, Styles**. To add another, copy one of the files, rename it, change the palette (and fonts if wanted); it appears in the Styles panel.
2. **Site Editor.** Colours, typography and spacing can be changed by the client's designer without code; changes are stored in the database for that site only.
3. **Child theme, for deeper change.** Create `travel-starter-<client>` with `Template: travel-starter` in its `style.css`; override templates, patterns or `theme.json` there. Do not fork the parent for a single client: you would lose upgrades.
4. **Images.** Replace `assets/images/hero.jpg` and the demo content. The sample images are original illustrations; do not ship client sites with them.

### 8.7 Adding a template

- **A new page layout:** add `templates/page-<name>.html` and register it in `theme.json` under `customTemplates` (`name`, `title`, `postTypes`). It then appears in the page editor.
- **A template for a post type or taxonomy:** use the WordPress template names, for example `templates/archive-tc_tour.html` or `templates/taxonomy-tc_tour_tag.html`.
- Compose the page from `<!-- wp:template-part -->`, core blocks and `tourism-core/*` blocks. Copy `single-tc_tour.html` as a reference.
- **Keep the plugin contract:** place `tourism-core/booking-form` (tours) or `tourism-core/contact-form` on tour pages. Keep `add_theme_support( 'tourism-core-templates' )` only if your templates place the essential blocks; otherwise remove it and the plugin appends them automatically.
- Run the browser tests: they report invalid block markup.

### 8.8 Adding CSS and JavaScript

- **CSS:** tokens first (`theme.json`). Component rules go in `assets/css/theme.css` (one file, loaded on the front end and in the editor). For a separate file, enqueue it in `inc/setup.php` inside the existing `wp_enqueue_scripts` callback with `get_theme_file_uri()` and `travel_starter_asset_version()`, which busts caches when the file changes.
- **JavaScript:** no build step. Add the file under `assets/js/`, register it in `inc/setup.php` with `wp_register_script( ..., array(), $version, array( 'strategy' => 'defer', 'in_footer' => true ) )`, and enqueue it only where needed (see how `presentation.php` loads the gallery script only when a gallery renders). Write progressive enhancement: pages must work without it. ESLint (`eslint.config.mjs`) checks it.
- Do not add business logic or database access to the theme; put it in the plugin.

---

## 9. Plugin documentation

### 9.1 Architecture

`tourism-core.php` defines constants, registers the PSR-4 autoloader (`includes/Autoloader.php`; `TourismCore\` maps to `includes/`, `TourismCore\Admin\` to `admin/`), and starts `Core\Plugin`. `Plugin` builds the module list and calls `register()` on each. A module is any class implementing `Core\Module`. No class touches the theme, and no file has side effects when loaded.

Rules the code follows: one responsibility per class; services (`BookingService`, `PaymentService`) hold business rules and know nothing about HTTP; controllers (`RestController`, `FormHandler`, admin pages) translate requests into service calls; repositories are the only classes that write SQL; pure logic (`PriceCalculator`, `BookingStatus`, `BookingValidator`, `Money`) has no WordPress dependency and is unit-tested directly.

### 9.2 Modules

| Module | Responsibility |
| --- | --- |
| `Taxonomies`, `PostTypes` | Content model (9.3, 9.4) |
| `Inquiries\InquiryPostType` | Private `tc_inquiry` post type that stores contact-form messages; visible in wp-admin only to users with the booking capability |
| `Tours\TourQuery` | Reads search parameters from the URL (`tc_q`, `tc_destination`, `tc_category`, `tc_duration`, `tc_min_price`, `tc_max_price`, `tc_date`, `tc_travelers`, `tc_sort`) and applies them to tour queries through `pre_get_posts`; 9 tours per page |
| `Blocks\Blocks` | Registers the dynamic blocks (9.6); `Blocks\ContentFallback` keeps tour pages usable under any theme |
| `Forms\FormHandler` | No-JavaScript form posts through `admin-post.php`; flash messages in short-lived transients |
| `API\RestController` | REST routes (section 11) |
| `Notifications\Notifier` | E-mail to staff and customers (9.8) |
| `Customers\Privacy` | WordPress personal data export and erase |
| `SEO\StructuredData` | JSON-LD for tours and breadcrumbs (`SEO\Breadcrumbs` builds the trail used by the breadcrumbs block) |
| `Admin\MetaBoxes`, `BookingsPage`, `DeparturesPage`, `SettingsPage` | wp-admin screens; loaded only in the admin |

There is no separate booking module class: the booking engine (`Booking\*`) is used by the forms, REST and admin modules, and `Database\Migrator` runs at activation and on `init` when the schema is behind.

### 9.3 Post types

| Type | Key | Public pages | Notes |
| --- | --- | --- | --- |
| Tours | `tc_tour` | `/tours/` archive and `/tours/<slug>/` | Also exposed to the WordPress REST API; main content type |
| Destinations | `tc_destination` | `/destinations/` | Tours link to destinations |
| Hotels | `tc_hotel` | `/hotels/` | Optional: only when enabled in settings |
| Testimonials | `tc_testimonial` | none (shown by block) | Non-public |
| FAQs | `tc_faq` | none (shown by block) | Non-public |
| Inquiries | `tc_inquiry` | none | Private; stores contact-form messages |

### 9.4 Taxonomies

| Taxonomy | Key | Attached to | Hierarchical | URL |
| --- | --- | --- | --- | --- |
| Tour Categories | `tc_tour_category` | tours | yes | `/tour-category/` |
| Tour Tags | `tc_tour_tag` | tours | no | `/tour-tag/` |
| Destination Types | `tc_destination_type` | destinations | yes | `/destination-type/` |
| FAQ Topics | `tc_faq_topic` | FAQs | yes | none |

### 9.5 Custom fields

Native WordPress post meta, edited in meta boxes (`Admin\MetaBoxes`), sanitized by type in `Fields\FieldSanitizer` (a save never trusts the submitted value), and escaped at output. Definitions are in `Fields\FieldDefinitions` and extensible with the `tourism_core_fields` filter.

| Post type | Fields |
| --- | --- |
| Tour | `_tc_booking_mode` (`inquiry`, `instant` or `disabled`; the mode that applies also depends on the site settings, see 10.1), `_tc_duration_days`, `_tc_price_adult`, `_tc_price_child`, `_tc_group_discounts` (list of minimum travellers and percent), `_tc_min_travelers`, `_tc_max_travelers`, `_tc_destination_id` (one or more destinations), `_tc_featured`, `_tc_highlights`, `_tc_itinerary` (days with title and text), `_tc_included`, `_tc_excluded`, `_tc_meeting_point`, `_tc_gallery` |
| Destination | `_tc_country`, `_tc_best_time`, `_tc_gallery` |
| Hotel | `_tc_hotel_destination`, `_tc_star_rating`, `_tc_address`, `_tc_website`, `_tc_gallery` |
| Testimonial | `_tc_author_location`, `_tc_rating`, `_tc_tour_id` |

Field types: `int`, `money`, `checkbox`, `select`, `url`, `text`, `textarea`, `gallery`, `post`, `posts`, `itinerary`, `discounts`.

### 9.6 Blocks

All are server-rendered, so there is no build step and no React. Pages and the theme place them; editors can insert them from the inserter (category *Tourism*).

| Block | Shows |
| --- | --- |
| `tourism-core/tour-meta`, `tour-facts`, `tour-highlights`, `tour-itinerary`, `tour-inclusions` | Parts of the current tour |
| `tourism-core/gallery` | Photo gallery of the current tour, destination or hotel |
| `tourism-core/destination-facts`, `hotel-facts` | Facts of the current destination or hotel |
| `tourism-core/tour-search` (`variant`) | The search form |
| `tourism-core/booking-form` | Booking or inquiry form for the current tour; becomes the contact form when booking is off |
| `tourism-core/contact-form` | General contact form |
| `tourism-core/testimonials` (`count`), `faqs` (`count`, `topic`) | Lists |
| `tourism-core/breadcrumbs`, `contact-details` (`variant` `full` or `social`), `whatsapp-button` | Navigation and contact |

The core Query Loop block accepts the attribute `tcFilter` with the value `featured` or `current-destination` to list featured tours or the tours of the destination being viewed.

### 9.7 Hooks

Filters:

| Hook | Arguments | Use |
| --- | --- | --- |
| `tourism_core_modules` | `array $modules` | Add, replace or remove modules |
| `tourism_core_settings` | `array $values` | Override stored settings, for example from `wp-config.php` or code |
| `tourism_core_fields` | `array $fields, string $post_type` | Add or change custom fields |
| `tourism_core_quote` | `array $quote, int $tour_id, ?array $departure` | Client-specific pricing. Amounts are integer minor units. The result is stored, so keep `subtotal`, `discount` and `total` consistent |
| `tourism_core_email` | `array $email, string $type, int $booking_id` | Change recipient, subject, body or headers of any e-mail (`to`, `subject`, `message`, `headers`) |
| `tourism_core_rate_limit` | `int $max` (default 10 per 10 minutes per address) | Tune form submission limits |
| `tourism_core_structured_data` | `array $graphs` | Adjust JSON-LD |
| `tourism_core_payment_providers` | `array` | Register payment providers |
| `tourism_core_fallback_blocks` | `array $blocks, string $post_type` | Change or disable (return an empty array) the blocks appended under themes without tourism templates |

Actions:

| Hook | Arguments | When |
| --- | --- | --- |
| `tourism_core_booking_created` | `array $booking` | After a booking is stored |
| `tourism_core_booking_status_changed` | `array $booking, string $from, string $to` | After a status change is stored |
| `tourism_core_inquiry_created` | `array $inquiry, int $post_id` | After a contact message is stored |
| `tourism_core_payment_status_changed` | `int $booking_id, string $from, string $to` | After a verified payment status change |

### 9.8 Notifications

Plain-text e-mail through `wp_mail`, sent by `Notifier` on the actions above. Staff receive "New booking" and "Website inquiry" messages (to the *Notification e-mail* setting). Customers receive a receipt on creation, worded as **a request received** for inquiries and as **confirmed** only for instant bookings that actually reserved seats, and a message when staff confirm, reject, cancel or record a cancellation request. Failure to send never loses a booking: it is recorded as an `email_failed` event in the booking history. In production, mail needs a real SMTP provider (section 15).

### 9.9 Payment interfaces

Implemented as infrastructure only. The platform ships **no provider** and card data never touches this code.

- `Payments\PaymentProvider` is the contract: `id()`, `is_configured()`, `create_checkout()`, `verify_webhook()`, `fetch_transaction()`.
- Providers register through `tourism_core_payment_providers`; `PaymentRegistry` ignores any that report `is_configured() === false`.
- `PaymentService::start_checkout()` creates a payment row and a hosted-checkout session for the amount stored on the **booking** (never a value from the browser). No public route calls it yet: an add-on decides where a "pay" action appears.
- `PaymentService::handle_webhook()`: verify the provider signature; claim the event id (`tour_webhook_events`, unique) so duplicate deliveries are ignored; ask the provider's API for the authoritative transaction state; compare amount and currency with the stored payment; only then update the payment status in a transaction. A booking is never confirmed because a payment succeeded: staff confirm it.
- The webhook route `POST /wp-json/tourism/v1/payments/webhook/<provider>` exists only while a provider is configured.
- Payment statuses: `pending`, `paid`, `failed`, `expired`, `refunded` (section 10.5).

### 9.10 Extension examples

Add a field to tours:

```php
add_filter( 'tourism_core_fields', function ( array $fields, string $post_type ): array {
	if ( 'tc_tour' === $post_type ) {
		$fields['_acme_difficulty'] = array(
			'label'   => __( 'Difficulty', 'acme' ),
			'type'    => 'select',
			'options' => array( 'easy' => 'Easy', 'hard' => 'Hard' ),
		);
	}
	return $fields;
}, 10, 2 );
```

Add a fixed booking fee to every quote (amounts are minor units, so 500 = 5.00 in a two-decimal currency):

```php
add_filter( 'tourism_core_quote', function ( array $quote ): array {
	$quote['fee']    = 500;
	$quote['total'] += 500;
	return $quote;
} );
```

Notify a CRM when a booking is created:

```php
add_action( 'tourism_core_booking_created', function ( array $booking ): void {
	wp_remote_post( 'https://crm.example.com/hook', array(
		'body'    => wp_json_encode( array( 'reference' => $booking['booking_reference'] ) ),
		'headers' => array( 'Content-Type' => 'application/json' ),
		'timeout' => 5,
	) );
} );
```

Put such code in a small client-specific plugin, never in the theme's `functions.php` and never in `tourism-core`. Add a payment provider as a separate add-on plugin:

```php
add_filter( 'tourism_core_payment_providers', function ( array $providers ): array {
	$providers[] = new Acme\Pay\Provider(); // implements TourismCore\Payments\PaymentProvider
	return $providers;
} );
```

Sensible provider implementations use the provider's official SDK or HTTP API, read secrets from environment variables or `wp-config.php` constants, verify signatures with `Payments\WebhookSignature::verify()` (a constant-time HMAC comparison), and implement `fetch_transaction()` against the provider's API.

---

## 10. Booking workflow

### 10.1 Which mode applies

| Site setting *Booking enabled* | Tour's *Booking mode* | Site setting *Instant booking* | Result on the tour page |
| --- | --- | --- | --- |
| off | any | any | Contact form only (corporate site) |
| on | `disabled` | any | Contact form only |
| on | `inquiry` | any | **Inquiry**: booking request form |
| on | `instant` | off | **Inquiry** (an instant tour falls back to inquiry) |
| on | `instant` | on | **Instant**, if the tour has an adult price and the chosen date has a departure with free seats |

Inquiry is the default and the MVP. Instant booking is implemented but must be switched on deliberately and, until the concurrency tests have passed on MariaDB (CI), should not be used for real customers.

### 10.2 Inquiry booking

1. The visitor chooses date and party size. The page asks the server for an **estimate** (`POST /quote`); it is labelled an estimate and no availability is claimed.
2. The visitor sends name, e-mail, optional phone and notes, and agrees to the use of their details.
3. The server validates everything again, recomputes the price, and stores the booking as **pending** with `price_is_final = 0`. No seats are held.
4. The visitor sees a reference such as `TRV-261201-5KKAW6` and the text "It is not confirmed yet: our team will check availability and contact you". The e-mail says the same. Staff get a notification.
5. Staff review the request in **Bookings**, agree availability and price with the customer, record the agreed price (**once**; it is then locked), and move the booking to **confirmed** (or **rejected** or **cancelled**). Every change is written to the audit history with the staff user and an optional note. The customer is e-mailed.
6. If a departure exists for that tour and date, confirming reserves the seats (and refuses with "not enough free seats" if there are none). If no departure exists, confirmation reserves nothing: capacity is then managed by staff outside the system.

### 10.3 Instant booking

Requirements: *Instant booking* enabled in settings; the tour's mode set to `instant`; an adult price; a departure on the chosen date (**Bookings, Departures**) that is open with enough free seats.

1. As above, but the quote also says whether the date is available (`available` is true or false from the real departure).
2. On submit, the server validates, finds the departure and computes the price. Then, inside one database transaction, it reserves the seats with **one conditional update**: `UPDATE departures SET seats_reserved = seats_reserved + n WHERE id = ? AND status = 'open' AND seats_reserved + n <= capacity`. If no row changes, nobody gets the seats and the request fails with `409 not_available`. The database `CHECK (seats_reserved <= capacity)` is a second guard. Two visitors racing for the last seats cannot both win; the loser gets the 409.
3. Still in the transaction, it creates or finds the customer, inserts the booking as **confirmed** with a final price, and writes the `created` event. If any step fails, the transaction rolls back, **including the seat reservation**.
4. The confirmation and the e-mail say "No payment has been taken; we will contact you about payment". **Instant booking does not collect payment.** Payment collection needs a provider add-on (section 9.9).

### 10.4 Availability validation

| Question | Answer |
| --- | --- |
| Is a date offered in the form? | Inquiry: any future date up to 730 days ahead. Instant: dates with an open departure, from `GET /tours/{id}/departures` |
| Is availability ever asserted for an inquiry? | No. `available` is `null` in the quote |
| Who decides capacity for an instant booking? | Only the database, in the conditional update above, at submit time. The quote and the departure list are advice |
| Can the browser send seats or availability? | It can send numbers, but they are only inputs: party size is validated against the tour's limits (min and max travellers) and the departure's remaining seats on the server |

### 10.5 Price calculation

Everything is computed on the server from stored data; **the request has no price field and any price sent by a browser is ignored.**

1. Adult unit price: the departure's override if set, otherwise the tour's adult price. If neither exists the booking has no price (`priced: false`) and staff quote manually.
2. Child unit price: the tour's child price, or the adult price if none; with a departure override a child never costs more than an adult.
3. `subtotal = adults x adult + children x child`, in integer minor units of the site currency (so there is no floating-point error and currencies with 0 or 3 decimals work).
4. The single best group discount whose minimum number of travellers is reached applies as a percentage, rounded half up to the minor unit.
5. The `tourism_core_quote` filter can adjust the result for a client's own rules.
6. The quote is stored on the booking (`price_breakdown`). For inquiries it is an estimate; staff record the agreed price, which sets `price_is_final`. The price can be set while the booking is pending, or confirmed without a final price, and never again afterwards.

### 10.6 Booking status transitions

```mermaid
stateDiagram-v2
    [*] --> pending: inquiry submitted
    [*] --> confirmed: instant booking, seats reserved
    pending --> confirmed: staff confirm
    pending --> rejected: staff decline
    pending --> cancelled: staff cancel
    confirmed --> completed: on or after the travel date
    confirmed --> cancel_requested: customer asks to cancel
    confirmed --> cancelled: staff cancel
    cancel_requested --> cancelled: staff cancel
    cancel_requested --> confirmed: request withdrawn
    completed --> [*]
    cancelled --> [*]
    rejected --> [*]
```

- `confirmed`, `cancel_requested` and `completed` hold seats; the others release them. Leaving a seat-holding status releases the seats in the same transaction as the status change.
- A status change is applied only if the booking is still in the status the staff member saw (`UPDATE ... WHERE booking_status = <from>`); otherwise the second person gets `409 conflict`.
- `completed` is refused before the travel date.
- Only staff change status (admin screen or REST). **There is no customer self-service cancellation page**: customers ask by e-mail or phone, and staff record the request as `cancel_requested`.

### 10.7 Payment status transitions

Implemented for the future provider add-ons (section 9.9); nothing in the shipped site creates payments.

```mermaid
stateDiagram-v2
    [*] --> pending: checkout created
    pending --> paid: verified webhook, amount and currency match
    pending --> failed
    pending --> expired
    paid --> refunded
    failed --> [*]
    expired --> [*]
    refunded --> [*]
```

A redirect back from the provider's page changes nothing. Only a webhook that passes signature verification **and** whose transaction is confirmed by the provider's API with the same amount and currency moves a payment to `paid`. Even then the booking status is not changed automatically: staff confirm bookings.

### 10.8 Notifications

| Event | To | Content |
| --- | --- | --- |
| Booking created | Staff (notification e-mail) | Reference, tour, date, party, customer contact, notes |
| Booking created | Customer | Receipt. Pending: "not yet a confirmation". Instant: "confirmed", with "no payment has been collected online" |
| Status changed to confirmed, rejected, cancel requested or cancelled | Customer | One plain sentence and the booking summary |
| Contact form submitted | Staff | Sender, subject, message |

If `wp_mail` fails, the booking is kept and an `email_failed` event is added to its history. Messages are plain text; names are checked for links so the form cannot be used to relay spam.

### 10.9 Error handling

Errors are never swallowed: services throw `BookingException` with a machine-readable code, an HTTP status and per-field messages; the REST layer returns them as `WP_Error` (`tourism_<code>`), the no-JavaScript path redirects back with the message and the typed values; unexpected database failures are logged with `error_log`, the transaction is rolled back, and the visitor gets a generic `storage_error` (500) without internals.

| Code | HTTP | Meaning |
| --- | --- | --- |
| `invalid_nonce` | 403 | Form expired or forged. Reload the page |
| `rejected` | 400 | Honeypot field was filled in (bot) |
| `rate_limited` | 429 | More than 10 submissions in 10 minutes from the address |
| `invalid_input` | 422 | Field errors in `data.fields` |
| `party_size` | 422 | Outside the tour's min and max travellers |
| `booking_disabled`, `tour_not_bookable` | 403, 404 | Booking is off, or the tour cannot be booked |
| `not_available` | 409 | Not enough seats on the departure (instant) |
| `duplicate` | 409 | Same booking sent again within 10 minutes with a different token |
| `invalid_transition`, `not_travelled`, `conflict`, `price_locked` | 409 | Staff action refused |
| `not_found` | 404 | Unknown booking |
| `unavailable` | 503 | Database schema is not current; booking refused until fixed |
| `storage_error` | 500 | Database write failed and was rolled back |

### 10.10 Duplicate booking prevention

Several layers, because double clicks, retries after a dropped connection and impatient users are all common:

1. **The submit button is disabled** while a request is in flight (JavaScript path).
2. **Idempotency.** Each page view gets a random token. The server derives an idempotency key from the token **and** the request details (`HMAC(token | e-mail | tour | date | party)`), stored in a unique index. Repeating the same request returns the original booking with `200` instead of `201` (for up to 24 hours while it is pending or confirmed). A page cache serving the same token to many visitors is harmless because the key also covers their details.
3. **Duplicate window.** A request with the same details but a different token within 10 minutes is refused with `409 duplicate`. This is a check followed by an insert, so two requests with *different* tokens that arrive in the same instant can both pass it (see 10.11).
4. **Database guard.** Two requests with the *same* token and details that race each other are stopped by the unique index on the idempotency key: only one insert succeeds and the loser receives the winner's booking.
5. **Abuse limits.** Nonce, honeypot field and 10-submissions-per-10-minutes rate limit per address (Nginx adds its own limit in production).

### 10.11 Known limitations of the booking engine

These were found by review and are deliberately documented rather than hidden. None affects inquiry mode in a way that loses data; the first three matter if you switch instant booking on.

- **Instant bookings are not paid for and seats are never released automatically.** A confirmed instant booking holds its seats until staff cancel it. Anyone who can submit forms can reserve many seats, and a visitor can book with someone else's e-mail address (that person then receives the notification). Nginx and the plugin both rate limit submissions, which slows this down but does not prevent it. Before using instant mode for a paying client, add e-mail verification or a payment step that expires unpaid holds, or keep the tour in inquiry mode (the default).
- **The rate limiter keys on the full client address.** A visitor with an IPv6 /64 can rotate addresses. Counting a /64 as one client is a planned change.
- **Duplicate detection across different tokens is check-then-insert**, as described above; a unique constraint for that case is not implemented.
- **The form token is not a secret** (page caches share it). Someone who has it and knows a customer's e-mail, tour, date and party size can replay the request and read back that booking's reference.
- **Payment layer (no provider ships):** a second checkout can be opened while a first one is still pending, and the provider session is created before the local payment row is stored. A provider add-on must create its sessions idempotently and expire them. The webhook refuses to mark a booking's payment `paid` when the paid amount differs from the booking's current total.
- **Creating a departure while a booking is being cancelled in the same instant** can leave seats held on a cancelled booking (a narrow race). Staff can see this on the departure's seat count.

---

## 11. API documentation

Only routes that exist in the code are listed. Base URL: `https://<site>/wp-json/tourism/v1`. On a site with plain permalinks use `https://<site>/index.php?rest_route=/tourism/v1/<route>`. Request and response bodies are JSON. The examples below were captured from a running test site (references, dates and ids differ on your site); `$SITE` stands for `https://www.example.com`.

**Which routes exist:** `/inquiries` always. `/tours/{id}/departures`, `/quote` and `POST /bookings` only while *Booking enabled* is on (otherwise `404 rest_no_route`). The staff routes always exist. The webhook route exists only while a payment provider is configured: with none (the shipped state) it returns `404 rest_no_route`.

**Authentication.** *Public* routes need no login, but the two submission routes need the form **nonce** `tc_nonce`: the plugin writes it into every form it renders (hidden input `tc_nonce`; valid for 12 to 24 hours). They are designed for the site's own pages; an external application cannot obtain a nonce without loading a page. *Staff* routes need a user with the `manage_tour_bookings` capability (administrators and the *Tour Booking Manager* role): use an **Application Password** (Users, Profile) with HTTP Basic authentication over HTTPS, or the logged-in cookie plus an `X-WP-Nonce` header. Anonymous or unauthorised callers get `401`/`403 rest_forbidden`.

Every error has the form `{"code": "tourism_<code>", "message": "...", "data": {"status": <http>, "fields": {...}}}` (`fields` only for validation errors). Codes are listed in 10.9; WordPress itself adds `rest_missing_callback_param`, `rest_invalid_param` and `rest_forbidden`.

### 11.1 `POST /inquiries` (public)

Stores a contact-form message as a private inquiry and e-mails staff.

| Parameter | Type | Required | Notes |
| --- | --- | --- | --- |
| `tc_nonce` | string | yes | From the form |
| `full_name` | string | yes | 2 to 100 characters, no links |
| `email` | string | yes | Valid address, up to 190 characters |
| `message` | string | yes | 5 to 4000 characters |
| `consent` | boolean | yes | Must be true |
| `phone` | string | no | 6 to 30 characters, digits and `+ ( ) . -` |
| `subject` | string | no | Up to 150 characters |
| `tour_id` | integer | no | Published tour the message is about |

```bash
curl -s -X POST "$SITE/wp-json/tourism/v1/inquiries" -H 'Content-Type: application/json' \
  -d '{"tc_nonce":"62089085aa","full_name":"Sample Traveller","email":"traveller@example.test","message":"Do you run private trips in April?","consent":true}'
```

`201`:

```json
{"message":"Thank you. Your message has been received and we will reply soon."}
```

Errors: `403 invalid_nonce`, `400 rejected`, `422 invalid_input`, `429 rate_limited`, `500 storage_error`.

### 11.2 `GET /tours/{id}/departures` (public, booking enabled)

Open future departures of a tour with free seats and the adult price that applies to each.

```bash
curl -s "$SITE/wp-json/tourism/v1/tours/20/departures"
```

`200`:

```json
{"tour_id":20,"departures":[{"date":"2027-01-15","seats_available":8,"price_adult":"180.00","currency":"USD"},{"date":"2027-01-30","seats_available":6,"price_adult":"150.00","currency":"USD"}]}
```

`departures` is an empty list when the tour has none or booking is disabled for it. Errors: `404 not_found` for an unknown or unpublished tour.

### 11.3 `POST /quote` (public, booking enabled)

Returns the server-calculated price. It changes nothing and takes no nonce.

| Parameter | Type | Required | Default | Notes |
| --- | --- | --- | --- | --- |
| `tour_id` | integer | yes | | |
| `adults` | integer | no | 1 | 1 to 50 |
| `children` | integer | no | 0 | 0 to 50 |
| `travel_date` | string `YYYY-MM-DD` | no | | Used to find a departure (price override and availability) |

```bash
curl -s -X POST "$SITE/wp-json/tourism/v1/quote" -H 'Content-Type: application/json' \
  -d '{"tour_id":17,"adults":3,"children":1,"travel_date":"2027-01-30"}'
```

`200`, inquiry tour (an estimate, availability unknown):

```json
{"mode":"inquiry","priced":true,"available":null,"estimate":true,"currency":"USD","subtotal":"2000.00","discount_percent":0,"discount":"0.00","total":"2000.00","total_formatted":"USD 2,000.00"}
```

`200`, instant tour on a departure with room, for 2 adults and 1 child:

```json
{"mode":"instant","priced":true,"available":true,"estimate":false,"currency":"USD","subtotal":"500.00","discount_percent":0,"discount":"0.00","total":"500.00","total_formatted":"USD 500.00"}
```

When the tour has no price: `"priced": false` and no amount fields. Errors: `404 tour_not_bookable`, `400 rest_missing_callback_param` (no `tour_id`), `400 rest_invalid_param`.

### 11.4 `POST /bookings` (public, booking enabled)

Creates an inquiry (pending) or an instant booking (confirmed), depending on the tour's effective mode.

| Parameter | Type | Required | Notes |
| --- | --- | --- | --- |
| `tc_nonce` | string | yes | |
| `tour_id` | integer | yes | Must be published and bookable |
| `travel_date` | string `YYYY-MM-DD` | yes | After today, within 730 days |
| `adults` | integer | yes | At least 1; adults + children at most 50 and within the tour's limits |
| `children` | integer | no | Default 0 |
| `full_name`, `email` | string | yes | As for inquiries |
| `phone` | string | no | |
| `notes` | string | no | Up to 2000 characters |
| `consent` | boolean | yes | Must be true |
| `token` | string | no | Idempotency token (the form sends a random one). Repeating a request with the same token returns the original booking |
| `tc_website` | string | no | Honeypot. Leave empty; a value rejects the request |

```bash
curl -s -X POST "$SITE/wp-json/tourism/v1/bookings" -H 'Content-Type: application/json' -d '{
  "tc_nonce":"62089085aa","tour_id":17,"travel_date":"2027-01-30","adults":2,"children":0,
  "full_name":"Sample Traveller","email":"traveller@example.test","phone":"+20 100 000 0000",
  "notes":"Vegetarian meals, please.","consent":true,"token":"4f1c2a9e-docs-example"}'
```

`201` (new inquiry):

```json
{"reference":"TRV-261201-5KKAW6","status":"pending","type":"inquiry","message":"We received your request. Reference: TRV-261201-5KKAW6. It is not confirmed yet: our team will check availability and contact you."}
```

`200` with the same body when the identical request is repeated. `201` for an instant booking:

```json
{"reference":"TRV-261201-7WE7X8","status":"confirmed","type":"instant","message":"Your booking is confirmed. Reference: TRV-261201-7WE7X8. No payment has been taken; we will contact you about payment."}
```

Errors (examples):

```json
{"code":"tourism_invalid_input","message":"Please correct the highlighted fields.","data":{"status":422,"fields":{"email":"Enter a valid email address.","consent":"Please agree to the use of your details for this request."}}}
{"code":"tourism_duplicate","message":"We already received this request. Please check your email or contact us.","data":{"status":409}}
{"code":"tourism_not_available","message":"There are not enough seats on that date. Choose another departure.","data":{"status":409,"fields":{"travel_date":"Not enough seats on this date."}}}
{"code":"tourism_invalid_nonce","message":"This page has expired. Please reload it and try again.","data":{"status":403}}
```

Also `400 rejected`, `404 tour_not_bookable`, `422 party_size`, `429 rate_limited`, `500 storage_error`, `503 unavailable`.

### 11.5 `GET /bookings` (staff)

Lists bookings, newest first.

| Parameter | Type | Default | Notes |
| --- | --- | --- | --- |
| `status` | string | all | One of `pending`, `confirmed`, `cancel_requested`, `cancelled`, `rejected`, `completed` |
| `search` | string | | Matches reference, name, e-mail or tour title. SQL wildcards are treated literally |
| `page` | integer | 1 | |
| `per_page` | integer | 20 | 1 to 100 |

```bash
curl -s -u 'staffuser:APPLICATION-PASSWORD' "$SITE/wp-json/tourism/v1/bookings?status=pending&per_page=5"
```

`200`, with headers `X-WP-Total: 1` and `X-WP-TotalPages: 1`:

```json
[{"id":1,"reference":"TRV-261201-5KKAW6","type":"inquiry","status":"pending","tour_id":17,"tour_title":"Aswan to Edfu under sail","travel_date":"2027-01-30","adults":2,"children":0,"total_price":"1080.00","currency":"USD","price_is_final":false,"customer":{"name":"Sample Traveller","email":"traveller@example.test","phone":"+20 100 000 0000"},"notes":"Vegetarian meals, please.","created_at":"2026-12-01 20:04:30","updated_at":"2026-12-01 20:04:30"}]
```

Errors: `401`/`403 rest_forbidden`; `400 rest_invalid_param` for a bad `status`.

### 11.6 `GET /bookings/{id}` (staff)

`200` returns one booking object, in the shape above. Errors: `401`/`403 rest_forbidden`, `404 not_found`:

```json
{"code":"tourism_not_found","message":"Booking not found.","data":{"status":404}}
```

### 11.7 `POST /bookings/{id}/status` (staff)

Changes the status if the transition is allowed (10.6), updates seats, writes the history entry and e-mails the customer.

| Parameter | Type | Required | Notes |
| --- | --- | --- | --- |
| `status` | string | yes | One of the six statuses |
| `note` | string | no | Stored in the history |

```bash
curl -s -u 'staffuser:APPLICATION-PASSWORD' -X POST "$SITE/wp-json/tourism/v1/bookings/1/status" \
  -H 'Content-Type: application/json' -d '{"status":"confirmed","note":"Dates agreed by phone."}'
```

`200` returns the updated booking (`"status":"confirmed"`). Errors: `401`/`403 rest_forbidden`, `404 not_found`, `409`:

```json
{"code":"tourism_invalid_transition","message":"That status change is not allowed.","data":{"status":409}}
```

Other `409`s: `not_travelled`, `not_available` (confirming needs seats that are gone), `conflict`; `500 storage_error`. The agreed price is recorded in the admin booking screen; there is no REST route for it.

### 11.8 `POST /payments/webhook/{provider}` (provider signature)

Exists only while a provider add-on is registered and configured. Authentication is the provider's signature, verified by the add-on's `verify_webhook()`; the route itself is public. Success: `200 {"result": "..."}` (duplicates are acknowledged and ignored). Errors: `401` bad signature, `404` unknown provider or transaction, `422` amount or currency does not match the stored payment, `500` temporary failure (the provider should retry). Because no provider ships with the platform, this route is **not testable end to end here**; its logic is covered by the integration test that uses a test double provider.

---

## 12. DevOps documentation

### 12.1 Docker architecture

One site = one Compose project containing a WordPress container (Apache and PHP) and a MariaDB container, joined by a private network. The platform code (plugin, theme, mu-plugin, PHP settings) is **mounted** into WordPress rather than baked into a custom image, so there is no image to build or publish and a release is just a directory. Development mounts the working tree read-write; production mounts a versioned release directory read-only.

### 12.2 Services

| Service | Image | Profile | Responsibility |
| --- | --- | --- | --- |
| `db` | `mariadb:11.8` | always | Database. Initialised from `DB_*` on first start; healthcheck `healthcheck.sh --connect --innodb_initialized`; no published port |
| `wordpress` | `wordpress:7.1-php8.3-apache` | always | Web server and PHP. Published on `127.0.0.1:${WP_PORT}` (development) or `127.0.0.1:${SITE_PORT}` (production). Healthcheck requests `/wp-login.php` |
| `wpcli` | `wordpress:cli-2.12-php8.3` | `cli` | WP-CLI, started on demand with `docker compose run --rm wpcli wp ...`. Runs as uid 33 to match the web image's file ownership; also mounts `infrastructure/` and `tests/` read-only at `/workspace` for setup and tests |
| `phpmyadmin` | `phpmyadmin:5.2-apache` | `tools` (development only) | Database browser on `127.0.0.1:${PMA_PORT}` |
| `mailpit` | `axllent/mailpit:v1.34` | `tools` (development only) | Catches outgoing e-mail; UI on `127.0.0.1:${MAILPIT_PORT}` |

Image tags are pinned to minor versions. `wordpress:7.1`, `wordpress:cli-2.12` and `mariadb:11.8` were checked against the official Docker library definitions; **the `phpmyadmin` and `mailpit` tags were not verified in the build environment**: if a pull fails, pick the current tag from Docker Hub.

### 12.3 Networking

- `frontend`: services that must reach the outside world or be reached from the host (WordPress, WP-CLI, the development tools).
- `backend`: `internal: true`. Only `db` and the services that talk to it are attached, and nothing on this network can reach the internet. The database is never published on a host port, so it is unreachable from the LAN or the internet, in development and in production.
- Host ports are bound to `127.0.0.1`. In production they are reachable only by the host's Nginx.
- Each Compose project gets its own networks, so containers of one client cannot reach another client's database.

### 12.4 Volumes and persistence

| Volume or mount | Holds | Lost by |
| --- | --- | --- |
| `db_data` | The database | `docker compose down --volumes` |
| `wp_data` | WordPress files, `wp-config.php`, `wp-content/uploads` | `docker compose down --volumes` |
| Bind mounts of `plugins/tourism-core`, `themes/travel-starter`, `mu-plugins`, PHP `.ini` files | Platform code | Never (they are your files); in production they are read-only |

`docker compose down` and `docker compose up` keep both volumes. Volume names are prefixed with the Compose project name, which is why `COMPOSE_PROJECT_NAME` (development) and `SITE_SLUG` (production) must not change after creation. Volumes are on the host's disk: they are **not a backup**.

### 12.5 Environment variables

See section 6. Secrets are read from `.env` by Compose and injected into the containers' environment; they are never written into the repository or into an image. `.env` is ignored by Git and created with mode 600.

### 12.6 Health checks, logs and lifecycle

- **Health checks:** `db` and `wordpress` define Docker healthchecks. `wordpress` waits for `db` to be healthy (`depends_on: condition: service_healthy`), and `setup-wp.sh` uses `docker compose up --wait`. `docker compose ps` shows `healthy` or `unhealthy`.
- **Logs:** `docker compose logs -f wordpress` (Apache access lines and PHP errors; production sends PHP errors to stderr and never to the page). Production containers use the `json-file` driver with rotation (10 MB x 5 files per container). Nginx writes `/var/log/nginx/<slug>.access.log` and `.error.log` per site; rotate them with the system's `logrotate` (the Debian and Ubuntu Nginx package installs a rule for `/var/log/nginx/*.log`). In development `WP_DEBUG_LOG` writes `wp-content/debug.log` inside the `wp_data` volume.
- **Restart policy:** `unless-stopped`, so containers return after a reboot or Docker restart.
- **Lifecycle:** `up -d` creates and starts; `stop` / `start` pause and resume; `restart wordpress` restarts one service; `down` removes containers and networks but keeps volumes; `down --volumes` also deletes data (destructive).
- **Updating images:** change the tag in the Compose file (a deliberate, reviewed change), then `docker compose pull && docker compose up -d`. The WordPress image copies newer core files into the volume at start and keeps `wp-content`; MariaDB runs `mariadb-upgrade` on start (`MARIADB_AUTO_UPGRADE=1`). **Always take a backup first**, and try the new image on a copy of the site before upgrading a live one. Do not move across MariaDB major versions without reading its upgrade notes.

### 12.7 Backups

`infrastructure/scripts/backup.sh <site-directory> <backup-root> [--keep-days N]` creates `<backup-root>/<site>/<UTC timestamp>/` containing:

| File | Content |
| --- | --- |
| `database.sql.gz` | `mariadb-dump --single-transaction --routines --triggers --events`, checked for completeness |
| `files.tar.gz` | `wp-content` (uploads, third-party plugins and themes) and `wp-config.php`, **without** the platform code, which comes from Git |
| `manifest.txt`, `SHA256SUMS` | Site name, time, platform release; checksums |

It writes into a `.partial` folder and renames it only when everything succeeded, so a failed backup leaves nothing that looks valid. Files are mode 600. **`--keep-days N` deletes** this site's backup folders older than N days (only folders named like a timestamp). The site's `.env` is **not** included; keep an encrypted copy of it elsewhere, or you cannot rebuild the site.

Schedule it with cron (`infrastructure/deployment/cron.example`: nightly at 02:17, 14 days kept locally), then **copy the backups off the server** with a tool you choose (for example `rclone` or `restic` to object storage or another server). A backup on the same disk as the site does not survive losing that disk. Encrypt before sending (`age`, `gpg`, or the tool's own encryption) because backups contain customer data and the `wp-config.php` secrets.

### 12.8 Restore

`infrastructure/scripts/restore.sh <site-directory> <backup-directory> <safety-backup-root> [--confirm <site-name>]`

What it does and what it destroys, in the order it happens:

1. Verifies the checksums; refuses a damaged or modified backup. Refuses a backup that was made from a **different site name** (set `TC_RESTORE_OTHER_SITE=1` only when you are moving a site on purpose).
2. Shows the manifest and asks you to **type the site name** (or pass `--confirm`). Any other answer changes nothing.
3. Takes a **safety backup** of the current state first and stops if that fails.
4. **Drops and recreates the database** and loads the dump. Bookings made after the backup are lost.
5. Moves the current `wp-content/uploads` aside as `uploads.before-restore-<time>` (delete it yourself when satisfied), then unpacks the backup's files over the site. Other files in the backup overwrite current ones; extra files stay.
6. Restarts WordPress.

The database is dropped while WordPress may still be serving requests; stop the site first (`docker compose stop wordpress` in the site directory) if visitors could be booking at that moment.

Disaster recovery on a new server: install Docker and Nginx, restore your `.env` or create a new site with `new-site.sh` (new passwords are fine: the WordPress image's `wp-config.php` reads database credentials from the environment), start it, then run `restore.sh` with the backup. Point DNS, obtain the certificate, and verify. **Rehearse this before you need it**: restore into a staging site every quarter and open the site, a booking and the admin.

### 12.9 CI/CD

Workflow `.github/workflows/ci.yml`, triggered on pushes to `main`, pull requests and manually. It has read-only repository permissions and cancels superseded runs.

| Job | Runs | Purpose |
| --- | --- | --- |
| `quality` | `check.sh --strict` after `composer install` and `npm install --global eslint`: PHP, JSON, JavaScript and shell syntax, unit tests, script-logic tests, ShellCheck, PHPCS (WordPress standard), PHPStan, ESLint, `docker compose config` | Static quality gate; fails if any tool is missing |
| `php-compatibility` | Syntax and unit tests on PHP 8.1 and 8.4 | The plugin's minimum and the newest PHP |
| `integration` | Starts the real Compose stack (MariaDB), installs WordPress with demo content, then runs the browser tests, the integration tests, the concurrency tests (competing booking requests against real row locks), and a real backup-then-restore; uploads screenshots on failure | The checks that need MariaDB |
| `production-config` | `tests/ops/validate-deployment.sh`: generates a site with `new-site.sh`, validates its Compose file, checks secrets and file modes, and runs `nginx -t` with the official Nginx image on the generated virtual host | Production files stay valid |
| `package` | Zips the plugin and theme (push to `main` only) and uploads them as a build artifact | Release archives |

Deployment is intentionally manual (12.10). Action versions are pinned to major tags; Dependabot or a periodic review should keep them current. After the first run, commit `composer.lock` to pin the PHP tools.

### 12.10 Production deployment (one VPS, many independent sites)

Assumptions: an Ubuntu LTS VPS, a deployment user in the `docker` group (that group is root-equivalent, so keep it for that one account), and DNS for the client's domain pointing to the VPS. Commands with `sudo` need root.

**One-time server setup**

```bash
sudo apt-get update && sudo apt-get install -y nginx certbot ufw
# Docker: install as in section 5.2
sudo ufw allow OpenSSH && sudo ufw allow 80/tcp && sudo ufw allow 443/tcp && sudo ufw enable
sudo mkdir -p /srv/platform/releases /srv/sites /srv/backups /var/www/certbot
sudo chown deploy:deploy /srv/platform /srv/platform/releases /srv/sites /srv/backups
sudo chmod 700 /srv/backups
```

Install the shared Nginx files from a checkout of the repository:

```bash
sudo cp infrastructure/nginx/tourism-http.conf /etc/nginx/conf.d/
sudo mkdir -p /etc/nginx/snippets
sudo cp infrastructure/nginx/tourism-proxy.conf infrastructure/nginx/tourism-security-headers.conf /etc/nginx/snippets/
sudo nginx -t && sudo systemctl reload nginx
```

`tourism-http.conf` declares the default servers that refuse unknown host names. If `nginx -t` reports a duplicate default server, remove the packaged default site (`sudo rm /etc/nginx/sites-enabled/default`).

**For each client site** (as the deployment user unless marked)

1. Check out a release: `git clone --branch vX.Y.Z <repository> /srv/platform/releases/vX.Y.Z`, and optionally `ln -sfn /srv/platform/releases/vX.Y.Z /srv/platform/current`.
2. Create the site: `/srv/platform/releases/vX.Y.Z/infrastructure/deployment/new-site.sh example-tours www.example.com 8101 /srv/platform/releases/vX.Y.Z`. It refuses to overwrite an existing site or reuse a port or domain, writes `/srv/sites/example-tours/.env` (mode 600, random database passwords), `compose.yml` and the Nginx files. It does **not** start containers or touch `/etc/nginx`.
3. Edit `/srv/sites/example-tours/.env`: SMTP settings and resource limits.
4. Start it: `cd /srv/sites/example-tours && docker compose up -d --wait`.
5. Nginx, first the HTTP-only bootstrap so a certificate can be issued (root):
   `sudo cp nginx/site-bootstrap.conf /etc/nginx/conf.d/example-tours.conf && sudo nginx -t && sudo systemctl reload nginx`
6. Certificate (root): `sudo certbot certonly --webroot -w /var/www/certbot -d www.example.com`
7. Final Nginx configuration (root): `sudo cp nginx/site.conf /etc/nginx/conf.d/example-tours.conf && sudo nginx -t && sudo systemctl reload nginx`
8. Install WordPress (the command prompts for the administrator password):
   ```bash
   docker compose run --rm wpcli wp core install --url=https://www.example.com --title="Example Tours" \
     --admin_user=<choose-a-non-obvious-name> --admin_email=<address> --skip-email --prompt=admin_password
   docker compose run --rm wpcli wp plugin activate tourism-core
   docker compose run --rm wpcli wp theme activate travel-starter
   docker compose run --rm wpcli wp rewrite structure '/%postname%/' --hard
   ```
   Do not use `--demo` content in production: the seeder refuses to run outside local and development environments.
9. In wp-admin, open **Settings, Tourism Platform** and set currency, notification address, company details, and (if the client wants booking) enable it. Send a test e-mail: `docker compose run --rm wpcli wp eval "var_dump( wp_mail( 'you@example.com', 'Test', 'Test' ) );"`.
10. Install `infrastructure/deployment/cron.example` as `/etc/cron.d/tourism-example-tours` after replacing `<slug>` (WP-Cron is disabled in production; this runs WordPress tasks, nightly backups and the health check).
11. Verify: open the site over HTTPS, check the response headers (`curl -sI https://www.example.com`), submit a test inquiry, run `health-check.sh`, make a backup and **restore it into a scratch site**.

**Releasing an update to one site:** take a backup; check out the new release directory; set `PLATFORM_RELEASE` in that site's `.env`; run `docker compose up -d`. Database migrations run automatically when WordPress next loads. Roll back by restoring the previous `PLATFORM_RELEASE` (database migrations only add tables, but code and schema compatibility across more than one release has not been tested; use the backup if in doubt). Other clients are untouched.

**Client data on a shared VPS.** Each site has its own database server, credentials, volumes, network and secrets, so a compromise of one WordPress does not expose another's database. All sites share the host kernel, Nginx, and the Docker daemon: that is the isolation boundary you are accepting.

### 12.11 TLS (SSL)

Certificates come from Let's Encrypt through Certbot's webroot method (the bootstrap Nginx file serves `/.well-known/acme-challenge/`). Certbot installs a renewal timer; make Nginx pick up renewed certificates:

```bash
printf '#!/bin/sh\nsystemctl reload nginx\n' | sudo tee /etc/letsencrypt/renewal-hooks/deploy/reload-nginx.sh
sudo chmod +x /etc/letsencrypt/renewal-hooks/deploy/reload-nginx.sh
sudo certbot renew --dry-run
```

Nginx allows TLS 1.2 and 1.3 only, redirects HTTP to HTTPS, and sends `Strict-Transport-Security` (HSTS) for one year. HSTS is hard to undo: enable it only once HTTPS works on the domain and every subdomain you serve. WordPress is told it runs on HTTPS (`WP_HOME`, `WP_SITEURL`, `FORCE_SSL_ADMIN`, and `X-Forwarded-Proto`), and cookies are marked secure.

### 12.12 Monitoring

Implemented: `infrastructure/scripts/health-check.sh <site> <backup-root>` prints one line per problem and exits non-zero when a container is not healthy, the site does not answer over HTTPS, the certificate expires within 14 days, the newest backup is older than 26 hours, or the disk is over 85 percent full. Run from cron (see `cron.example`), whose `MAILTO` mails any output, which needs the host to be able to send mail (for example `msmtp` or `postfix`).

Recommended, not included: an external uptime monitor that checks the public URL from outside (a free tier of a hosted monitor, or a self-hosted tool such as Uptime Kuma on another machine) so you learn about an outage even if the VPS itself is down; `docker stats` for resource use; and an error tracker if a client needs one.

### 12.13 When one shared VPS is no longer enough

| Signal | Move to |
| --- | --- |
| A client's traffic or bookings make the shared box slow for others (sustained CPU or memory limits hit, database waiting) | A **dedicated VPS** for that client, using the same `new-site.sh` layout, only on a different machine |
| A client has contractual uptime, compliance or data-residency requirements, or you cannot afford to restore a database by hand | A **managed database** (backups, point-in-time recovery, failover). Change `WORDPRESS_DB_HOST` and drop the `db` service |
| Uploads grow large, or more than one web server needs the same media | **Object storage** for the media library (needs a WordPress offload plugin or a small add-on; not included) and a CDN |
| You need zero-downtime deploys or more than one web server | A load balancer plus several WordPress containers, shared media, a shared object cache; see below |

### 12.14 Kubernetes: what would change

Docker Compose is the starting point and nothing here requires Kubernetes. Consider it only when you operate many sites across several machines and need scheduling, self-healing and rolling updates that Compose cannot give. The design keeps that path open: configuration is environment-based, the code is mounted not baked, state is limited to the database and the uploads, and the plugin keeps nothing in the filesystem. A migration would change:

| Concern | Today (Compose) | On Kubernetes |
| --- | --- | --- |
| Platform code | Read-only release directory mounted into the container | Build an image containing the plugin and theme (they are plain files), one tag per release |
| Persistent volumes | Docker named volumes on one host | `PersistentVolumeClaim`s; for more than one web pod the uploads need `ReadWriteMany` storage or, better, object storage |
| Shared media | One `wp_data` volume | Object storage plus an offload plugin, so pods are stateless |
| Database | A MariaDB container per site | A managed database, or an operator for MariaDB/MySQL with replication and backups; one database per client |
| Secrets | `.env` file, mode 600 | Kubernetes `Secret`s or an external secrets manager, injected as the same environment variables |
| Ingress and TLS | Host Nginx and Certbot | An ingress controller and cert-manager |
| Horizontal scaling | One WordPress container per site | Several replicas behind a service; needs shared media, a persistent object cache (the plugin's rate-limit counters use transients, which only work across pods with a shared object cache) and a database that can take the connections |
| Background jobs | Host cron running WP-CLI | `CronJob` resources running `wp cron event run --due-now` |
| Monitoring and logs | Health-check script, `docker logs` | Probes (liveness, readiness), Prometheus and a log pipeline |
| Backups | `backup.sh` to the host | Database operator or managed backups plus snapshots or object-storage versioning |

No manifests are provided: they would be untested, and the project's rule is not to describe unbuilt features as done.

### 12.15 Reusable multi-client strategy

| Layer | What it contains | Where it lives | Changed per client? |
| --- | --- | --- | --- |
| **Shared platform functionality** | Content model, booking engine, REST API, security, tests, infrastructure scripts | `plugins/tourism-core`, `infrastructure/`, `tests/` | No. Improvements are made once and released to all |
| **Client configuration** | Currency, booking on or off, instant on or off, notification address, contact details, WhatsApp, SMTP, domain, resource limits | WordPress settings (database) and the site's `.env` | Yes |
| **Client design** | Colours, fonts, logo, images, copy, page layouts | A `theme.json` style variation or a child theme, plus content | Yes |
| **Optional modules** | Hotels, instant booking, payment providers | Settings switches; provider add-on plugins | Per client choice |
| **Custom development** | Client-specific pricing, integrations, extra fields | A small separate plugin per client using the documented hooks (section 9.7) | Yes, never in the shared plugin or theme |

Rules that keep the platform from forking: no client names or ids in `tourism-core` or `travel-starter`; every difference is expressed as a setting, a style variation, a child theme or a hook; each client runs its own independent installation (no Multisite) so it can be backed up, moved, upgraded or sold separately; clients upgrade by changing `PLATFORM_RELEASE`.

---

## 13. Testing

### 13.1 What exists

| Check | Command | Needs | Expected result |
| --- | --- | --- | --- |
| Everything static, in one go | `composer install` once, then `composer check` (same as `bash infrastructure/scripts/check.sh --strict`) | PHP 8.1+, Composer, Node.js with ESLint, ShellCheck, Docker Compose | `Failed: 0   Skipped: 0`, exit code 0. Without `--strict` a missing tool is reported as `SKIPPED` instead of failing |
| Unit tests | `php tests/unit/run.php` | PHP only | `Unit: 19 tests, 647 assertions, 0 failed` |
| Script logic (backup, restore, retention) | `tests/ops/scripts-logic.sh` | Bash; uses a stand-in `docker` command | `0 failed` |
| Integration tests | see 13.3 | A running WordPress and database | `Integration: 36 tests, 268 assertions, 0 failed` |
| Concurrency tests | see 13.4 | The Compose stack (MariaDB) | `Concurrency: ... 0 failed` |
| Browser tests | see 13.5 | A seeded site, Python Playwright with Chromium | `0 failed` |
| Real backup and restore | `TC_ALLOW_DESTRUCTIVE_TESTS=1 ./tests/ops/backup-restore.sh` | The running development stack. **Replaces its database** | Exits 0 after restoring and comparing |
| Production files | `tests/ops/validate-deployment.sh` | Docker, openssl | Generated Compose file validates; `nginx -t` succeeds |

The unit tests need no WordPress and no database. They cover the booking state machine, price calculation (integer minor units, group discounts, rounding, refusing impossible input), booking validation, references and webhook signatures. The test harness is a small file of the project's own (`tests/lib/harness.php`), so the tests need no Composer dependency.

### 13.2 Static checks in detail

`check.sh` runs, in order: PHP syntax of every `.php` file, JSON validity, the unit tests, JavaScript syntax (`node --check`), shell syntax (`bash -n`), the backup and restore script logic, ShellCheck, PHP_CodeSniffer with the WordPress standard (`phpcs.xml.dist`), PHPStan at level 5 with the WordPress stubs (`phpstan.neon.dist`), ESLint (`eslint.config.mjs`), and `docker compose config` on the development file with `.env.example`.

```bash
composer install            # PHPCS + WordPress standard, PHPStan, WordPress stubs (dev tools only)
npm install --global eslint # or any ESLint 9 on PATH
composer check
```

Each tool can be pointed elsewhere with `PHPCS`, `PHPSTAN` and `ESLINT` (section 6.4). Commit the generated `composer.lock` after the first install so everyone and CI use the same tool versions.

Exceptions to the coding standard are written down, not hidden: `phpcs.xml.dist` excludes only the file-name rule (the plugin follows PSR-4) and allows direct database access in the repository classes, because the booking tables are custom tables without a WordPress API. Test and demo scripts disable PHPCS at the top of the file.

### 13.3 Integration tests

These run inside WordPress and exercise the real code and database: migrations (including a failed migration), booking creation and duplicate protection, seat reservation, the status machine and its history, e-mail failure handling, customer anonymization, the REST routes and their permissions, corporate mode, search filters, stored-markup escaping, field sanitizing, webhook verification and idempotency (with a test double provider, because none ships), and theme independence.

**They delete every booking and inquiry on the site**, so they run only when `TC_ALLOW_DESTRUCTIVE_TESTS=1` is set *and* WordPress reports a `local` or `development` environment. Use the development stack, never a client site:

```bash
docker compose run --rm -T -e TC_ALLOW_DESTRUCTIVE_TESTS=1 wpcli wp eval-file /workspace/tests/integration/run.php
```

Expected: a line `ok` for every test and `Integration: 36 tests, 268 assertions, 0 failed`. The number of assertions can differ by one or two between engines, because one check (dropping the payments table to prove that an interrupted migration is repaired by running it again) runs only on MariaDB; the test count does not change.

### 13.4 Concurrency tests (MariaDB)

```bash
docker compose run --rm -T -e TC_ALLOW_DESTRUCTIVE_TESTS=1 wpcli sh /workspace/tests/concurrency/run.sh
```

It starts separate PHP processes that fire at the same instant and checks the outcome in the database: 20 simultaneous instant bookings for 5 seats produce exactly 5 bookings and 15 `not_available`; 10 simultaneous staff confirmations for 3 seats confirm exactly 3; one form submitted 10 times at once creates 1 booking and 9 replays. It needs about 25 seconds of start-up delay (`TC_START_DELAY`) so the workers begin together. It is meaningful only on MariaDB or MySQL, which is why it is not part of the SQLite run.

### 13.5 Browser tests

`tests/e2e/browser.py` drives Chromium against a disposable site with the demo content: JavaScript booking with validation and focus handling, the server-side price estimate, the booking and contact forms without JavaScript, keyboard use of the gallery and the mobile menu, search filters and the empty state, admin booking management, the tour editor round trip, every admin screen, validity of all theme templates, parts and patterns in the real block editor, and basic accessibility checks (one `h1`, landmarks, alt text, form labels, no horizontal scroll at 1366 and 375 pixels, no script errors, no third-party requests).

```bash
pip install playwright && python3 -m playwright install chromium
TC_ALLOW_DESTRUCTIVE_TESTS=1 TC_BASE_URL=http://localhost:8080 \
TC_ADMIN_USER=<admin from .env> TC_ADMIN_PASSWORD=<password from .env> python3 tests/e2e/browser.py
```

It refuses hosts other than localhost. It submits real bookings, confirms one and edits a tour's price (restoring it afterwards), so use a disposable site. The form limit is 10 submissions per 10 minutes per address; a second run straight away can hit it. Wait, or delete the `tc_rate_*` transients.

### 13.6 What the checks cannot tell you

- Integration and browser tests were run on the SQLite adapter in the build environment (section "Verified" at the top), not on MariaDB. The CI workflow runs them on MariaDB.
- Visual quality was reviewed from screenshots at three widths; there is no automated visual regression test.
- Accessibility checks are structural. Run a manual keyboard pass and a screen reader pass on every client's final content, and check colour contrast again after changing the palette.
- Nothing here tests a payment provider, real e-mail delivery, or the production Nginx and TLS setup on a live server.

---

## 14. Troubleshooting

### 14.1 Docker permission errors

Symptom: `permission denied while trying to connect to the Docker daemon socket`.

Your user is not in the `docker` group, or the group change has not taken effect. Run `sudo usermod -aG docker "$USER"`, then log out and back in (or `newgrp docker`), and check with `docker run --rm hello-world`. Membership of that group is root-equivalent; on a shared machine use `sudo docker ...` instead. If `docker` itself is not found, install it (section 5.2).

### 14.2 Port conflicts and a wrong site URL

Symptom: `Bind for 127.0.0.1:8080 failed: port is already allocated`.

Find what holds the port (`sudo ss -ltnp | grep :8080`), stop it, or choose another `WP_PORT` in `.env` and run `docker compose up -d`. WordPress stores its address in the database, so after changing the port on an installed site, also change it there:

```bash
docker compose run --rm wpcli wp option update home http://localhost:8081
docker compose run --rm wpcli wp option update siteurl http://localhost:8081
```

If the page loads without styling or redirects to the old port, the stored address is wrong.

### 14.3 Database connection failures

Symptom: "Error establishing a database connection".

1. `docker compose ps`: `db` must be `healthy`. If it is restarting, read `docker compose logs db`.
2. The most common cause is a changed password. **Database variables are applied only when MariaDB first creates the data directory.** If you edited `DB_PASSWORD` after the first start, WordPress now sends a password that the stored database does not know. Either put the old value back in `.env`, or change the password inside MariaDB:
   ```bash
   docker compose exec db sh -c 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb -uroot -e "ALTER USER '"'"'tourism'"'"'@'"'"'%'"'"' IDENTIFIED BY '"'"'NEW_PASSWORD'"'"';"'
   ```
   (use your `DB_USER`, and write the same new value in `.env`). To start completely over on a development site, `docker compose down --volumes` **deletes the database and uploads**.
3. If you changed `DB_TABLE_PREFIX` on an installed site, WordPress sees empty tables. Restore the old prefix.

### 14.4 WordPress installation problems

- `setup-wp.sh` waits for the health checks and fails if they do not turn healthy in time. The first start downloads images and can take minutes; run `docker compose ps` and `docker compose logs wordpress db`.
- "WordPress is already installed": expected on a second run; the script skips installation and keeps your data.
- Image pull fails with `manifest unknown`: a tag in `docker-compose.yml` no longer exists. The `phpmyadmin` and `mailpit` tags were not verified when this repository was prepared (section 12.2); choose the current tag on Docker Hub.
- Image pull is refused or times out: a firewall or proxy blocks the registry. Configure Docker's proxy settings or pull from a network that allows it.

### 14.5 Plugin and theme activation errors

- **"The plugin does not have a valid header" or the plugin is missing from the list:** the bind mount is empty, usually because the command was run outside the repository directory. Run Compose from the repository root and check `docker compose exec wordpress ls /var/www/html/wp-content/plugins/tourism-core`.
- **"Plugin could not be activated because it triggered a fatal error":** the message names the file and line. Read `docker compose logs wordpress` as well. The plugin declares PHP 8.1+ and WordPress 6.7+ in its header, and WordPress itself refuses to activate it on older versions.
- **Booking form missing on tour pages:** booking is off by default. Enable it under **Settings, Tourism Platform**. With booking off, tour pages show the contact form by design.
- **Tour and destination URLs return 404 after activation:** open **Settings, Permalinks** and save, or run `docker compose run --rm wpcli wp rewrite flush --hard`.
- **Another theme is active:** the tourism content and booking still work (the plugin adds the essential blocks when a theme does not declare `add_theme_support( 'tourism-core-templates' )`), but the design is that theme's. Switch with `setup-wp.sh --activate-theme`.

### 14.6 PHP errors

Development writes errors to `wp-content/debug.log` inside the `wp_data` volume (`docker compose exec wordpress tail -n 50 wp-content/debug.log`) and never shows them on the page. Production sends PHP errors to the container log (`docker compose logs wordpress`). White screen or HTTP 500: check these first. To rule out a plugin, run `docker compose run --rm wpcli wp plugin deactivate <name>` for third-party plugins one at a time.

### 14.7 File permission problems

The WordPress image runs Apache as `www-data` (uid 33) and the `wpcli` service runs as uid 33 too, so both can write `wp-content`. Symptoms are "Unable to create directory" on upload or "Could not create directory" on plugin update. Check the volume: `docker compose exec wordpress ls -ld wp-content wp-content/uploads`. Repair ownership inside the container (`docker compose exec -u root wordpress chown -R www-data:www-data wp-content/uploads`). The platform code is mounted from your checkout; in development it only needs to be readable by uid 33 (`chmod -R a+rX plugins themes infrastructure/docker`). In production it is mounted read-only on purpose, so plugin and theme file editing in wp-admin is disabled (`DISALLOW_FILE_EDIT`) and updates happen by releasing a new version.

### 14.8 Data disappears after restart

Data lives in the `db_data` and `wp_data` volumes and survives `docker compose stop`, `down` and `up`. It is lost by `docker compose down --volumes`, and **it appears lost** when the Compose project name changes (a different `COMPOSE_PROJECT_NAME` or `SITE_SLUG`, or running Compose from a differently named directory without one set), because that creates new, empty volumes. List them with `docker volume ls`; the old ones are still there under the old prefix. Set the original name back in `.env` and run `docker compose up -d`.

### 14.9 Failed database migrations

Symptoms: a red admin notice "Tourism Core: the booking database is not up to date, so booking is disabled." followed by the stored error (activation itself stops with "Tourism Core could not create its database tables" when the first migration fails), and visitors who try to book are told to contact the company. The booking form is replaced by the contact form until this is fixed.

```bash
docker compose run --rm wpcli wp option get tourism_core_schema_version   # should print 2
docker compose run --rm wpcli wp option get tourism_core_schema_error     # the stored message
docker compose logs wordpress | grep -i tourism
```

Typical causes: the database user lacks `CREATE` or `ALTER` rights, the disk is full, or a table was created by hand with a different definition. Fix the cause, then reload any page: the migrator runs again on `init` and every statement is `CREATE TABLE IF NOT EXISTS`, so it is safe to repeat. If a migration was interrupted and `tourism_core_migration_lock` remains, it expires by itself after five minutes. Take a backup before any manual change to the tables, and never edit the schema version number by hand to "skip" a migration.

### 14.10 E-mail does not arrive

In development, start Mailpit (`docker compose --profile tools up -d mailpit`) and open <http://localhost:8025>. In production, set the `SMTP_*` variables of the site's `.env` and restart WordPress, then send the test e-mail from step 9 of section 12.10. A booking is saved even when e-mail fails; look for an `email_failed` entry in the booking's history. Beyond SMTP, mail from a new domain is often rejected as spam until SPF, DKIM and DMARC records exist (section 15).

### 14.11 Behind Nginx, every visitor looks like one address

The submission limit uses the address of the connection. The official WordPress image enables Apache's `mod_remoteip` and trusts `X-Forwarded-For` from private ranges, and the platform's Nginx file *overwrites* that header with the real client address (it never appends), so the plugin sees the visitor's address. If you put another proxy or a CDN in front of Nginx, configure Nginx's `set_real_ip_from` for it; otherwise the limit applies to the CDN's address and blocks everyone together. This was checked in the image's Dockerfile and the Nginx files, not on a running server.

---

## 15. Production readiness checklist

Work through this for every client site before launch. Items marked *(provided)* are implemented by this repository; the rest is your task. Nothing here is signed off by the repository itself.

### 15.1 Security

- [ ] Server updated; SSH by key only; `ufw` allows only 22, 80, 443 *(commands in 12.10)*.
- [ ] `.env` mode 600, not in Git, an encrypted copy stored elsewhere *(mode 600 and `.gitignore` provided)*.
- [ ] Unique random database passwords per site *(`new-site.sh`)*; the database port is not published *(provided; verify with `docker compose ps` and `sudo ss -ltnp`)*.
- [ ] A non-obvious administrator name, a long unique password, and two-factor authentication for every administrator (a plugin such as a maintained two-factor plugin from wordpress.org; not included).
- [ ] The Nginx security files installed: HSTS, `nosniff`, frame and referrer policies, rate limits on login and form routes, XML-RPC blocked, PHP execution blocked in uploads, dotfiles and `debug.log` hidden *(provided)*.
- [ ] `WP_DEBUG_DISPLAY` off, file editing disabled, only minor core updates automatic *(provided in the production Compose file)*. Plugins and themes updated deliberately after a backup.
- [ ] Only plugins you need, from wordpress.org or a vendor you trust. Remove unused plugins and themes.
- [ ] Staff accounts use the `tour_booking_manager` role rather than administrator where possible *(role provided)*.
- [ ] A content security policy tuned for the finished site, if the client needs one. The shipped policy is deliberately narrow because WordPress relies on inline scripts.

### 15.2 Database

- [ ] `wp option get tourism_core_schema_version` prints `2` and `tourism_core_schema_error` is empty.
- [ ] The database user has rights only on this site's database *(provided: one database and one user per site)*.
- [ ] The concurrency test (13.4) has passed on MariaDB before **instant booking** is enabled for a paying client.
- [ ] The `DB_TABLE_PREFIX` is not guessable if you want the usual hardening (it is not a security control by itself).

### 15.3 Backups and restore testing

- [ ] `cron.example` installed for this site *(provided)*; the first nightly backup exists and `health-check.sh` is silent.
- [ ] Backups are copied off the server and encrypted before leaving it (tool of your choice).
- [ ] `.env` is backed up separately; backups do not contain it.
- [ ] **A restore into a scratch site has been done and the site, a booking and the admin were opened.** Repeat quarterly. An untested backup is not a backup.

### 15.4 SSL and DNS

- [ ] `A` (and `AAAA` if used) records point to the VPS; lower the TTL before a migration.
- [ ] Certificate issued by Certbot, `certbot renew --dry-run` passes, and the Nginx reload hook is installed (12.11).
- [ ] HTTP redirects to HTTPS, one canonical host (`www` or apex, not both), and the WordPress home and site URLs use that host with `https`.
- [ ] HSTS enabled only after HTTPS works for the domain and all subdomains.
- [ ] CAA records (optional) restrict who may issue certificates.

### 15.5 E-mail delivery

- [ ] A real SMTP provider or the client's mail host in the `SMTP_*` variables. A free local mail server is not a delivery service.
- [ ] SPF, DKIM and DMARC records for the sending domain, otherwise booking e-mails land in spam.
- [ ] The *Notification e-mail* setting points to a monitored mailbox.
- [ ] A test inquiry reaches staff and the customer's receipt arrives. Booking e-mail failures are visible in the booking history.

### 15.6 Payment configuration

- [ ] **No payment provider is included.** Until a real provider add-on is built, configured with the merchant's credentials and tested in the provider's sandbox, leave payments off; customers pay as the company arranges after confirmation.
- [ ] If an add-on is added: credentials only in the site's environment, never in Git; webhook endpoint reachable over HTTPS; signature verification and amount checks proven in the provider's test mode; a refund and a failed payment tried.
- [ ] Prices and currency reviewed with the client. The platform stores a single currency per site.

### 15.7 Performance

- [ ] Images resized before upload (a tour photo rarely needs to be wider than 2000 px) and compressed; WordPress creates responsive sizes and lazy-loads images *(core behaviour)*. The theme's demo hero is 88 KB.
- [ ] Static files are cached for 30 days by Nginx and WordPress file versions change with releases *(provided)*. Theme CSS is one file of about 18 KB, fonts are self-hosted, and the gallery and form scripts load only on pages that use them *(provided; measured by file size, not by a lab test)*.
- [ ] Run a speed test (for example PageSpeed Insights or WebPageTest) on the finished site with real content and fix what it reports. This repository does not claim a score.
- [ ] A page cache is optional for small sites. If traffic needs one, use a maintained caching plugin, exclude booking and contact pages and the `tourism/v1` routes from caching, and test a booking afterwards. The forms use nonces that must not be served stale for long.
- [ ] Enough memory: the default limits are 768 MB for WordPress and 512 MB for MariaDB; watch `docker stats` after launch.

### 15.8 SEO

Implemented: semantic HTML with one `h1` per page, readable URLs (`/tours/<name>/`), `TouristTrip` and `BreadcrumbList` structured data, WordPress's built-in XML sitemap and canonical links, and a design that works on mobile. The platform deliberately does **not** write page titles, meta descriptions, Open Graph tags or its own sitemap: a maintained SEO plugin does that better and every client has different needs.

- [ ] Install one maintained SEO plugin (for example Yoast SEO, Rank Math or The SEO Framework, all with free versions) and configure titles, descriptions and social images. It reads the standard WordPress fields; the platform's structured data does not conflict with it, and you can switch it off in the plugin settings or with the `tourism_core_structured_data` filter if the SEO plugin outputs its own.
- [ ] Set the site to be indexable (Settings, Reading) only at launch. Submit the sitemap (`/wp-sitemap.xml`) to the search engines' webmaster tools.
- [ ] Check the structured data with Google's Rich Results Test and fix missing images or prices in tour content.
- [ ] Write unique titles, descriptions and alt text for real content; the demo content is placeholder text.

### 15.9 Monitoring

- [ ] `health-check.sh` scheduled and its output mailed to a monitored address *(provided)*; the host can send mail.
- [ ] An external uptime check on the public URL from a different network.
- [ ] Disk, memory and container restarts reviewed after the first week; Nginx and Docker logs rotated (12.6).

### 15.10 Legal, content and handover

- [ ] A privacy policy and terms that match what the site collects (name, e-mail, phone, travel details, notes); the booking form requires consent. The Export and Erase personal data tools are connected to customer records (section 7.7).
- [ ] Real images with a licence, real testimonials with permission. The demo images are original illustrations and the testimonials are labelled placeholders; remove them. Never run the demo seeder on a client site (it refuses outside local environments).
- [ ] The client knows how to confirm, reject and cancel a booking, and that **a request is not confirmed until staff confirm it**.

### 15.11 Costs you cannot avoid

The platform itself is free and open source and the development budget was zero, but a live client site has real costs:

| Cost | Notes |
| --- | --- |
| Domain name | Yearly, from a registrar |
| Hosting | A VPS (a small one fits a few light sites; budget per site if the client needs isolation) |
| Business e-mail and SMTP delivery | The client's mail host, or a transactional e-mail service; free tiers are limited |
| Payment provider fees | Per-transaction fees and, sometimes, monthly fees, once a provider add-on exists |
| Licensed photography | The demo uses original illustrations; real tourism sites need photos the client owns or licences |
| Optional services | An external uptime monitor, off-site backup storage, premium SEO or caching plugins if wanted, a CDN for large traffic |
| Development | A provider add-on for the client's payment gateway is custom work |

---

## 16. Future roadmap

Nothing in this section exists yet. Each item says what already prepares the ground and what is missing.

| Theme | Foundation that exists | What would have to be built |
| --- | --- | --- |
| **Advanced booking** | Departures with capacity, atomic seat reservation, server-side quotes, a status machine with history, filters `tourism_core_quote` and `tourism_core_rate_limit` | Per-room or per-vehicle inventory, blackout dates and seasonal pricing, add-ons and supplements, cut-off times, waiting lists, a customer self-service page to view or request cancellation, calendar export for staff, admin reporting, refunds tied to cancellation rules |
| **More payment providers** | `PaymentProvider` interface, registry, signed idempotent webhook handling, payment tables, amount and currency checks | One add-on plugin per provider (Paymob, Stripe, others): hosted checkout creation, the provider's signature scheme, a public route that starts checkout for a confirmed booking, a payment page, refund calls, sandbox tests with real test credentials. The merchant account and credentials come from the client |
| **Custom Gutenberg blocks** | Server-rendered dynamic blocks with a small editor script that registers them without a build step | Rich editor controls (block inspectors, previews) for the blocks. Introduce React and a build toolchain only for that, since the current blocks need neither |
| **Multi-language** | PHP strings use the `tourism-core` and `travel-starter` text domains | Content translation (a maintained multilingual plugin or separate sites per language), language-aware URLs and structured data, `.pot` files and translations, right-to-left stylesheet review for Arabic sites |
| **Multi-currency** | Prices are integer minor units with an explicit currency on every booking and payment | Per-tour currencies, exchange-rate handling and rounding policy, currency display switching, and payment providers per currency |
| **External booking integrations** | REST API with staff-only booking routes; actions `tourism_core_*` fire on creation and status change | Channel managers, calendar sync, CRM and accounting connectors, outgoing webhooks with signing and retries, API keys with scopes |
| **Object storage and CDN** | Uploads live in one volume; nothing else is stored on disk | An offload plugin or add-on for the media library, rewritten URLs, a CDN with correct real-IP handling (see 14.11) |
| **Kubernetes** | Configuration through environment variables, code mounted as files, state limited to database and uploads (12.14) | Container image per release, manifests or a chart, ingress and cert-manager, managed database, object storage, shared object cache, `CronJob`s. Do this only when many sites across several machines justify it |
| **Horizontal scaling** | Stateless application code apart from uploads and transients | Shared media, a persistent object cache (rate-limit counters use transients), a load balancer, session-independent deployments, database sizing and connection limits |
| **Operations** | Scripted backup, restore and health check per site | Centralised metrics and log collection, alert routing, automated deployment from CI to a staging site, restore drills as scheduled jobs |
| **Quality** | Unit, integration, concurrency and browser tests; static analysis | Visual regression tests, automated accessibility audits in CI (axe), load tests of the booking route, a staging environment that mirrors production |

When you take on one of these, keep the project's rules: record the decision, add tests with the code, and move the item from this table into the *Implemented* list at the top only after it works.
