=== Webfydev BotSentry Security ===
Contributors: jsrasheduzzaman, webfydev
Tags: security, bot protection, firewall, 2fa, malware scanner
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage crawlers, protect WordPress logins, limit requests, scan files and review security events in one dashboard.

== Description ==

Webfydev BotSentry Security helps you decide which automated visitors to allow, see why requests are blocked and protect access to your WordPress admin area.

Start with a question: which crawlers visit my site? Set a crawler rule to Monitor, then open Activity to review its matches. If you decide to block that crawler, change just that rule. You can use the same approach to tune the firewall and rate limits before enforcing them.

= What's included in Free =

* **Overview** — Review daily trends, recent blocks and protection settings. Bandwidth savings are estimates, not server measurements.
* **Crawler Management** — Manage AI crawlers, search engines and custom User-Agent rules. Choose Allow, Monitor or Block. Preview optional directives for the virtual WordPress robots.txt file.
* **Basic Firewall** — Check request methods, malformed URLs, sensitive paths and suspicious query content. Each check can monitor, block or stay off.
* **Login Security** — Set up authenticator-based two-factor authentication (2FA), recovery codes, role requirements, a custom login URL, failed-login cooldowns and honeypot monitoring. Review and end sessions. Single-site only.
* **Traffic Control** — Set per-IP request limits or manage individual IPv4 and IPv6 addresses.
* **Malware Scanner** — Run a manual, report-only scan. Review, ignore or rescan findings without automatically modifying files.
* **WordPress Hardening** — Restrict XML-RPC methods and pingbacks, configure basic response headers and disable the dashboard file editor.
* **Activity** — Filter local events by time, category or outcome. Search for a rule and export filtered records as CSV.
* **Settings** — Choose retention and IP storage, configure trusted proxies, check compatibility and transfer supported settings using JSON.

= What protection covers =

BotSentry runs inside WordPress. It cannot inspect requests served entirely by a CDN, server cache or static file handler. The firewall checks the method and first 8 KiB of the request URL, not request bodies. It is not a network-level DDoS service. User-Agent matches do not prove identity. A scan with no findings is not a guarantee that your site is clean.

== Installation ==

1. Back up your site and confirm you have a way to restore administrator access.
2. In WordPress, go to Plugins > Add New Plugin > Upload Plugin. Choose the plugin ZIP, install and activate it. Alternatively, upload the webfydev-botsentry-security directory to wp-content/plugins and activate it.
3. Open BotSentry > Settings > Privacy & Logs. Review local logging before collecting activity on a production site.
4. Review Crawler Management and start new rules in Monitor. Leave the firewall and rate limiting off until you have reviewed their settings.
5. Use Activity to check matches. Test any blocking or login change in a separate browser before closing your administrator session.

Open documentation.html in the plugin folder for the complete Free user guide. The dashboard requires JavaScript. Use HTTPS for sign-in and administration. New 2FA enrollment requires PHP Sodium.

== Frequently Asked Questions ==

= Does the General protection preference switch every module off? =

No. General saves preferences. Enforcement is controlled by each module. Review individual rules and switches rather than relying on General to stop blocking.

= What is the difference between robots.txt and Block? =

robots.txt offers instructions that crawlers may ignore. A matching Block policy can return HTTP 403 on eligible requests. A physical robots.txt file can bypass WordPress. Compare the preview with the live file after saving.

= How do I avoid blocking legitimate visitors? =

Use Monitor first. If visitors share a proxy or gateway, check how WordPress identifies their IP addresses before applying limits. Only trust proxy addresses and headers confirmed by your hosting provider. Enforced rate limits return HTTP 429.

= How can I recover access? =

Save your one-use recovery codes offline. Use an unused code if your authenticator is unavailable. If you cannot reach the login page, contact your hosting administrator to deactivate BotSentry temporarily. Deactivation suspends its protections. Restore access and review the settings before reactivating. Changing WordPress authentication salts can invalidate encrypted authenticator secrets.

= What happens to my data when I deactivate or uninstall? =

Deactivation retains settings and records. Uninstall removes plugin settings, scan findings, rate counters, Activity and Overview tables, and single-site BotSentry 2FA enrollment data. Export any records you need first. A settings export is not a full site or account backup.

== Privacy and data storage ==

Logging is on by default. Activity stores the time, rule, decision and, where applicable, a filtered path, method, User-Agent and masked IP address locally. Detailed events are kept for 24 hours by default. Choose 1 hour, 24 hours, 7 days, 30 days or Until cleared. Until cleared allows indefinite database growth. Increasing retention applies only to new events; shortening it can remove earlier records. IP storage can be masked, hashed or full. Changes apply to new events. IP addresses and exported records may contain personal data.

Overview retains daily counts for 7 or 30 days without visitor details. Turning off logging stops new Activity events and daily counts, not enforcement or its operational counters. Clearing all Activity also clears Overview totals. Expired records are removed in batches by WordPress scheduled tasks.

Enabled login and traffic controls use local settings, user metadata and counters. Authenticator QR codes are generated locally. Keep setup keys, recovery codes, settings exports and CSV files private. Review your site's privacy notice before enabling full IP storage.

== External services ==

A manual malware scan requests official checksums from the WordPress.org Core Checksums API when cached checksums are unavailable. The request includes the installed WordPress version and locale. WordPress.org receives normal HTTP request metadata, which can include the server IP address and site URL. No account or license key is required. File contents are compared locally, not uploaded. If the request fails, the scanner reports that core integrity verification is incomplete.

* Service: https://api.wordpress.org/core/checksums/1.0/
* API documentation: https://developer.wordpress.org/reference/functions/get_core_checksums/
* Privacy: https://wordpress.org/about/privacy/

== Changelog ==

= 1.0.0 =
* Initial public release of Webfydev BotSentry Security Free.
* Includes crawler policies, robots.txt integration, firewall, login protection, traffic controls, manual scanning, WordPress hardening, local reporting and privacy settings.
