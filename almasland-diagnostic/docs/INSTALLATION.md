# Installation

Copy the `almasland-diagnostic` folder to `wp-content/plugins/almasland-diagnostic`. In WordPress admin, open Plugins and activate **Almasland Performance & Security Diagnostic**.

Requirements:

- WordPress 5.8 or newer
- PHP 7.4 or newer
- MySQL or MariaDB, using the same database user WordPress already uses

PHP 7.4 can run the plugin. It is end of life and should not stay on a live store. The dashboard says so when it sees that version. WooCommerce is optional. When it is active, the plugin declares compatibility with High-Performance Order Storage and does not read or write orders.

Activation creates five tables with the site’s real table prefix and one small autoloaded option. It does not scan the database and it does not turn on `SAVEQUERIES`.

On a multisite network, open Diagnostics inside each site. Network admin does not run a combined scan. A new site gets its tables when the site is created.

Deactivating the plugin stops the daily cleanup job and keeps the history. Deleting the plugin also keeps the history unless **Delete diagnostic history when this plugin is deleted** was checked in Settings.

## After activation

1. Open **Diagnostics**.
2. Run a read-only scan when the store is not in the middle of a large import.
3. Leave sampled monitoring on, or turn it off in Settings.
4. Enable advanced profiling only for a short investigation, and turn it off afterward.

Normal monitoring stores about 1 in 20 requests: duration, query count, peak memory, and external HTTP totals. It does not store the query string, cookies, or the SQL text.

## What this directory is not

This workspace is not a WordPress install. Versions of WordPress, MySQL, and WooCommerce on Almasland.com have to be read on the server after the plugin is installed. The Server Health screen shows the values PHP can see.
