# Limitations

These are limits of this release, not temporary blanks in the interface.

- Security monitoring, IP risk scores, login-attack history, and access-log import are not built. The security score is Not available on purpose.
- Email and admin alerts for ongoing incidents are not built.
- Hook and callback timing is not measured. There is no per-plugin CPU time.
- Query attribution exists only for requests that had a query log. It names the caller of `$wpdb`. Advanced profiling misses queries that ran before this plugin loaded.
- `SAVEQUERIES` is never defined for every request by this plugin, and it is never written into `wp-config.php`.
- `EXPLAIN` and `EXPLAIN ANALYZE` are not run. Raw SQL is not kept, so a redacted statement cannot be executed again.
- Orphaned post meta is not counted. That join is too expensive to run automatically, and the plugin does not delete meta.
- Exact `COUNT(*)` and `GROUP BY` are skipped when a table is large or the scan time budget between queries runs out. One `information_schema` query can still run longer than that budget; PHP cannot cancel it after it has been sent.
- InnoDB sizes and row counts from `information_schema` are what the server reports. Row counts are estimates.
- Autoloaded size is the sum of values WordPress actually loaded, not a guess from the autoload column alone.
- Loopback time is a server-to-server HTML fetch. Browser paint metrics come only from a manual PageSpeed run.
- PageSpeed is not called on a schedule.
- The plugin does not read arbitrary files, upload logs, or open a public REST route.
- Multisite is per site. There is no network rollup. Uninstall on a network processes up to 500 sites.
- History retention is time-based plus a 50,000-row cap. Cleanup runs on the daily maintenance event, in batches.
- The test file `tests/run.php` covers the scoring and parsing rules. It does not boot WordPress, WooCommerce, or MySQL. Those checks still have to be done on a site.

## Overhead

Default monitoring adds:

- one autoloaded option of a few hundred bytes, already loaded with the other autoloaded options
- one `is_file()` check for the advanced-profiling marker
- HTTP timing hooks that keep host totals in memory and discard them when the request is not sampled
- one insert on about 1 in 20 requests

The insert is excluded from the stored duration. Its own cost is stored as `collector_ms`. Advanced profiling is extra, and only on the requests it selects. Profiled durations are not used for the latency score.

No design figure above is a benchmark from Almasland.com. Use the collector overhead shown in the dashboard for the live site.
