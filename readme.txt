=== Webfydev BotSentry Security ===
Contributors: botsentry
Tags: security, bot protection, firewall, crawler, malware scanner
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An interactive user-interface demo for a beginner-friendly WordPress anti-bot and security plugin, plus live Free modules — AI Crawler Rules, Search Engine Rules, Custom User-Agent Rules and Crawler policy & robots.txt (BotSentry > Crawler Management) with provider/rule Allow / Monitor / Block policies, active 403 enforcement for blocked crawlers, and robots.txt directives generated from the live policy catalogues; Traffic Control, WordPress Hardening, the Manual Malware Scanner, Activity and the General & Privacy settings are also live. Other planned modules are marked (Soon) and require development and testing.

== IMPORTANT: LIVE MODULES AND DEMO SCREENS ==

Overview uses local statistics by default. Demo preview shows illustrative values without changing rules or records. Activity records live policy decisions locally. The following limitations apply only to preview features.

It does NOT (AI Crawler Rules excepted, see below):
* Inspect visitor requests from the demo dashboard screens.
* Block bots, IP addresses, login attempts, or malicious requests from the demo dashboard screens.
* Enforce rules from dashboard previews. Firewall and Traffic Control have their own live settings.
* Modify robots.txt from the demo dashboard screens (the live robots.txt integration module below writes directives only when its master switch is enabled).
* Verify crawler identities.
* Scan files for malware automatically (the Manual Malware Scanner is live but strictly manual and report-only — see below).
* Quarantine, repair, or delete files.
* Store logs from sample dashboard charts. Live Activity uses a separate local table.
* Generate TOTP secrets, QR codes, or recovery codes.
* Change login settings from preview controls. Two-Factor Authentication and Custom Login URL use separate, live opt-in controls.
* Revoke sessions from a preview. Session Management signs out real sessions only after confirmation.
* Change XML-RPC, pingback, security-header, or file-editor settings.

Do not rely on this demo to protect a production website. Real security modules will be implemented and tested separately before any production release.

== AI Crawler Rules (live) ==

BotSentry > AI Crawler Rules is a working Free module:

* Full supported AI crawler catalogue (OpenAI, Anthropic, Google-Extended, Perplexity, Meta, Mistral AI, Applebot-Extended, ByteDance, Common Crawl, Cohere, Amazon and other supported AI/data crawlers) with exact User-Agent signatures, shown in collapsible card details.
* Provider-level Allow / Monitor / Block controls across 27 entries, with purpose-based defaults: search and user-requested fetch crawlers default to Allow, dedicated training crawlers default to Block, and general data crawlers default to Monitor.
* Search/filter by provider, group, current action and paused status; Select visible; Allow/Monitor/Block selected; Allow all / Monitor all / Block all; Reset to recommended defaults. Blocking actions ask for confirmation.
* Save policies asynchronously through WordPress admin-ajax and show an accessible success or error message without reloading the page.
* Live policy counts (allowed / monitored / blocked), verification badges, a master enable switch, and plain-language "Why is this crawler listed?" notes on every card.
* Active enforcement: a request whose User-Agent matches a provider set to Block receives a minimal 403 response. Logged-in administrators, wp-admin, REST, AJAX, cron and the login screen are exempt.
* Google-Extended is treated only as a Google AI training token (never as Googlebot) and Applebot-Extended stays distinct from standard Applebot. A User-Agent alone does not prove crawler identity.
* Active blocking in this module means the 403 response above; robots.txt directives are generated separately by the Crawler policy & robots.txt module below.

== Search Engine Rules (live) ==

BotSentry > Crawler Management > Search Engine Rules is a working Free module:

* A 30-entry search engine and known-crawler catalogue in five groups (core search engines, regional search engines, social preview bots, SEO monitoring crawlers and other known crawlers) with exact User-Agent signatures, including additional Google fetchers and specialized crawlers.
* Googlebot, Bingbot and Yahoo Slurp are protected core crawlers: they are always allowed, rendered as "Always allowed" with disabled controls, and can never be blocked, paused or removed by this module.
* Provider-level Allow / Monitor / Block controls with per-provider pause switches and defaults suited to each crawler: core, visual-search, preview and Seznam search crawlers are allowed; most other regional and auditing crawlers are monitored.
* Search/filter by provider, group, current action and paused status; change policies individually or use Allow all / Monitor all / Block all; reset to plugin defaults. Bulk changes require saving, and blocking actions ask for confirmation.
* Save policies asynchronously through WordPress admin-ajax and show an accessible success or error message without reloading the page.
* Live policy counts (allowed / monitored / blocked) and verification badges (Verified / Community-reported / Unverified) on every card.
* Active enforcement: a request whose User-Agent matches a provider set to Block receives a minimal 403 response with `X-Robots-Tag: noindex, nofollow`. Logged-in administrators, wp-admin, REST, AJAX, cron and the login screen are exempt.
* A User-Agent alone does not prove crawler identity; check the verification badge before blocking. robots.txt directives for these providers are generated by the Crawler policy & robots.txt module below.

