# Architecture and implementation plan

Almasland Performance & Security Diagnostic is a modular WordPress plugin. It measures what PHP and WordPress can actually see, stores bounded history, and turns those measurements into findings. It does not invent metrics, and it does not treat a correlation as a proven cause.

## Environment this workspace could verify

| Check | Result |
| --- | --- |
| Project tree before implementation | Empty directory. No existing plugin, theme, or WordPress install. |
| Local PHP | `php` is not on `PATH` and no `php.exe` was found in standard install locations. |
| WordPress, MySQL/MariaDB, WooCommerce, active theme, installed plugins | Not available. This directory is not a WordPress site. |
| Target compatibility | WordPress 5.8+, PHP 7.4+, WooCommerce 6+ when WooCommerce is present. Tested-up-to headers track current 6.8 / WooCommerce 9.4 expectations and must be re-checked on Almasland.com. |

PHP 7.4 is end of life (security support ended 28 November 2022). The plugin runs on 7.4 so it can be installed on the current site, and the dashboard says so when that is the runtime it observes. The code avoids PHP 8-only syntax (`union types`, `match`, `mixed`, `str_contains`, constructor promotion, named arguments) so a later move to PHP 8.2+ does not require an architectural rewrite.

Nothing in this plugin modifies WordPress core, themes, or other plugins.

## What standard WordPress APIs can support

These are collected from inside PHP without host log files:

- Request start via `$_SERVER['REQUEST_TIME_FLOAT']`, peak memory, `memory_limit`, query count from `$wpdb->num_queries`.
- Query **time** and caller stacks only when `SAVEQUERIES` is already on, or when an administrator turns on advanced profiling for a sampled fraction of requests.
- External HTTP timing through `pre_http_request` and `http_api_debug`. URLs are reduced to host and path before storage.
- Autoloaded option payload via `wp_load_alloptions()`.
- Table sizes and engines via `information_schema` when the database user can read it.
- Stock index presence via `information_schema.STATISTICS`.
- WooCommerce version, HPOS state (`OrderUtil::custom_orders_table_usage_is_enabled()`), and known WooCommerce / Action Scheduler table sizes.
- WP-Cron contents via `_get_cron_array()`, plus callback files from hook registrations already loaded in the admin request.
- Object cache, OPcache, extension, and ini facts.
- A same-host loopback fetch that does **not** open `wp-cron.php` (that endpoint would run scheduled jobs).
- Optional PageSpeed Insights lab data when an administrator supplies an API key and starts a test. Browser paint metrics are not calculated in PHP.

## What PHP cannot honestly claim

| Need | Why it is conditional |
| --- | --- |
| CPU, system RAM, disk I/O, PHP-FPM pool status | No portable PHP API. `/proc/loadavg` and `/proc/meminfo` are read only when the operating system allows it. |
| Account disk quota | `disk_free_space()` reports a filesystem, which may be the whole disk rather than the hosting quota. |
| Apache, Nginx, PHP-FPM, or cPanel access logs | Not exposed to WordPress. A log importer is intentionally not active in this release. |
| Full bootstrap query log | Plugins load after WordPress has already queried the database. Only `SAVEQUERIES` in `wp-config.php`, defined before WordPress boots, captures those early queries. This plugin will not edit `wp-config.php`. |
| Exact per-plugin CPU time | Caller attribution identifies who called `$wpdb`. It is not CPU profiling. |
| Browser LCP, FCP, CLS, TBT | Require a browser or a lab API such as PageSpeed Insights. |
| Confirmed malicious IPs | Require request history this release does not record. Request counts alone are not an attack signal. |
| MySQL `EXPLAIN ANALYZE` | Too expensive for automatic production use. Raw SQL is not stored, so the plugin also does not run `EXPLAIN` later on a redacted statement. |

## Operating modes

**Normal mode (default).** One small autoloaded option. About 1 in 20 requests (configurable) writes a single history row at shutdown: duration, query count, peak memory, HTTP totals, request type. Heartbeats are skipped. `SAVEQUERIES` is not defined by the plugin. One `is_file()` check looks for the advanced-profiling marker and does nothing when that file is absent.

**Advanced profiling (off until an administrator enables it and confirms the warning).** A marker file allows the decision before other plugins load, which is the only point at which this plugin can define `SAVEQUERIES` for later queries. At most 1 in 20 requests is selected (default 1 in 100). On a selected request the plugin:

- defines `SAVEQUERIES` only if the constant is not already defined
- adds a file-level component onto the query log with `debug_backtrace`, capped at 400 queries
- always stores that request, and marks it `profiled` so its timing is **not** mixed into the latency score (the backtrace has a cost)

If `wp-config.php` already defines `SAVEQUERIES`, sampled requests can sum query time and use WordPress caller strings without this plugin defining the constant.

**Admin scans.** Database, index, revision, and Action Scheduler queries run only from the diagnostic screen, with a time budget between queries and size guards that skip exact `COUNT(*)` / `GROUP BY` / `ORDER BY LENGTH()` work on large tables.

## Request lifecycle

```text
plugin file loads
  -> if advanced marker exists, maybe define SAVEQUERIES and attach query capture
plugins_loaded
  -> register admin, maintenance cron, and (when monitoring is on) shutdown collector
shutdown, and only if this request is sampled or profiled
  -> read duration, memory, and query count BEFORE any diagnostic write
  -> summarize logs already in memory
  -> insert one history row
  -> that insert is not included in the stored duration or query count
```

Rows for this plugin's own screens and `admin-post.php` actions are stored with `is_self = 1` and excluded from scores.

