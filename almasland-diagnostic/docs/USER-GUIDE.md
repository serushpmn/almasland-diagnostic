# User guide

The screens show measurements, or they say **Not available** and why. A score of 100 means the measured categories had no deductions. It does not mean the shop is fast, and it ignores categories that were not measured. Security is always Not available in this version.

## Overview

The overall, performance, database, and server scores come from the last saved scan. Each deduction is listed. The sample window underneath is live: it is calculated from stored requests and is separate from the saved score.

Run a scan to refresh scores. Scans are limited to six an hour and cannot start twice within 30 seconds.

## Performance

Each stored row is one sampled request. Duration is the time from PHP’s request start until this plugin reads the clock, before it writes the sample. Collector overhead is the time spent preparing that write and is not added to the duration.

Query **count** is real whenever WordPress counted queries. Query **time** is Not available unless a query log existed for that request.

Profiled rows are marked and left out of the latency median, because recording call stacks slows the request.

## Plugin Profiler

A row here means “this file called `$wpdb`”, not “this plugin used this much CPU.”

- Share of query time is that component’s portion of the attributed database time in that request.
- If the share is high and the time is a few milliseconds, the finding says the queries are fast and does not call that plugin the cause of a slow page.
- If query time is under about 20% of a slow request, the finding says the database is not established as the main cause.

Advanced profiling is off until you check both boxes in Settings. It samples at most 1 in 20 requests (the default is 1 in 100). Queries that ran before the plugin loaded are missing from that log. To capture those as well, define `SAVEQUERIES` in `wp-config.php` before WordPress loads. The plugin will not edit that file. If the constant is already `false`, the plugin will not override it.

Turn advanced profiling off when the investigation is done.

## Database

The scan reads table sizes, engines, autoloaded option bytes, and, when the table is small enough, revision counts, transient counts, and Action Scheduler status counts. InnoDB row counts are estimates. InnoDB “free space” is not treated as fragmentation.

Nothing on this screen deletes data, changes autoload, adds an index, or optimizes a table. Those are maintenance steps for you, after a backup.

HPOS is reported as enabled, disabled, or unavailable. Unavailable means this WooCommerce version does not expose it. The plugin does not switch storage modes.

## Security & IP Monitor

There is no IP table and no security score. This version does not collect traffic. See [Hosting and server access](HOSTING.md).

## Server Health

PHP, extensions, OPcache, object cache, and the database version are read directly. CPU load and system memory appear only when `/proc/loadavg` or `/proc/meminfo` can be read. Disk I/O and PHP-FPM status are Not available: PHP does not expose them, and the plugin does not call a PHP-FPM status URL.

## Cron

The schedule is read only. Overdue means the timestamp is more than 15 minutes in the past. That can be low traffic, `DISABLE_WP_CRON` without a server cron, or a failed loopback. It is not proof the task itself is broken. The plugin never runs `wp-cron.php`, because that would execute due jobs.

## Speed tests

The loopback number is how long this server took to download one of its own HTML pages. It is not browser TTFB and it has no rendering metrics.

PageSpeed runs only when you start it and a key is saved. Laboratory numbers and field data are labeled separately. Tests are capped at five an hour. The key is not printed in full and is not included in exports.

Allowed targets are the homepage, WooCommerce’s own shop, cart, checkout, and account pages, a published product ID, or a product category ID. A pasted URL is rejected, including one that points at another host.

## Reports

HTML, JSON, and CSV exports are for you or the host. They repeat the measured findings and list what was not measured.

## Settings

- Sample rate: 1 in N requests. N of 1 records every request.
- Retention: 7, 30, 90, or a custom number of days. A cap of 50,000 request rows also applies.
- Uninstall checkbox: off keeps history.

Email alerts are not part of this version.