== Custom User-Agent Rules (live) ==

BotSentry > Crawler Management > Custom User-Agent is a working Free module in the demo's original tab and design:

* Rule builder with rule name, match type (Contains / Exact), literal User-Agent signature, Allow / Monitor / Block action and an optional note. Matching is literal text only — no regular expressions, PHP, shell commands or executable code are accepted.
* Added rules appear in a table with Rule name, Status, Action, Operation and Match type columns. Edit opens a dialog; adding and editing save asynchronously without reloading. Pause/play and delete remain available from the Operation column.
* The live safety checklist validates signature length and broad prefixes, previews overlaps with catalogue and enabled custom rules, protects core search crawlers, and explains the confirmation required for Block actions.
* Every add/edit AJAX request and pause/resume/delete action is capability-checked (`manage_options`) and nonce-verified, then validated and sanitized before storage. Empty, over-broad and protected-crawler-overlapping signatures are rejected.
* Custom rules can never override protected core search crawlers: signatures mentioning Googlebot, Bingbot, DuckDuckBot or Yahoo Slurp are rejected and skipped during enforcement.
* Active enforcement runs before catalogue rules: Block returns a minimal 403, an explicit Allow wins over catalogue Block policies for that request, and Monitor records the match without overriding catalogue policies. Paused rules never act.

== Crawler policy & robots.txt (live) ==

BotSentry > Crawler Management > robots.txt is a working Free integration layer:

* Master switch off by default. When enabled, the WordPress `robots_txt` filter appends a clearly delimited `# BEGIN BotSentry … # END BotSentry` block to the site's robots.txt output; WordPress core rules and any other plugin's output are preserved untouched.
* Directives are generated from the live policy sources: AI Crawler Rules providers set to Block, Search Engine Rules providers set to Block, and enabled Custom User-Agent rules set to Block become `Disallow` lines. Allow directives are only emitted when the "include Allow directives" switch is turned on.
* Protected core crawlers (Googlebot, Bingbot, DuckDuckBot, Slurp, Yahoo Slurp) can never be Disallowed by this module, regardless of catalogue state.
* Agents that already appear in the site's robots.txt output (from WordPress or another filter) are skipped to avoid duplicate/conflicting User-agent groups.
* Safety interlocks: the block is suppressed entirely when Site Visibility is set to discourage search engines (`blog_public = 0`); the admin screen warns when a physical robots.txt file exists in the WordPress root (which would bypass the filter) or when another plugin owns robots.txt output.
* Live preview box shows the exact merged output before saving; save, preview and reset-to-safe-defaults all run through nonce- and `manage_options`-checked admin-ajax handlers with full sanitization and output escaping.

== Manual Malware Scanner (live) ==
BotSentry > Malware Scanner is a working Free module:

* Strictly manual and report-only. Starting a scan never executes, modifies, quarantines or deletes a scanned file.
* Batched, resumable progress: 40 files per AJAX batch, capped at 3,000 files per scan. Progress persists in options, so an interrupted session resumes safely; stale state (30-minute expiry) is detected and the client restarts once automatically.
* Scope: WordPress core (wp-admin, wp-includes), wp-content PHP files (themes, plugins, mu-plugins, uploads) and root-level PHP files. Files over 1 MB are skipped for content checks.
* Core integrity: MD5 comparison against the official WordPress checksum API when reachable (transient-cached 12h). The scan degrades gracefully to signature and location checks when the API is unavailable and reports `core_check: unavailable`.
* Signature heuristics flag potentially suspicious PHP patterns — eval() with base64_decode, gzinflate() obfuscation, assert() with superglobal request data, str_rot13() obfuscation — always labelled "potentially suspicious", never "confirmed malware".
* Location check: executable PHP-style files (php, phtml, php5, phar) inside wp-content/uploads are always reported.
* Findings persist in `{prefix}wbss_scan_findings`, deduplicated by file path + title; rescans refresh the existing row instead of duplicating. Each finding can be Rescanned, Reviewed or Ignored, and ignoring requires a mandatory reason (validated client- and server-side).
* All actions run behind nonce- and `manage_options`-checked admin-ajax; the findings table is cleaned up on uninstall.
* This is a basic scanner. Scheduled scans, deeper analysis, quarantine and remediation are Pro features.

