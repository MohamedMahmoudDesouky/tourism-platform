# Tourism Platform

A reusable, production-oriented **WordPress tourism platform**: one custom theme
(`travel-starter`), one business-logic plugin (`tourism-core`), Docker-based
infrastructure, and a per-client deployment model. No page builders, no paid
dependencies, no business logic in the theme.

---

## 1. Project Overview

**Business problem:** agencies building tourism websites repeatedly rewrite the
same features — tours, destinations, inquiries, bookings — on top of fragile
theme/plugin stacks. This platform engineers that foundation once.

**Supported website types**

| Type | What it uses | Booking engine |
|---|---|---|
| A. Corporate tourism site | Theme + content CPTs + contact/WhatsApp | Can be fully disabled |
| B. Booking-enabled site | Everything in A + booking engine | Inquiry MVP (default) or instant mode |

**Implemented capabilities:** tours/destinations/testimonials/FAQs/(optional
hotels) management, tour search & filtering (category, destination, duration,
price), itineraries, galleries, inquiry bookings, capacity-validated instant
bookings, booking references, status workflow, admin booking management, email
notifications, contact form, WhatsApp/social integration, REST API, JSON-LD
structured data, payment-provider abstraction + verified webhook infrastructure.

**Not shipped (roadmap):** concrete payment providers (Paymob/Stripe modules),
multi-language, multi-currency per booking, custom React blocks.

**Intended users:** developers/DevOps engineers deploying client sites, and
tourism companies editing content via Gutenberg.

---

## 2. Architecture Overview

Four layers: **Frontend/UX → WordPress application → Database/Media → DevOps.**

### High-level system

```mermaid
flowchart LR
    V[Visitor browser] -->|HTTPS| WP[WordPress + Apache/PHP 8.2]
    A[Admin editor] -->|Gutenberg| WP
    WP --> T[travel-starter theme<br/>presentation only]
    WP --> P[tourism-core plugin<br/>business logic + data]
    P --> DB[(MariaDB 11.4)]
    P -->|wp_mail| SMTP[Mail provider / Mailpit dev]
    PAY[Payment provider<br/>optional module] -->|verified webhook| P
```

### WordPress application architecture

```mermaid
flowchart TB
    subgraph Plugin[tourism-core]
        Core[Core: Plugin, Settings, RateLimiter]
        PT[PostTypes + Taxonomies]
        F[Fields: meta + itinerary]
        B[Booking: Service, Validator,<br/>PriceCalculator, Status, Availability]
        API[REST API controllers]
        AD[Admin: bookings + settings]
        N[Notifications Mailer]
        PM[Payments: interface + webhook]
        D[Database: Schema + Repositories]
    end
    B --> D
    API --> B
    AD --> B
    B --> N
    PM --> B
```

### Theme / plugin separation

```mermaid
flowchart LR
    subgraph Theme[travel-starter — presentation]
        TPL[PHP templates + parts]
        CSS[Design system CSS]
        GUT[theme.json + patterns]
    end
    subgraph Core[tourism-core — logic & data]
        CPT[CPTs + meta contract]
        SC[Shortcodes]
        BK[Booking engine]
    end
    TPL -->|reads documented meta keys,<br/>calls guarded public functions| CPT
    TPL -->|do_shortcode| SC
    TPL -->|booking form| BK
    CSS -->|styles ts- classes emitted by both| SC
```

The theme can be replaced without losing any tourism data or bookings: all
data lives in the plugin's CPTs, meta keys, and custom tables.

### Booking workflow (inquiry MVP)

```mermaid
sequenceDiagram
    participant V as Visitor
    participant F as Booking form (admin-post)
    participant S as BookingService
    participant DB as MariaDB
    participant M as Mailer
    V->>F: POST (nonce + token + honeypot)
    F->>S: create_booking(input)
    S->>S: validate, resolve tour + mode
    S->>DB: idempotency lookup (unique token)
    S->>DB: upsert customer
    S->>S: server-side price calculation
    S->>DB: INSERT booking (status=pending)
    S->>M: admin notice + customer receipt
    S-->>V: redirect with reference TB-YYYYMMDD-XXXXXX
    Note over V,M: Admin later confirms/rejects in wp-admin;<br/>customer is emailed on each status change.
```

