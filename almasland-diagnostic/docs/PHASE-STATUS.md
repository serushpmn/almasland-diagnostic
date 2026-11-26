# Phase status

Version 0.1.0. A feature is listed as done only where the class and, for the pure rules, a test exist.

## Done in this release

- Plugin bootstrap, activation, deactivation, and uninstall that keeps history unless the administrator opts in
- Per-site tables, retention, and a row cap
- Admin navigation for all ten sections
- Environment probe, including an explicit Not available state for CPU, RAM, disk I/O, and PHP-FPM
- Sampled request metrics and self-overhead timing
- Query attribution when a query log exists, with advanced profiling gated behind confirmation
- Read-only database and WooCommerce/HPOS inspection
- Read-only WP-Cron inspection that does not run events
- Manual same-host timing and optional PageSpeed lab calls
- Rule engine, deductions, scores, and HTML/JSON/CSV export
- `tests/run.php` for the pure rules

## Not done

- Phase 3 traffic and IP monitoring, including log import and trusted-proxy configuration
- Alert mail and cooldown
- Hook timing
- Scheduled external speed tests
- A WordPress-loaded PHPUnit run against WooCommerce with HPOS on and off

`tests/run.php` was written for PHP 7.4 and newer. This development machine did not have a `php` binary, so the file was not executed here. Run it on the server or any machine with PHP:

```text
php tests/run.php
```