== Description ==

Overview uses daily counters from installation of this feature onward, without reconstructing older traffic. Requests checked includes eligible Traffic Control requests and other logged matches, counted once per request. Blocks include rate limits. Estimated savings assume 350 KB per block, not measured network transfer. Crawler policies use provider cards with accessible switches and bulk-selection controls.

The demo previews the planned Free edition experience:
* Overview dashboard with trend charts, 7/14/30-day controls, crawler breakdown, top-scraper leaderboard, intercepted-threat feed and estimated bandwidth-saved report with daily CSV export.
* Dedicated Crawler Management screen with AI Crawler Rules, Search Engine Rules, Custom User-Agent Rules and robots.txt sub-navigation.
* robots.txt policy preview.
* Basic Firewall with four configurable request checks and recent matches.
* Dedicated Login Security screen with vertical sub-navigation: TOTP 2FA, Custom Login URL, Brute Force Protection, Login Honeypot and Session Management.
* Dedicated WordPress Hardening screen with XML-RPC, security-header and file-editor sub-navigation.
* Traffic Control screen with Rate Limiting and IP Management sub-navigation.
* Manual Malware Scanner screen.
* Activity displays individual rule matches. Overview lists the five latest retained blocks.
* Settings with vertical sub-navigation for General, Privacy & Logs, Advanced and Tools.
* Upgrade to Pro centre with Pro benefits, Free vs Pro comparison and a Purchase Pro (Soon) preview.

Overview keeps daily totals and catalogue IDs for 7 or 30 site-calendar days, without visitor details. Disabling logging stops both stores. Clearing all Activity also clears daily totals. Activity uses local security events. Logging is enabled by default and stores the matched rule, time, decision, method, filtered path and User-Agent, and a masked IP. Settings > Privacy & Logs can disable collection, change IP storage to full or hashed, or reduce the 24-hour window to one hour. IP addresses can identify visitors. Administrators can export filtered events or clear all activity. Expired records are hidden immediately and deleted in batches by WP-Cron. Uninstall removes both tables.

== Basic Firewall ==

BotSentry > Firewall is off by default. Enable it with Monitor first and review recent matches before selecting Block (HTTP 403). Each rule can be turned off independently. The firewall checks the method and first 8 KiB of the request URL on public requests routed through WordPress. It does not inspect request bodies, protect static files served directly by the server or provide network-level DDoS protection. Administrators, allowlisted IPs and essential authentication, REST, AJAX and cron flows are excluded. Activity privacy and retention settings apply to recent matches. Server owners can disable the module with `wp option delete wbss_firewall`.

== Login Security and recovery ==

Login Security is limited to single-site installations. Authentication controls are off by default. Session Management never signs users out automatically. Use HTTPS. Test in a private window while keeping an administrator session open. Do not enable with another login-routing or second-factor plugin without compatibility testing.