Instant mode adds a transaction: `SELECT SUM(travelers) … FOR UPDATE` on the
`(tour_id, travel_date)` index, capacity check, then insert — preventing
overselling under concurrency. With a configured payment provider the booking
is created as `pending_payment` and only a **signature-verified webhook**
confirms it.

### Database relationships

```mermaid
erDiagram
    wp_posts ||--o{ wp_postmeta : "tour/destination meta"
    wp_posts ||--o{ wp_tour_bookings : "tour_id"
    wp_tour_customers ||--o{ wp_tour_bookings : "customer_id"
    wp_tour_bookings ||--o{ wp_tour_payments : "booking_id"
    wp_tour_bookings {
        bigint id PK
        varchar booking_reference UK
        varchar idempotency_key UK
        date travel_date
        decimal total_price
        varchar booking_status
    }
    wp_tour_customers {
        bigint id PK
        varchar email UK
        varchar full_name
    }
    wp_tour_payments {
        bigint id PK
        varchar provider
        varchar transaction_reference
        varchar payment_status
    }
```

### Docker Compose (development)

```mermaid
flowchart LR
    Host[localhost ports] -->|127.0.0.1:8080| WP[wordpress:php8.2-apache]
    Host -->|127.0.0.1:8081 optional| PMA[phpMyAdmin]
    Host -->|127.0.0.1:8025| MP[Mailpit UI]
    WP --> DB[(mariadb:11.4<br/>no published port)]
    PMA --> DB
    WP -->|SMTP dev mu-plugin| MP
    CLI[wpcli profile:tools] --> DB
    WP --- VOL1[(wp_data volume)]
    DB --- VOL2[(db_data volume)]
    REPO[repo bind mounts:<br/>theme + plugin + dev-mail] --> WP
```

### Production (multi-client VPS)

```mermaid
flowchart TB
    INET[Internet :443] --> NGX[Nginx reverse proxy + Let's Encrypt]
    subgraph VPS[Shared Linux VPS]
        NGX --> WPA[Client A WordPress<br/>mem 512m / 1 cpu]
        NGX --> WPB[Client B WordPress]
        WPA --> DBA[(Client A MariaDB)]
        WPB --> DBB[(Client B MariaDB)]
        WPA --- VA[(A volumes)]
        WPB --- VB[(B volumes)]
    end
    BK[Cron backup.sh per client] --> DBA
    BK --> DBB
```

Each client: independent install, credentials, volumes, backups. **No
Multisite.** Move a client to a dedicated VPS/managed DB when traffic,
compliance, or resource contention demands it.

### CI/CD pipeline

```mermaid
flowchart LR
    PR[Push / PR] --> L[php -l all files]
    L --> C[composer install]
    C --> S[PHPCS WordPress-Extra]
    S --> ST[PHPStan level 4 + WP stubs]
    ST --> U[PHPUnit unit tests]
    PR --> J[node --check JS]
    PR --> D[docker compose config -q]
    U --> OK[Green build]
    J --> OK
    D --> OK
```

Deployment is intentionally **pull-based** (documented runbook below) rather
than auto-push to production: small client sites benefit more from controlled,
backed-up releases than from continuous deployment.

---

## 3. Technology Stack

