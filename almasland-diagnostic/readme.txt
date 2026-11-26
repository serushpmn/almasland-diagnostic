=== Almasland Performance & Security Diagnostic ===
Contributors: almasland
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Measures real request cost, database structure, and server facts without invented metrics.

== Description ==

Almasland Performance & Security Diagnostic records sampled WordPress requests, reads database structure, and turns those measurements into findings.

It does not display placeholder charts. If a metric cannot be read, the screen says "Not available" and why.

Normal monitoring does not enable SAVEQUERIES. Advanced query attribution is off until an administrator turns it on. The plugin does not delete data, add indexes, or block IP addresses.

PHP 7.4 is supported and is end of life. Upgrade the host when you can.

== Installation ==

1. Upload the `almasland-diagnostic` folder to `/wp-content/plugins/`.
2. Activate the plugin.
3. Open Diagnostics and run a read-only scan.

== Frequently Asked Questions ==

= Does it slow the store down? =

About 1 in 20 requests writes one history row. Query stack traces run only while advanced profiling is on, and only on a smaller sample.

= Will uninstall delete the history? =

No, unless you checked that option in Settings before deleting the plugin.

== Changelog ==

= 0.1.0 =
* Initial diagnostic release: sampled requests, database scan, scores, and exports. Security log monitoring is not included.