* Set up 2FA in your own WordPress profile or BotSentry > Login Security. Scan the locally generated QR code with your authenticator or enter the private setup key manually (time-based, SHA-1, six digits, 30 seconds). Verify a code, save the eight one-use recovery codes offline, and wait for a fresh code before testing a login. Setup ends other sessions. Replacing recovery codes invalidates the old set. Encryption requires Sodium. Changing WordPress authentication salts invalidates encrypted keys; keep recovery codes available.
* Role policies require an enrolled administrator with recovery codes. The grace period begins on first password sign-in or admin visit and existing deadlines are not extended by changing the duration. Inform users before enforcing. Clearing all roles removes the requirement, not existing user enrollments. Custom forms need the WordPress login form hooks. Non-interactive REST and XML-RPC requests are not protected by this factor.
* Custom Login URL requires matching Home and Site URLs and pretty permalinks. Exclude the route and authentication pages from server, CDN and plugin caches. Enter a slug such as /custom-login and bookmark the preview. With the custom route active, logged-out visitors to wp-admin receive a 404 instead of a redirect to the login address. The check requires a same-origin request to an unused route. Test sign-in, logout, registration and reset emails before leaving your admin session. Old login links may stop working. This is obscurity, not access control.
* Brute Force Protection defaults to five failed passwords in ten minutes, followed by a 15-minute IP cooldown. The window starts with the first failure. Attempts during cooldown do not extend it. Shared IPs affect everyone behind them. Verify proxy settings before enabling. Counters use a keyed IP digest, not account names or passwords. Wait for expiry, save settings from an active admin session to reset counters, or run `wp option delete wbss_brute_force`.
* Login Honeypot only monitors submissions. Generic password errors can be enabled independently. The standard WordPress login screen, wp_login_form and compatible WooCommerce forms are targeted. REST, XML-RPC and cron are excluded. Custom forms, SSO and cached forms may not provide the expected fields. Activity records cooldown triggers and monitored honeypot signals when logging is enabled, using your IP privacy setting without form values, login paths or User-Agents.
* Session Management shows browser labels and approximate sign-in ages. Each session card has a confirmed sign-out action with the standard WordPress session store. Signing out the current browser ends your session immediately. You can also sign out all other sessions. Custom session stores may support bulk sign-out only. Administrators with permission to edit a user can sign that user out everywhere from Users > Edit. This does not revoke application passwords.
* Emergency recovery for server owners: run `wp option delete wbss_login_slug` to restore wp-login.php. To reset a lost factor after verifying the account owner, remove any enforced role requirement with `wp option delete wbss_factor_policy`, then run `wp user meta delete USER_ID _wbss_factor` for that account. Re-enroll and restore the policy. Alternatively, temporarily rename the plugin directory using server access. This disables all BotSentry protections; restore the directory and correct the settings before reactivation. There is no public bypass link.

== Installation ==

1. Upload the `botsentry-security` folder to `/wp-content/plugins/`, or upload the ZIP through Plugins > Add New > Upload Plugin.
2. Activate **BotSentry Security**.
3. Open **BotSentry** from the WordPress admin menu.
4. Explore the demo screens. Look for the persistent Demo Mode notice.

== Development roadmap ==

The dashboard previews are the first milestone. AI Crawler Rules, Search Engine Rules, Custom User-Agent Rules, the Crawler policy & robots.txt integration, Traffic Control, WordPress Hardening, the Manual Malware Scanner, Activity and the General & Privacy settings persistence are live; other features marked (Soon) are planned but not implemented yet. Real functionality will be implemented incrementally, including additional request-protection modules. Each module must have automated tests, compatibility checks, safe defaults, and a recovery path before being enabled for production use.

== Changelog ==

= 1.4.0 =
* Added Activity with privacy-aware policy logging, event details, filters, IP rule review, filtered CSV export and scheduled cleanup.

= 1.3.0 =
* Settings persistence is live: BotSentry > Settings > General and Privacy & Logs now save real options (`wbss_settings_general`, `wbss_settings_privacy`) through nonce- and `manage_options`-checked admin-ajax handlers, with sanitized and validated input, live verification badges, save and restore-defaults actions, and cleanup on uninstall. Values are stored and validated but not yet enforced by request-handling code — enforcement arrives with the later security roadmap steps.

= 1.2.0 =
* WordPress Hardening is live: three opt-in, reversible controls under BotSentry > WordPress Hardening. XML-RPC & Pingbacks can remove the authenticated publishing method families (wp.*, metaWeblog.*, mt.*, blogger.*, mux.*, timyx.*) and block pingback methods plus outbound pings; the xmlrpc.php endpoint itself is never disabled. Basic Security Headers adds X-Content-Type-Options, Referrer-Policy and X-Frame-Options only when they are not already sent by the host, CDN or another plugin (HSTS/CSP intentionally not offered). The Plugin & Theme File Editor control defines DISALLOW_FILE_EDIT at runtime and respects a constant already set in wp-config.php without modifying it. All controls are off by default, saved via nonce- and capability-checked AJAX without page reloads, and removed on uninstall.
* Manual Malware Scanner is live: BotSentry > Malware Scanner runs a manual, batched (40 files per request, capped at 3,000 files per scan), non-destructive scan of WordPress core (wp-admin, wp-includes), wp-content PHP files (themes, plugins, mu-plugins, uploads) and root-level PHP files. Core integrity is checked against the official WordPress checksum API when reachable (transient-cached 12h; the scan degrades gracefully to signature and location checks when the API is unavailable). Signature heuristics flag potentially suspicious PHP patterns (eval/base64 and gzinflate obfuscation, assert() with request data, str_rot13 obfuscation) and executable PHP-style files inside uploads. Findings are report-only — files are never executed, modified, quarantined or deleted — deduplicated per file+title, and each finding can be Rescanned, Reviewed or Ignored with a mandatory reason. Scan progress persists in options, so an interrupted or expired session resumes safely; all actions are behind nonce- and capability-checked AJAX and cleaned up on uninstall.