| Technology | What / why | Role | Required? |
|---|---|---|---|
| WordPress 6.x | Mature CMS, Gutenberg, REST, huge ecosystem | Application layer | Yes |
| PHP 8.2 | Supported, typed, enums for the status machine | Plugin/theme runtime | Yes |
| MariaDB 11.4 LTS | Free, InnoDB transactions/row locks for capacity | Content + transactional storage | Yes |
| Docker Engine + Compose | Reproducible dev/prod, zero-cost | Infrastructure | Yes |
| Official `wordpress` images | Maintained, Apache+PHP bundled | App containers | Yes |
| WP-CLI (`wordpress:cli`) | Scriptable install/seed/tests | Automation | Yes (dev) |
| Mailpit | Captures dev email safely | Dev SMTP | Dev only |
| phpMyAdmin | DB inspection | Dev tool | Optional (`tools` profile) |
| Composer | Dev tooling only (PHPUnit/PHPCS/PHPStan); runtime uses a tiny PSR-4 autoloader | Quality | Dev only |
| PHPUnit 10 / PHPCS+WPCS 3 / PHPStan 1 | Free, maintained quality gates | CI | Dev only |
| Nginx + Certbot | Reverse proxy, TLS for multi-client VPS | Production edge | Production |
| GitHub Actions | Free CI for public/private repos | CI | Yes |
| Vanilla JS | Nav, quote preview, submit guard — no framework needed | UX | Yes |
| React | **Not used** — no custom blocks yet | — | No |
| Kubernetes | **Not used** — no operational need at this scale | Future option | No |

---

## 4. Repository Structure

| Path | Purpose |
|---|---|
| `docker-compose.yml` | Dev stack: WordPress, MariaDB, Mailpit, optional wpcli/phpMyAdmin. DB has **no published port**. |
| `.env.example` | Placeholder config; copy to `.env` (gitignored). |
| `Makefile` | Shortcuts: `up`, `setup`, `seed`, `smoke`, `test`, `lint`, `backup`. |
| `plugins/tourism-core/tourism-core.php` | Bootstrap: constants, autoloader, activation hooks. |
| `includes/Core/` | Plugin orchestrator, settings store, rate limiter. |
| `includes/PostTypes/`, `Taxonomies/` | CPT/taxonomy registration (also run on activation for rewrite flush). |
| `includes/Fields/` | `register_meta` definitions, admin meta boxes, pure itinerary parser. |
| `includes/Database/` | `dbDelta` schema + versioned upgrades; prepared-SQL repositories. |
| `includes/Booking/` | Pure logic (status enum, calculator, validator, availability, references) + WP service/controller. |
| `includes/Customers/` | Customer upsert service (dedicated table, not wp_users). |
| `includes/Notifications/` | Escaped HTML email via `wp_mail`. |
| `includes/Payments/` | Provider interface, registry, idempotent verified webhook endpoint. |
| `includes/API/` | REST controllers + shared `TourQuery`. |
| `includes/Admin/` | Settings page, bookings list table + detail workflow. |
| `includes/Frontend/` | Shortcodes, booking/contact forms, archive filters, JSON-LD, asset loader. |
| `public/`, `admin/` | Minimal functional plugin CSS/JS (theme owns visual design). |
| `tests/Unit/` | Pure-PHP unit tests (no WordPress needed). |
| `themes/travel-starter/` | Hybrid classic theme: PHP templates, `theme.json`, patterns, design system. |
| `infrastructure/scripts/` | setup, idempotent demo seed, integration smoke test, backup, guarded restore. |
| `infrastructure/deployment/` | Per-client production Compose template. |
| `infrastructure/nginx/` | TLS reverse-proxy vhost template with security headers. |
| `.github/workflows/ci.yml` | Lint → standards → static analysis → tests → compose validation. |

---

## 5. Installation Guide (clean Linux machine)

**Prerequisites (root/sudo once):** Docker Engine + Compose plugin per the
official Docker docs for your distro. Then, as an ordinary user:

```bash
# 1. Verify (no root needed if your user is in the docker group)
docker --version && docker compose version

# 2. Clone
git clone <your-repo-url> tourism-platform && cd tourism-platform

# 3. Configure — CHANGE ALL PASSWORDS
cp .env.example .env
$EDITOR .env

# 4. Start
docker compose up -d          # or: make up
docker compose ps             # wait for healthy

# 5. Install WordPress + activate theme/plugin + demo content (idempotent)
bash infrastructure/scripts/setup.sh    # or: make setup

# 6. Open
#    Site:       http://localhost:8080
#    Admin:      http://localhost:8080/wp-admin  (credentials from .env)
#    Mailpit:    http://localhost:8025  (all dev emails land here)

# 7. Optional DB tool
docker compose --profile tools up -d phpmyadmin   # http://localhost:8081

# 8. WP-CLI examples
docker compose run --rm wpcli wp plugin list
docker compose run --rm wpcli wp post list --post_type=tour
docker compose run --rm wpcli wp eval-file /scripts/smoke-test.php
```