## Module map

| Module | Responsibility |
| --- | --- |
| `Core` | Bootstrap, activation, capabilities, settings, early-load flags, rate limits. |
| `Storage` | Custom tables, dbDelta upgrades, repositories, retention. |
| `Performance` | Sampling, HTTP timing, query capture, caller attribution, aggregation. |
| `Database` | Read-only schema and WordPress/WooCommerce table interpretation. |
| `Server` | PHP, extension, cache, and optional OS / MySQL status probes. |
| `Cron` | Read-only WP-Cron inspection. Does not run or reschedule events. |
| `Speed` | Same-host loopback tests and optional PageSpeed lab calls. |
| `Recommendations` | Rules that emit findings only from supplied measurements. |
| `Reports` | Scores from finding deductions, scans, JSON/CSV/HTML export. |
| `Admin` | Capability-gated screens. No public diagnostic output. |
| `Monitoring` | Daily retention cleanup. |
| `Integrations` | WooCommerce presence, version, and HPOS state. |

### Score model

Each available category starts at 100. Findings carry a `score_impact` that is subtracted. Missing categories stay `null` and are labeled Not available; they are omitted from the overall score and the weights of the remaining categories are renormalized.

| Category | Weight when available |
| --- | --- |
| Performance | 35 |
| Database | 25 |
| Server | 25 |
| Security | 15 |

Security is always unavailable in this release because traffic is not collected. A score of 100 means "no deductions in the categories that were measured," not "the storefront is fast."

Performance uses non-profiled, non-self samples and prefers frontend samples (at least 5). Query-count deductions are reduced when measured query time is a small share of request time, and the finding says the database is not established as the main cause.

### Storage

Tables, all prefixed with the site's real `$wpdb->prefix`:

- `ald_requests` — sampled request facts and a bounded JSON summary
- `ald_findings` — open and resolved findings, with occurrence counts
- `ald_snapshots` — database scan payloads
- `ald_scores` — score history and the deductions that produced them
- `ald_speed_tests` — loopback and PageSpeed results

`ald_runtime` is a small autoloaded option so sampling does not add a query. `ald_settings` (API key, uninstall choice) is not autoloaded.

Retention defaults to 30 days (choices include 7, 30, 90, and a custom value up to 10 years). A hard cap also trims request history to the newest 50,000 rows. Cleanup is batched. Uninstall keeps tables and options unless the administrator checked **Delete diagnostic history when this plugin is deleted**.

Stored request data keeps a path, not a query string. SQL stored from a profile is redacted (quoted strings and numbers replaced) and truncated. PageSpeed keys, passwords, cookies, and payment fields are never written.

## Admin surface

Overview, Performance, Plugin Profiler, Database, Security & IP Monitor, Server Health, Cron & Background Tasks, Speed Tests, Diagnostic Reports, Settings.

Security & IP Monitor explains that it is not collecting. It does not show a score or sample attacks.

## Hardening

- Admin screens and `admin-post` actions require the `ald_capability` filter value, default `manage_options`, plus a nonce.
- Exports, scans, loopback tests, and PageSpeed calls are rate limited.
- Speed-test targets are built from the homepage, WooCommerce page permalinks, or a published product / product category. The URL scheme must be HTTP(S) and the host must match `home_url()`. Arbitrary URLs are rejected.
- Log upload and arbitrary file reads are not implemented.
- There is no public REST route in this release.
- Diagnostic SQL uses `$wpdb->prepare()`. Table names are the known prefix plus a fixed suffix, checked against `^[A-Za-z0-9_]+$` before a `DROP` on uninstall.
- The early-load flag file is JSON, size-capped, not executable PHP, so a partial write cannot fatal the site.

## Multisite

Tables and options are per site. Visiting the diagnostic screen on a site runs schema upgrade for that site. Network admin shows an explanation instead of an aggregated scan. New sites receive tables through `wp_initialize_site`.

## Delivery phases

### Phase 1 — implemented in this codebase

Architecture, bootstrap, activation and uninstall, admin navigation, environment probe, sampled request metrics, read-only database health, evidence-based scores, findings, history, retention, and exports.

Also implemented now because they are safe and use the same measurements:

- Query attribution when a query log exists, including gated advanced capture
- Read-only cron inspection
- Administrator-triggered same-host timing and optional PageSpeed lab tests
- WooCommerce HPOS detection and related table facts

### Phase 2 — remaining

Hook/callback timing (sampled, opt-in, budgeted). Per-request AJAX and REST breakdowns beyond the request-type tag already stored. Optional `EXPLAIN` is only worth adding if raw SQL is kept in a protected, short-lived store; this release deliberately does not keep raw SQL.

### Phase 3 — not implemented

IP risk scoring, login/XML-RPC abuse detection, and access-log import. These need a false-positive policy and a log-access story. They are not stubbed with fake alerts.

### Phase 4 — remaining

Alert mail with cooldown, scheduled trend digests, and a host metrics endpoint. PageSpeed's manual client is already present. Automatic external tests are intentionally absent.

### Phase 5 — remaining

Run the PHPUnit suite on a machine with PHP 7.4 and 8.2, and again inside WordPress with WooCommerce HPOS on and off. This workspace has no PHP binary, so the tests are written and not executed here.

## Database safety

The plugin's queries are `SELECT`, `SHOW` status/variables, and inserts into its own tables. It does not delete transients, change autoload flags, add indexes, optimize tables, or edit orders. Those remain administrator or host actions. The UI separates safe diagnostics, maintenance a person must choose, and work that needs the host.