= 1.1.0 =
* Crawler policy & robots.txt is live: a robots.txt integration layer generated from the existing AI-Crawler, Search-Engine and Custom-UA policy catalogues. Master switch off by default; when enabled, the WordPress `robots_txt` filter appends a clearly delimited `# BEGIN BotSentry … # END BotSentry` block containing Disallow/Allow directives for providers explicitly set to Block (and Allow directives only when the "include Allow directives" switch is on). Protected core crawlers (Googlebot, Bingbot, DuckDuckBot, Slurp, Yahoo Slurp) can never be Disallowed; agents already present in WordPress/other-filter robots.txt output are skipped; the block is suppressed when Site Visibility discourages search engines (`blog_public = 0`). Live at BotSentry > Crawler Management > robots.txt, with preview, save and reset actions behind nonce- and capability-checked AJAX handlers.
* Expanded the AI and Search Engine catalogues to 27 and 30 entries, respectively, and added purpose-based defaults and bulk controls to Search Engine Rules.
* Custom User-Agent Rules now include a final Match type column, a modal editor, no-reload AJAX add/edit, and a live safety checklist with overlap previews and protected-crawler checks.

= 1.0.0 =
* Version bumped to 1.0.0, marking AI Crawler Rules, Search Engine Rules and Custom User-Agent Rules as the live Free feature set. robots.txt directive generation and all other modules remain planned (Soon) — see BOTSENTRY-FREE.md implementation tracker.

= 0.2.1 =
* Custom User-Agent Rules are live: rule builder (name, Contains/Exact match, literal signature, Allow/Monitor/Block, optional note) with nonce- and capability-checked admin-post handlers, sanitization/validation including protected-core-crawler rejection, and a preview box (Rule name, Status, Action, Operation with edit, pause/play and delete icons). Active enforcement runs before catalogue policies with safe exemptions.

= 0.2.0 =
* Search Engine Rules are live: versioned local search engine catalogue (22 providers in 5 groups) with provider Allow / Monitor / Block policies, Settings API sanitization and asynchronous saving, search/filters, per-provider controls, verification badges, policy counts, reset to defaults, and active 403 enforcement for blocked providers.
* Googlebot, Bingbot and Yahoo Slurp are protected core crawlers: always allowed, never blockable, in both storage and request enforcement.

= 0.1.9 =
* Fix AJAX save failures caused by attempting to update the default-on master flag when it has no stored option.

= 0.1.8 =
* Fix false save failures by distinguishing unchanged settings from failed WordPress option updates.
* Add a check icon to successful AI crawler rule saves.

= 0.1.7 =
* Save AI crawler rules asynchronously with accessible success/error feedback; correct filtering under WordPress admin card styles.
* Add MistralAI-User, MistralAI-Index and MistralAI-Training from Mistral's published crawler documentation.

= 0.1.6 =
* AI Crawler Rules are live: versioned local AI crawler catalogue with provider Allow / Monitor / Block policies, Settings API sanitization and asynchronous saving, search/filters, bulk actions with confirmation, policy counts, reset to recommended defaults (Monitor), and active 403 enforcement for blocked providers. The demo dashboard AI tab now links to the live screen.

= 0.1.5 =
* Refined crawler rule card layout, custom checkboxes and active/paused switches for WordPress admin CSS compatibility.
* Improved responsive crawler cards and dashboard chart sizing across desktop, tablet and mobile.
* Improved bandwidth report table overflow and report layout.
* All analytics and bandwidth values remain labelled illustrative estimates; no live security enforcement is active.

= 0.1.3 =
* Rebuilt crawler rules as responsive provider cards with professional accessible switches and custom checkboxes.
* Added confirmation before individual and bulk crawler blocking.
* Protected core search crawler examples from blocking in the simplified UI.
* Added interactive SVG analytics charts, 7/14/30-day views, crawler breakdown, top-scraper leaderboard and intercepted-threat feed.
* Added an estimated bandwidth-saved report with transparent demo calculation notes.

= 0.1.2 =
* Added grouped sidebar navigation and Settings-style vertical sub-navigation for related security modules.
* Added dedicated Upgrade to Pro page, feature benefits, Free vs Pro comparison and Purchase Pro (Soon) CTA preview.
* Added Login Security and WordPress Hardening UI previews; all live functionality remains marked (Soon).

= 0.1.0 =
* Initial interactive Free edition UI demo.