Manual activation (if you skipped setup): `wp theme activate travel-starter`,
`wp plugin activate tourism-core`, `wp rewrite structure '/%postname%/' --hard`.

---

## 6. Configuration Reference

| Variable | Purpose | Example | Required | Safe to change |
|---|---|---|---|---|
| `COMPOSE_PROJECT_NAME` | Container/volume namespace | `tourism-platform` | No | Before first `up` only (renames volumes) |
| `DB_NAME` / `DB_USER` | App database identity | `wordpress` | Yes | Before first install |
| `DB_PASSWORD` | App DB password | `change-me-…` | Yes | Anytime (update both services) |
| `DB_ROOT_PASSWORD` | Root DB password (backups) | `change-me-…` | Yes | Anytime with DB restart |
| `DB_PREFIX` | WP table prefix | `wp_` | No | Before install only |
| `WP_PORT` / `PMA_PORT` / `MAILPIT_PORT` | Localhost-bound ports | `8080/8081/8025` | No | Anytime |
| `WP_DEBUG` | WP debug logging | `true` | No | `false` in production |
| `WP_SITE_URL` | Install URL (setup script) | `http://localhost:8080` | For setup | Via `wp search-replace` later |
| `WP_SITE_TITLE` | Site title | `Nomad Trails Travel` | For setup | Anytime in admin |
| `WP_ADMIN_USER/PASSWORD/EMAIL` | First admin (setup only) | placeholders | For setup | Rotate password after install |

Plugin settings (admin → Settings → Tourism Core): company name, notification
email, currency, booking enable/mode, hotels module, payment provider,
uninstall-data flag. Theme branding: Customizer (logo, contact, WhatsApp,
socials) + `theme.json` palette.

---

## 7. Database Documentation

Engine: **MariaDB 11.4 (InnoDB)**. Content entities (tours, destinations, …)
are CPTs in `wp_posts`/`wp_postmeta`. **Transactional data uses custom tables**
— never postmeta — for indexing, constraints, and volume.

| Table | Purpose | Key columns / constraints |
|---|---|---|
| `wp_tour_customers` | Minimal customer records (email, name, phone). Dedicated table, **not** wp_users: buyers are not site accounts. | `UNIQUE(email)` |
| `wp_tour_bookings` | One row per booking/request. UTC timestamps. | `UNIQUE(booking_reference)`, `UNIQUE(idempotency_key)`, `KEY(tour_id,travel_date)`, `KEY(booking_status)`, `KEY(created_at)` |
| `wp_tour_payments` | Provider transactions per booking. | `UNIQUE(provider,transaction_reference)` (webhook idempotency), `KEY(booking_id)` |

Relationships are **logical FKs + indexes** (dbDelta/WP convention does not
manage FK constraints; repositories enforce integrity). ER diagram: §2.

**Schema install/upgrade:** `Schema::install()` on activation via `dbDelta`;
`Schema::maybe_upgrade()` on `admin_init` compares
`tourism_core_db_version` and runs sequential migrations. All dynamic SQL uses
`$wpdb->prepare()`; money is `DECIMAL(12,2)` rounded server-side.

**Tour meta contract (public, theme-readable):** `_tour_duration_days`,
`_tour_duration_nights`, `_tour_price_mode`, `_tour_base_price`,
`_tour_group_price`, `_tour_group_size`, `_tour_price_from` (derived display
price), `_tour_capacity`, `_tour_booking_mode`, `_tour_destination_id`,
`_tour_gallery_ids`, `_tour_itinerary`, `_tour_included`, `_tour_excluded`,
`_tour_featured`; plus destination/testimonial/hotel keys.

**Backup/restore:** `make backup` → `./backups/<project>/<ts>/db.sql.gz` +
`uploads.tar.gz` (consistent `--single-transaction` dump, no downtime).
Restore: `bash infrastructure/scripts/restore.sh <dir> [new-url]` — requires
typing `RESTORE`; optionally rewrites URLs via `wp search-replace`.

