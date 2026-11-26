# Hosting and server access

WordPress can diagnose only what PHP is allowed to see. The items below are outside that boundary. The plugin reports them as Not available instead of substituting a number.

| Need | What the host has to expose | What this version does |
| --- | --- | --- |
| Account disk quota | A quota API or a mount that `disk_free_space()` actually reflects | Shows filesystem free space when PHP returns it, and says it may be the whole disk rather than the quota |
| CPU load | `/proc/loadavg` readable by PHP | Reads that file only. No shell command |
| System memory | `/proc/meminfo` readable by PHP | Reads that file only |
| Disk I/O | A host metric endpoint or agent | Not available. No shell command |
| PHP-FPM workers | The FPM status page, protected and not public | Not requested. Calling it from PHP can become an unintended server-side request |
| OPcache status | `opcache_get_status()` enabled | Used when the function returns an array. Script lists are not requested |
| MySQL status | Permission to `SHOW GLOBAL STATUS` and `SHOW GLOBAL VARIABLES` | A fixed list of counters. The process list is not read |
| Full query log from bootstrap | `define( 'SAVEQUERIES', true );` in `wp-config.php` before WordPress loads | The plugin will not write to `wp-config.php`. Advanced profiling only sees queries after it loads |
| MySQL slow query log | The server slow log | Not read. Raw SQL is not stored, so `EXPLAIN` is not run later |
| Apache or Nginx access log | A path the PHP user may read, or an export | Not implemented. No arbitrary file reader |
| PHP error log and PHP-FPM log | Same as access logs | Not implemented |
| cPanel log download | An export the administrator uploads later | Not implemented |
| Blocking an IP | Firewall, ModSecurity, or the host’s WAF | Not performed. This version does not recommend a block from live traffic because it does not collect traffic |
| Redis or Memcached health | The cache service itself | The plugin does not connect. It reports whether WordPress says an external object cache is active |

Trusted proxies are not configurable yet. Forwarded headers such as `X-Forwarded-For` and `CF-Connecting-IP` are ignored. When IP collection is added, `REMOTE_ADDR` remains the default until an administrator names the proxy hops that may be trusted.

A hosting report from **Diagnostic Reports** is safe to forward. It does not include the database password, the PageSpeed key, cookies, or raw SQL.