---

## 8. Theme Documentation

**Architecture:** hybrid classic theme. PHP template hierarchy
(`front-page.php`, `archive-tour.php`, `single-tour.php`,
`archive-destination.php`, `single-destination.php`, blog templates,
`page-templates/page-contact.php`) + reusable `parts/` cards. Gutenberg is the
editor: `theme.json` supplies palette/typography/spacing, `editor.css` styles
the editor, and three patterns (Hero, CTA band, Featured tours) are registered.
*Decision:* block `.html` templates were rejected because tour pages render
dynamic meta; PHP templates do this natively without custom React blocks.

**Design system:** ink `#16232E`, deep teal `#0F6E6B`, warm sand `#E8A13D`,
mist `#F4F1EA`; serif display + system sans body; 5-step spacing scale;
pill buttons (primary/accent/ghost); card grid `auto-fill minmax(290px,1fr)`;
breakpoints 960/720px; `:focus-visible` rings, skip link, ARIA nav toggle,
`prefers-reduced-motion`. Demo imagery uses original CSS-gradient placeholders
and one original SVG — replace with licensed photos per client.

**Branding per client:** Customizer (logo, contact, WhatsApp, socials, footer)
+ palette overrides in a child theme's `theme.json` — no core forks.

**Add a template:** create `single-{cpt}.php` or a `page-templates/*.php` with
a `Template Name` header. **Add assets:** drop into `assets/`, enqueue in
`inc/enqueue.php` (filemtime cache-busting, `defer` strategy).

---

## 9. Plugin Documentation

Modules boot from `Core\Plugin::boot()`; each class registers its own hooks.
Namespaced PSR-4 (`TourismCore\`), zero runtime Composer dependency.

**Extending — payment provider example (documentation only, not shipped):**

```php
add_filter( 'tourism_core_payment_providers', function ( $providers ) {
    $providers[] = new MyPaymobProvider( /* secrets from getenv(), never Git */ );
    return $providers;
} );
// Implement PaymentProviderInterface: slug, label, create_checkout (hosted),
// verify_signature (HMAC), parse_event. Then select it in Settings.
```

**Hooks available:** actions `tourism_core_booking_created`,
`tourism_core_booking_status_changed`, `tourism_core_payment_processed`;
filter `tourism_core_payment_providers`.

**Booking engine:** pure classes (unit-tested) + `BookingService` orchestrating
validation → idempotency → customer upsert → server pricing → insert
(transactional capacity check for instant) → notifications. Duplicate
submissions are deduplicated by a DB `UNIQUE(idempotency_key)` seeded from a
per-render form token — works without JavaScript.

---

## 10. Booking Workflow

**Statuses:** `pending → {confirmed, pending_payment, rejected, cancelled}`;
`pending_payment → {confirmed, cancelled}`; `confirmed → {completed,
cancelled}`; `cancelled/completed/rejected` terminal. Illegal transitions
return errors (admin notice / REST 409).

- **Inquiry (default):** request stored `pending`; price is a server-computed
  *estimate*; admin confirms manually; customer emailed at each change.
  Pending inquiries do **not** consume capacity.
- **Instant:** capacity validated inside a transaction (`SUM … FOR UPDATE` on
  the composite index). Without a payment provider, a capacity-validated
  booking is auto-`confirmed` (pay-on-arrival model — explicitly documented,
  never faked). With a provider: `pending_payment` + hosted checkout; only a
  signature-verified, amount-checked webhook confirms.
- **Payments:** `pending → paid|failed|refunded`; replays are idempotent;
  amount mismatch rejects; refunds cancel where the state machine allows.
- **Errors:** validation 400, disabled 403, not-found 404, capacity 409,
  rate-limit 429, DB 500, provider-init 502. Mail failures are logged, never
  silently swallowed, and never lose the booking.

---

## 11. API Documentation (all implemented)

Base: `/wp-json/tourism-core/v1`. Public writes require `X-WP-Nonce`
(`wp_rest`) + rate limits; the no-JS form path uses `admin-post.php` nonces.

| Method | Route | Purpose | Auth |
|---|---|---|---|
| GET | `/tours` | List/filter tours | Public |
| GET | `/tours/{id}` | Tour detail incl. itinerary/gallery | Public |
| POST | `/bookings` | Create inquiry/instant booking | REST nonce |
| POST | `/bookings/quote` | Server-side price preview | REST nonce |
| GET | `/bookings/lookup` | Status by reference **+ matching email** | Public, rate-limited |
| POST | `/payments/webhook/{provider}` | Provider callback | HMAC signature |

```bash
# List
curl "http://localhost:8080/wp-json/tourism-core/v1/tours?category=cultural&max_price=5000"
# → {"items":[{"id":..,"title":..,"price_from":4500,"currency":"EGP",...}],"total":2,"pages":1}

# Quote (nonce from a rendered page for anonymous sessions)
curl -X POST http://localhost:8080/wp-json/tourism-core/v1/bookings/quote \
  -H "Content-Type: application/json" -H "X-WP-Nonce: <nonce>" \
  -d '{"tour_id":12,"travelers_count":3,"travel_date":"2026-08-15"}'
# → {"total":13500,"mode":"per_person","units":3,"currency":"EGP","formatted":"E£13,500"}

# Booking
curl -X POST .../bookings -H "X-WP-Nonce: <nonce>" -H "Content-Type: application/json" \
  -d '{"tour_id":12,"travel_date":"2026-08-15","travelers_count":2,
       "customer_name":"Sara Ahmed","customer_email":"sara@example.com",
       "submission_token":"<32-64 hex>","company_website":""}'
# 201 → {"reference":"TB-20260701-A1B2C3","status":"pending","total":9000,...}
# Errors: 400 validation · 403 disabled/nonce · 404 tour · 409 capacity_full · 429 rate_limited
```

`/bookings/lookup?reference=TB-…&email=…` returns status only when both match
(generic 404 otherwise — no enumeration). Webhook responses: 200 (incl.
duplicates), 400 unknown provider/payload/amount mismatch, 403 bad signature,
404 unknown transaction.

---

## 12. DevOps Documentation

**Dev services:** `wordpress` (Apache+PHP, healthchecked, localhost:8080),
`db` (MariaDB, internal-only, healthchecked), `mailpit` (SMTP sink + UI),
`wpcli`/`phpmyadmin` under the `tools` profile. Volumes `wp_data`, `db_data`
persist everything; theme/plugin are bind mounts for live editing. Logs:
`docker compose logs -f wordpress`. Update images: `docker compose pull &&
docker compose up -d` (data survives; take a backup first). The `dev-mail.php`
mu-plugin is **dev-only** — never deploy it.

**Production runbook (per client):**
1. Provision VPS; install Docker; create external network `proxy`.
2. `/srv/proxy`: Nginx + Certbot; copy `client.conf.template`, substitute domain
   and container name, `certbot --nginx -d <domain>`.
3. `/srv/clients/<client>/`: copy repo theme/plugin + client Compose template +
   unique `.env`; `docker compose up -d`; run setup with the real URL.
4. Cron `backup.sh` per client; copy `./backups` off-server (rclone/restic to
   any storage). **Test restores quarterly.**
5. SMTP: configure a real mail plugin/service (e.g., free tier SMTP) — required
   for deliverability; Mailpit is dev-only.
6. Resource limits are set per container; monitor with `docker stats`,
   Uptime Kuma (free, self-hosted) or any HTTP probe on `/`.

**When to graduate:** dedicated VPS at sustained CPU/RAM contention or client
isolation requirements; managed DB when you need PITR/HA; object storage
(S3-compatible) when media outgrows the disk or you need multi-node.

**Kubernetes (only with real need):** what changes — uploads → RWX PVC or
object storage + offload plugin; MariaDB → operator or managed DB; `.env` →
Secrets; Nginx vhosts → Ingress + cert-manager; wp-cron → CronJob; HPA only
after shared media/stateless sessions are solved; monitoring → Prometheus.
Compose remains the default until scale justifies the operational cost.

---

## 13. Testing

```bash
# Unit tests + static analysis + standards (host PHP 8.2 + Composer,
# or: docker run --rm -v "$PWD/plugins/tourism-core:/app" -w /app composer:2 install)
cd plugins/tourism-core
composer install
composer test      # PHPUnit: 6 test classes, ~30 assertions — expect OK
composer phpcs     # WordPress-Extra — expect 0 errors
composer phpstan   # level 4 with WP stubs — expect no errors

# Integration smoke test (real WordPress + DB, cleans up after itself)
docker compose run --rm wpcli wp eval-file /scripts/smoke-test.php
# Expect: PASS lines for tables, CPTs, instant booking, pricing, idempotency,
# capacity 409, status machine, validation → "All smoke checks passed."

# Repo-wide syntax
find themes plugins infrastructure -name '*.php' -not -path '*/vendor/*' -print0 | xargs -0 -n1 php -l
```

CI runs all of the above on every push/PR.

---

## 14. Troubleshooting

| Symptom | Fix |
|---|---|
| `permission denied` on Docker socket | Add user to `docker` group (root), re-login; or use rootless Docker |
| Port 8080/8081 in use | Change `WP_PORT`/`PMA_PORT` in `.env`, `docker compose up -d` |
| "Error establishing a database connection" | `.env` passwords must match on both services; check `docker compose logs db`; wait for healthcheck |
| Setup says already installed | Intentional — it never overwrites. Manage via wp-admin/wp-cli |
| Plugin activation fatal | Verify PHP 8.2 (`docker compose exec wordpress php -v`); check `wp-content/debug.log` |
| 404 on `/tours/` | `wp rewrite structure '/%postname%/' --hard` (setup does this) |
| Uploads fail / permission errors | `docker compose exec wordpress chown -R www-data:www-data wp-content/uploads` |
| Data vanished after `down` | `down` keeps volumes; only `down -v` deletes them — never use `-v` casually |
| Migration didn't run | Check `wp option get tourism_core_db_version`; `admin_init` triggers upgrades — visit wp-admin |
| Emails not arriving (dev) | Open Mailpit :8025; confirm `MAIL_HOST` env on the WordPress container |
| Booking form shows token error | Page cached with stale token — exclude tour pages from page caching |

---

## 15. Production Readiness Checklist

- [ ] Unique strong secrets per client; `.env` never committed; admin password rotated
- [ ] `WP_DEBUG=false`, `DISALLOW_FILE_EDIT=true`, `FORCE_SSL_ADMIN=true`
- [ ] TLS via Certbot; HSTS + security headers (nginx template); HTTP→HTTPS redirect
- [ ] DB port never published; containers resource-limited; images pinned to exact versions
- [ ] Automated nightly backups **off-server**; a restore has been rehearsed
- [ ] Real SMTP configured; booking emails verified end-to-end
- [ ] DNS correct; `wp search-replace` done if URL changed
- [ ] Page caching + object cache evaluated; images optimized/licensed
- [ ] SEO plugin installed (recommend **The SEO Framework** or **Yoast free** — both maintained; theme already outputs semantic HTML, canonicals, breadcrumbs, TouristTrip JSON-LD)
- [ ] Payment provider module installed, credentials via env, **sandbox-tested webhook** before enabling
- [ ] Uptime monitoring + log review routine; wp-cron reviewed for traffic level
- [ ] Uninstall-data flag left **off** unless intentionally purging

---

## 16. Future Roadmap

1. **Payment modules** — Paymob (Egypt) first, then Stripe where available:
   implement `PaymentProviderInterface`, sandbox-test signatures/webhooks.
2. **Departure calendar** — per-date capacity rows and operating-day rules.
3. **Custom Gutenberg blocks** (React justified then) for tour cards/filters.
4. **Multi-language** (Polylang/TranslatePress free tiers) and **multi-currency**.
5. **Object storage** for media; **Kubernetes** only when scale demands (§12).
6. **External integrations** — channel managers, CRM export, e-invoicing.

**Unavoidable production costs:** domain, VPS, business email/SMTP, payment
provider fees, licensed photography. Everything in this repository is free
and open-source.
