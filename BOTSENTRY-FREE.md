# Webfydev BotSentry Security --- Free Edition
use prefix wbss to every function, class, css class and css id

## Product, UX, Feature and WordPress Engineering Specification

**Document type:** Developer handoff / product specification\
**Product:** BotSentry Security (working brand; complete trademark and
directory-slug checks before release)\
**Edition:** Free\
**WordPress.org plugin slug:** `webfydev-botsentry-security`\
**Plugin directory:** `webfydev-botsentry-security/`\
**Main plugin file:** `botsentry-security.php`\
**Text domain:** `webfydev-botsentry-security`\
**Status:** Initial implementation specification

------------------------------------------------------------------------

## 1. Product goal

Build a WordPress security plugin that helps a non-technical site owner
understand suspicious bot traffic and apply safe protection without
needing to understand firewall terminology.

**Core promise:** See what is happening, understand why it matters, and
choose a safe action.

BotSentry Free should be useful on its own. It must not deliberately
leave basic protection ineffective merely to force an upgrade.

### Primary users

-   Bloggers and content publishers.
-   Small business and brochure websites.
-   WooCommerce site owners (with conservative compatibility defaults).
-   WordPress beginners who need clear explanations.
-   Developers who need readable logs and predictable hooks.

### Product scope

BotSentry Security Free is a useful, feature-rich standalone plugin. It
includes the complete basic crawler-policy experience, baseline request
protection and a non-destructive manual malware scan.

**All AI Crawler Rules and Search Engine Rules are Free features.** They
must not be locked, reduced to previews, or withheld for Pro.

Free includes:

-   Full AI Crawler Rules with provider-level Allow / Monitor / Block
    controls.
-   Full Search Engine Rules for core and regional search engines,
    social preview crawlers, SEO tools and monitoring crawlers.
-   Trusted crawler verification and SEO-safe defaults.
-   Custom User-Agent rules and bulk actions.
-   `robots.txt` policy integration, plus active request blocking where
    supported.
-   Basic application-layer firewall and brute-force protection.
-   Free TOTP two-factor authentication (2FA), custom login URL, login honeypot and WordPress session management.
-   Optional XML-RPC/pingback controls, basic security headers and built-in file-editor hardening.
-   Conservative basic rate limiting and manual IP allow/block rules.
-   Dashboard analytics, activity logs and CSV export.
-   Basic manual malware scanning with findings only; no destructive
    cleanup in Free.

Pro is a separate add-on that extends the same Free installation with
advanced detection, traffic controls, scheduled scanning, safe
remediation, extended reporting and premium support.

Do **not** advertise a network-level firewall, volumetric DDoS
mitigation, guaranteed content-theft prevention, complete malware
detection or guaranteed cleanup. A WordPress plugin running at PHP level
cannot absorb attacks that saturate the network or hosting connection
before WordPress executes.

------------------------------------------------------------------------

## 2. UX principles --- non-negotiable

1.  **Beginner-first:** use plain language, not unexplained security
    jargon.
2.  **Safe defaults:** start in Monitor mode or a conservative
    protection preset. Do not silently block uncertain visitors.
3.  **Explain every control:** each setting needs a one-sentence
    explanation and an example of its effect.
4.  **Progressive disclosure:** show common controls first; put advanced
    controls in a collapsed "Advanced settings" area.
5.  **Clear navigation:** use a grouped sidebar with Overview, Crawler
    Management, Firewall, Login Security, Traffic Control, Malware
    Scanner, WordPress Hardening, Activity and Settings. Show Upgrade to
    Pro in a separate Plan & Billing group.
6.  **No misleading numbers:** label the period and source of every
    metric. Never call cached or periodically refreshed data
    "real-time".
7.  **Recoverable actions:** provide Undo/Remove controls, clear
    warnings and safe defaults. Do not lock administrators out.
8.  **Accessible:** keyboard-operable controls, visible focus, adequate
    contrast, labels, help text and screen-reader announcements.
9.  **Consistent patterns:** the same switch, status label, save
    feedback, confirmation dialog and empty state should look and behave
    the same everywhere.
10. **Performance-aware:** no heavy admin assets on unrelated WordPress
    screens and no unnecessary frontend JavaScript.

### Reference UX to learn from

Use the public Bot Traffic Shield plugin as a usability reference, not
as a source to copy. Useful patterns include provider-level switches,
card-based rules, bulk actions, KPI cards, activity logs, CSV export and
warnings before changing search-engine access.

BotSentry should simplify the experience further: fewer tabs, clearer
labels, three understandable protection presets, and a short explanation
beside every potentially disruptive setting.

Reference: https://wordpress.org/plugins/bot-traffic-shield/

------------------------------------------------------------------------

## 3. Information architecture

### Main navigation

Use grouped sidebar navigation rather than placing every security feature under one crowded Protection menu. The current demo uses the following structure:

| Group | Navigation item | Purpose |
|---|---|---|
| Workspace | Overview | Protection summary, recent activity and recommended actions |
| Protection | Crawler Management | AI crawler, search engine, custom User-Agent and robots.txt policies |
| Protection | Firewall | Basic application-layer firewall |
| Protection | Login Security | 2FA, custom login URL, brute-force protection, honeypot and sessions |
| Protection | Traffic Control | Rate limiting and IP allow/block management |
| Protection | Malware Scanner | Manual, non-destructive scan and findings |
| Protection | WordPress Hardening | XML-RPC, security headers and file-editor controls |
| Monitoring | Activity | Security events, filters and CSV export |
| Preferences | Settings | General, privacy, crawler integration, advanced and tools |
| Plan & Billing | Upgrade to Pro | Pro benefits, Free vs Pro comparison and purchase route |

Keep the sidebar labels short and use consistent icons. On smaller screens, allow the navigation groups to wrap or scroll without hiding access to any section.

### Module sub-navigation

Use the same vertical, Settings-style sub-navigation pattern for modules with several related controls. Keep the left sub-navigation narrow and the selected panel on the right. On mobile, convert it into a horizontally scrollable tab row.

- **Crawler Management:** AI Crawler Rules, Search Engine Rules, Custom User-Agent, robots.txt.
- **Login Security:** Two-Factor Authentication, Custom Login URL, Brute Force Protection, Login Honeypot, Session Management.
- **Traffic Control:** Rate Limiting, IP Management.
- **WordPress Hardening:** XML-RPC & Pingbacks, Security Headers, File Editor.
- **Settings:** General, Privacy & Logs, Advanced, Tools.

Do not create a separate top-level navigation item for every small setting. Group related controls in these focused sub-navigation panels.

### Pro discovery and upgrade experience

A Free-only installation must make the optional Pro add-on easy to discover without interrupting security work.

- Add a dedicated **Upgrade to Pro** item under a clearly labelled Plan & Billing group in the sidebar.
- Add a compact Pro promotion card in the sidebar and one contextual promotion on the Overview page. Do not repeat upgrade banners on every settings screen.
- The Upgrade to Pro page must explain that Pro is a separate add-on requiring BotSentry Free, not a replacement plugin.
- Show concrete Pro benefits: Smart Bot Detection, Advanced Firewall Rules, Advanced Rate Limiting, temporary IP bans and history, Country Blocking, Advanced/Scheduled Malware Scanning, Quarantine & Safe Cleanup, Advanced Reports, extended logs, Alerts/Webhooks and Priority Support.
- Include a concise Free vs Pro comparison table.
- Explicitly reassure users that all Free features remain available, especially AI Crawler Rules, Search Engine Rules, custom User-Agent rules, robots.txt integration, TOTP 2FA and Custom Login URL.
- Provide a clear **Purchase Pro** CTA. Until a real checkout URL, pricing and licensing service are configured, label the CTA **(Soon)** and show a clear demo notice instead of sending users to a placeholder or invented URL.
- Do not use fake discounts, fake scarcity, unverified testimonials, fake customer counts or misleading feature claims.
- Do not block or delay access to Free security controls with upgrade modals.

### Page layout rules

-   Use one page title and one short description per screen.
-   Put the most important action near the top.
-   Use provider cards for crawler policies, with a provider name,
    description, crawler identifiers and a simple action selector.
-   Include search/filter and Select All / Deselect All or Allow All /
    Block Selected bulk actions where safe.
-   Show clear labels for Free features; do not add unnecessary Pro
    badges to Free crawler controls.
-   Use confirmation dialogs before bulk blocking, blocking a verified
    search crawler or changing SEO-sensitive rules.
-   Keep tables responsive. On narrow screens, convert rows into
    readable stacked details.
-   Provide useful empty states, such as "No crawler requests have been
    recorded in this period."
-   Show "Saving...", "Saved" or a clear error for asynchronous changes.

## 4. First-run onboarding

Show the wizard once after activation. It must be skippable and
accessible again from Settings.

### Step 1 --- Welcome

Headline: **"Let's protect your website."**

Explain in two short sentences what BotSentry monitors and what it can
block. Do not claim that a site is fully secure.

### Step 2 --- Choose a protection level

Offer three presets:

  -----------------------------------------------------------------------
  Preset                  Plain-language          Behaviour
                          explanation             
  ----------------------- ----------------------- -----------------------
  Monitor only            "Watch traffic and show Log detection; no
                          suspicious activity. Do automated blocking of
                          not block based on      uncertain visitors
                          uncertain signals."     

  Recommended             "Block known bad bot    Enable conservative
                          signatures while        known-bad signatures
                          keeping normal visitors and safe defaults
                          and verified search     
                          engines working."       

  Strict                  "Apply stronger rules.  Explicit opt-in; show
                          This may block some     warning and exclusions
                          legitimate automated    before activation
                          tools."                 
  -----------------------------------------------------------------------

Default selection: **Recommended** only if the initial signature set is
well tested; otherwise default to Monitor only. The developer must
document the final default and test it.

### Step 3 --- Review crawler preferences

Show a short summary of the default AI crawler and Search Engine
Rules: - Core verified search crawlers remain allowed by default. -
Search and user-requested fetchers default to Allow, dedicated AI training
crawlers default to Block, and general data crawlers default to Monitor. -
Other regional search and SEO crawlers use provider-specific Allow or Monitor
defaults. The user can change individual providers later from Crawler
Management → AI Crawler Rules or Search Engine Rules.

Do not force users to configure every provider during onboarding.

### Step 4 --- Review and activate

Show a summary of the selected preset and the request-protection rules
that will be enabled. Require an explicit "Enable protection" action.
Offer "Start in Monitor mode" as the safe alternative.

After completion, take the user to Overview. Never make the user
configure every bot individually during onboarding.

------------------------------------------------------------------------

## 5. Overview dashboard

### Above the fold

1.  **Protection status panel**
    -   Status: Monitoring / Protecting / Needs attention / Paused.
    -   One-sentence explanation.
    -   Main action: "Review protection" or "Enable protection".
    -   "Last updated" timestamp.
2.  **Four summary metrics**
    -   Requests checked (selected period).
    -   Requests blocked.
    -   Suspicious requests monitored.
    -   Active protection rules.
3.  **Recent activity**
    -   Latest 5 events.
    -   Time, event type, outcome, reason.
    -   "View all activity" link.
4.  **Recommended next step**
    -   One actionable recommendation at a time.
    -   Explain why it matters.
    -   Link directly to the relevant setting.

### Dashboard language examples

-   Good: "BotSentry blocked 18 requests matching a known scraper
    signature in the last 24 hours."
-   Bad: "18 threats neutralized in real time."
-   Good: "No blocked requests recorded in the last 24 hours."
-   Bad: "Your website is 100% secure."

Metrics must be calculated from actual records. If logging is disabled,
clearly label metrics as unavailable rather than showing zero. Detailed
security-event logs are retained for 24 hours in Free; privacy-conscious
daily aggregate counters may be retained for up to 30 days to power
historical dashboard charts. Clearly distinguish these two data stores
and retention periods in the UI.

------------------------------------------------------------------------

## 6. Protection screen

Use a beginner-friendly page with clear groups. The complete AI Crawler
Rules and Search Engine Rules experiences are included in Free. Pro adds
advanced detection and controls; it does not unlock the basic crawler
policy catalogue.

### 6.1 Master protection control

-   Toggle: "Enable BotSentry protection".
-   Explain that this controls request protection (bot rules, firewall,
    brute-force checks and rate limits), not malware scanning.
-   Display current mode and last change.
-   If disabling, ask for confirmation and explain which request
    protections will stop.
-   Malware scanning remains a separate administrator-initiated task.

### 6.2 Protection mode

Use three radio cards:

-   **Monitor only** --- record detections; do not block uncertain
    traffic.
-   **Recommended** --- block verified known-bad signatures and apply
    conservative request limits.
-   **Strict** --- stronger blocking; may affect legitimate bots,
    integrations or automated tools.

Always show a warning before Strict mode. Provide a "Review what will
change" link. The mode must not silently change individual crawler
preferences.

### 6.3 AI Crawler Rules --- Free

Provide the full supported AI crawler policy catalogue in Free. Do not
show Pro locks, placeholders or disabled provider toggles for policies
that are part of the supported Free catalogue.

Organize provider cards into understandable groups, for example:

-   OpenAI crawler families (distinguish training crawlers from
    search/user-initiated crawlers).
-   Anthropic.
-   Google AI crawler token (keep Google-Extended distinct from
    Googlebot).
-   Perplexity.
-   Meta.
-   Mistral AI (distinguish user-triggered fetch, search indexing and
    training crawlers).
-   Apple (keep Applebot-Extended distinct from standard Applebot).
-   ByteDance.
-   Common Crawl.
-   Cohere.
-   Amazon.
-   Other supported AI/data crawlers.

The actual catalogue must be maintained in version-controlled data
with: - Provider display name. - Short purpose/description. - Exact
known User-Agent signatures. - Policy group and default action. -
Last-reviewed date and source/reference notes. - Whether the signature
is verified, community-reported or uncertain.

Each provider card includes: - Provider name and short description. -
Known crawler identifiers/User-Agent strings in a collapsible details
area. - Current action: Allow / Monitor / Block. - A clear status and
save feedback. - "Why is this crawler listed?" explanation.

Controls: - Search/filter providers. - Filter by category and current
action. - Allow All, Monitor All and Block Selected/Block All with
confirmation. - Select All / Deselect All. - Reset to recommended
defaults. - Show the number of enabled, monitored and blocked policies.

Safety: - AI crawler policies must not accidentally block ordinary
Googlebot or other verified search crawlers. - Google-Extended is an
AI-training control token and must not be treated as Googlebot Search. -
Applebot-Extended must remain distinct from standard Applebot. - Do not
claim that a robots.txt directive actively blocks a non-compliant
crawler. - Default AI crawler action to Monitor or another clearly
disclosed, user-approved safe default; do not silently block every AI
provider on activation.

### 6.4 Search Engine Rules --- Free

Provide the complete Search Engine Rules interface in Free.

Organize policies into:

1.  **Core search engines** --- Google, Bing and other verified major
    search crawlers. Keep the verified core list protected and Allowed
    by default. Do not identify a crawler from User-Agent alone.
2.  **Regional and alternative search engines** --- for example, Baidu,
    Yandex and other maintained entries.
3.  **Social preview crawlers** --- link-preview crawlers for supported
    social networks and messaging platforms.
4.  **SEO, uptime and monitoring tools** --- supported site-audit,
    search-preview, uptime and monitoring crawlers.
5.  **Other known crawlers** --- maintained catalog entries not covered
    above.

Each entry has: - Name and category. - Short description. - Verification
status where applicable. - Allow / Monitor / Block action, except
protected core crawlers in the simplified interface. - User-Agent
details in a collapsed panel. - A warning explaining SEO, social-preview
or monitoring impact before blocking.

Bulk controls: - Allow All for a selected non-core category. - Monitor
Selected. - Block Selected with a confirmation summary. - Reset to
recommended defaults.

Do not provide a one-click action that blocks all search engines, social
preview bots and monitoring tools together. If an advanced override for
a protected crawler is ever added, require an explicit warning, a second
confirmation and verified identity handling.

### 6.5 Trusted crawler safety

-   Never assume a request is Googlebot, Bingbot or another trusted
    crawler solely because its User-Agent claims to be one.
-   Where feasible, verify supported search crawlers using their
    published verification method or maintained official IP ranges.
-   Keep verification status visible: Verified / Unverified / Unknown.
-   A User-Agent string alone is not proof of identity.
-   Keep verified core search crawlers allowed by default.
-   `robots.txt` rules are advisory for compliant crawlers; they do not
    stop hostile clients. Explain this distinction in the UI.

### 6.6 robots.txt integration --- Free

-   Generate policy-specific Allow/Disallow directives for compliant
    crawlers when the site owner enables this integration.
-   Preserve existing site and SEO-plugin directives; do not overwrite
    the full robots.txt output.
-   Avoid duplicate or contradictory directives.
-   Show a preview before applying policy changes.
-   Keep core verified search crawlers allowed by default.
-   Explain that robots.txt is a request, not an access-control
    mechanism.
-   Actual request blocking must be performed by the request-protection
    engine when enabled and supported.
-   If another plugin or server rule owns robots.txt output, show a
    compatibility warning and avoid conflicting output.

### 6.7 Custom User-Agent and bot rules --- Free

Provide a simple rule builder: - Rule name. - Match type: User-Agent
contains / exact supported signature. - Value. - Action: Allow / Monitor
/ Block. - Optional note. - Save, edit, disable and remove.

Include one User-Agent per line for bulk entry, with validation and
preview. Do not accept arbitrary PHP, shell commands, executable code or
unsafe regular expressions in the beginner UI. Custom rules must not
override protected core crawler safeguards without an explicit advanced
warning.

### 6.8 Basic firewall --- Free

Free includes a conservative WordPress/PHP application-layer firewall.

-   Enable/disable the basic firewall.
-   Use maintained, explicit rules to inspect suspicious request
    methods, malformed request patterns, suspicious paths and clearly
    malicious payload patterns.
-   Each rule has a plain-language name, short explanation, action and
    reason code.
-   Default uncertain matches to Monitor rather than Block.
-   Provide a "Recently triggered firewall rules" summary.
-   Exempt essential WordPress routes and verified trusted services
    where appropriate.
-   Do not expose raw regular expressions or arbitrary code in the
    beginner UI.
-   This is not a network-level firewall, cloud WAF or volumetric DDoS
    protection.

### 6.9 Brute force protection --- Free

-   Protect WordPress login authentication against repeated failed
    attempts.
-   Provide a simple enable/disable switch and conservative preset.
-   Use a configurable attempt window and temporary cooldown with safe
    bounds.
-   Do not store raw passwords or authentication payloads.
-   Avoid permanent account lockouts and username enumeration.
-   Provide a safe administrator recovery path.
-   Test compatibility with application passwords, REST authentication,
    SSO and WooCommerce.

### 6.10 Two-factor authentication (2FA) --- Free

Provide optional TOTP-based two-factor authentication compatible with standard authenticator apps.

- Users can enrol from their WordPress profile and verify the first code before 2FA is enabled.
- Provide a locally generated QR code or a manually copyable secret; never send the secret to a third-party QR service.
- Allow administrators to require 2FA for selected roles, with an enrollment grace period and clear notices.
- Generate one-time recovery codes and display them only once.
- Store recovery codes as secure hashes; invalidate each code after use and invalidate old codes when a new set is generated.
- Encrypt TOTP secrets at rest using a reviewed encryption approach and WordPress salts/keys; fail safely if secure encryption is unavailable.
- Verify codes with a narrow clock-drift window and constant-time comparisons where applicable.
- Never log TOTP secrets, recovery codes or submitted authentication codes.
- Provide a tested recovery process that does not create a universal hidden bypass. Document WP-CLI or controlled filesystem recovery for site owners.
- Do not interfere with XML-RPC/application passwords, REST authentication, SSO, WooCommerce, multisite or other non-interactive authentication flows; test each supported integration.
- Provide an administrator-safe enrollment grace period and prevent an administrator from enforcing 2FA before a recovery path is available.

### 6.11 Custom login URL --- Free

Allow the site owner to choose a custom login slug, for example `/member-access/`.

- Validate the slug against reserved WordPress routes, invalid characters and existing rewrite conflicts.
- Generate and preview the full login URL before enabling it.
- Preserve login, logout, password reset, registration and supported multisite flows.
- Exclude the custom login route and related authentication endpoints from page caching; detect common cache conflicts where feasible.
- Flush rewrite rules only on activation/deactivation or when the slug changes, never on every request.
- Do not reveal the new login path by redirecting every request to the old `wp-login.php` path.
- Explain that a custom login URL is an extra obscurity layer, not a replacement for 2FA, strong passwords or brute-force protection.
- Provide a documented recovery route before enabling the feature. Support a WP-CLI disable command and a filesystem recovery procedure (temporarily renaming the plugin directory) if the user is locked out.
- Do not create a universal secret bypass URL.
- Test password reset emails, WooCommerce login/registration, SSO, REST, AJAX, XML-RPC, multisite and common cache/security plugins.
- If route rewriting or compatibility cannot be verified, leave the feature in Monitor/disabled state and explain why.

### 6.12 Login honeypot and generic login errors --- Free

- Add a low-friction hidden honeypot field to supported login forms.
- Start in Monitor mode; do not block solely on one weak signal.
- Do not interfere with password managers, browser autofill, keyboard navigation or assistive technology.
- Apply only to supported WordPress login flows and document integrations that are not covered.
- Offer generic login error messages that do not reveal whether a username exists.
- Do not collect or log passwords, form bodies or secret authentication fields.

### 6.13 WordPress session management --- Free

- Show the current user's active sessions using WordPress session-token APIs.
- Display safe metadata such as session age and approximate device/browser label only where available; never display raw session tokens.
- Let a user revoke their other sessions and let a properly authorized administrator revoke sessions for managed users.
- Require capability checks and nonce validation for revocation actions.
- Clearly warn that revoking sessions signs users out on other devices.
- Do not store or export raw session tokens.

### 6.14 WordPress hardening --- Free

**XML-RPC and pingbacks**
- Offer separate, opt-in controls for restricting XML-RPC authentication methods and disabling pingbacks.
- Explain possible impact on Jetpack, WordPress mobile apps, remote publishing and third-party integrations.
- Do not conflate disabling authenticated XML-RPC methods with disabling the entire XML-RPC endpoint.
- Preserve default behaviour until the site owner explicitly enables a restriction.

**Basic security headers**
- Offer conservative opt-in headers such as `X-Content-Type-Options: nosniff` and a privacy-conscious `Referrer-Policy`.
- Make frame protection optional because embedding may be a legitimate site feature.
- Detect existing headers and avoid overwriting a CDN, host or another security plugin's policy.
- Do not automatically enable HSTS or a restrictive Content-Security-Policy. Explain that HSTS should be enabled only after HTTPS and subdomain readiness are verified.

**Disable the built-in plugin/theme file editor**
- Offer a clear control to disable the WordPress dashboard file editor.
- Respect an existing `DISALLOW_FILE_EDIT` constant in `wp-config.php`; do not overwrite or edit `wp-config.php` automatically.
- Explain when the constant is already defined and provide manual instructions if the plugin cannot safely control it.
- Keep plugin/theme updates and normal installation workflows working.

All hardening options must be reversible, compatibility-aware, documented and disabled or conservative by default where a site integration may break.


### 6.15 Basic rate limiting --- Free

-   Enable/disable.
-   Simple presets: Relaxed / Recommended.
-   Explain excessive request activity in plain language.
-   Show request window and threshold in Advanced details.
-   Exempt essential WordPress routes, payment callbacks, webhooks and
    verified integrations where appropriate.
-   Use atomic counters or concurrency-safe storage; do not rely on
    race-prone read-then-write transients.
-   Support IPv4 and IPv6.
-   Provide Monitor mode before enforcement.

### 6.16 IP management --- Free baseline

Free includes manual IP allow/block rules: - Add an IP to the allow list
or block list. - Edit or remove a manual rule. - Validate IPv4 and IPv6
input. - Show reason/note and creation date. - Warn before blocking the
administrator's current verified IP.

Pro adds temporary automated bans, expiry controls, per-IP history, bulk
management and advanced IP intelligence.

### 6.17 Basic malware scanner --- Free

Free includes a manual, non-destructive scan: - WordPress core integrity
checks against official checksums where supported. - Basic
known-signature and suspicious-pattern checks. - Bounded batches to
avoid timeouts and memory exhaustion. - Findings with file path,
category, severity, scan time and explanation. - Mark as
reviewed/ignored with a reason. - Rescan selected files.

Free must never execute scanned files or automatically modify, delete or
quarantine files. Heuristic matches must be labelled "Potentially
suspicious", not confirmed malware. Do not scan on every visitor request
or upload file contents externally by default.

### 6.18 Pro feature previews

Pro may add advanced bot scoring, advanced firewall rule builder,
advanced rate controls, country blocking, scheduled/deeper malware
scanning, quarantine/remediation, extended logs, advanced reports,
notifications and priority support. Do not lock any AI Crawler Rules,
Search Engine Rules, standard crawler catalogue, robots.txt integration
or basic custom User-Agent rule behind Pro.

## 7. Activity screen

### Default table columns

-   Time.
-   Visitor/IP (mask by default if privacy settings require it).
-   Detected bot or rule.
-   Request category/path (do not expose sensitive query strings).
-   Result: Allowed / Monitored / Blocked / Rate-limited.
-   Reason.

### Filters

-   Date range: 24 hours / 7 days / 30 days / custom.
-   Result.
-   Bot category: AI crawler / search engine / social preview /
    SEO-monitoring / other / firewall / brute force / rate limit.
-   Provider/crawler name.
-   Search by IP or rule name, subject to privacy configuration.

Detailed Free security-event logs are retained for 24 hours. Aggregated
dashboard counters may be retained for up to 30 days and must not be
presented as detailed event history.

### Event details drawer

Show:

-   Event ID.
-   Timestamp and timezone.
-   Detection reason and rule ID.
-   Bot name and User-Agent (truncate long values; allow expansion).
-   IP address only for users with the required capability and if
    full-IP storage is enabled.
-   Sanitized request path, HTTP method and response outcome.
-   "Allow this IP" / "Block this IP" actions only if IP management is
    enabled and the user has permission.

### Export

-   CSV export with capability and nonce checks.
-   Respect current filters.
-   Protect against spreadsheet formula injection by safely neutralizing
    cells beginning with `=`, `+`, `-`, or `@`.
-   Do not include secrets, cookies, authorization headers, full query
    strings or POST bodies.

------------------------------------------------------------------------

## 8. Settings screen

Use plain-language groups:

### General

-   Protection enabled.
-   Default mode.
-   Admin notices.
-   Reset settings (confirmation required).

### Privacy & logs

-   Enable/disable event logging.
-   Free detailed-event retention: 24 hours.
-   Free aggregate dashboard statistics: up to 30 days, clearly
    separated from detailed logs.
-   Store full IP / masked IP / privacy-preserving hash only according
    to the selected privacy policy and explain limitations.
-   Clear logs and aggregate statistics.
-   Explain what is collected, why, where it is stored and how to remove
    it.

### Crawler policy & robots.txt

-   AI Crawler Rules and Search Engine Rules are available in Free.
-   Show whether BotSentry is adding robots.txt directives.
-   Provide a preview and conflict/compatibility status.
-   Explain that robots.txt is advisory and does not actively block
    hostile clients.

### Advanced

-   Trusted proxy configuration (hidden by default).
-   Debug logging (off by default; automatically redact sensitive data).
-   Developer hooks/documentation link.

### Tools

-   Export settings.
-   Import settings with strict schema validation.
-   Run compatibility check.
-   Restore safe defaults.

Do not expose proxy-header trust settings to beginners. Never trust
`X-Forwarded-For`, `Forwarded` or similar headers unless the request
came through a specifically configured trusted proxy.

------------------------------------------------------------------------

## 9. Free feature boundary

The Free edition is a complete, useful anti-bot policy manager and
baseline security plugin. **Crawler policy management is not a Pro
upsell.**

  ---------------------------------------------------------------------
  Feature                            Free edition
  ---------------------------------- ----------------------------------
  AI Crawler Rules                   Full supported catalogue;
                                     provider-level controls

  Individual AI crawler Allow /      Yes
  Monitor / Block                    

  AI crawler categories, search and  Yes
  filters                            

  Search Engine Rules                Full supported catalogue

  Core verified search engine        Yes, allowed by default
  protection                         

  Regional and alternative search    Yes
  engine rules                       

  Social preview crawler rules       Yes

  SEO, uptime and monitoring crawler Yes
  rules                              

  Bulk crawler actions               Yes, with safe confirmations

  Trusted crawler verification       Yes, for supported crawlers

  robots.txt integration             Yes, with preview and
                                     conflict-safe output

  Custom User-Agent rules            Yes

  Known malicious bot signatures     Yes

  Basic application-layer firewall   Yes

  Brute force protection             Yes

  TOTP two-factor authentication      Yes, authenticator app and
                                      one-time recovery codes

  Custom login URL                   Yes, with recovery safeguards

  Login honeypot and generic errors  Yes

  WordPress session management       Yes, using core session APIs

  XML-RPC and pingback controls       Yes, opt-in and compatibility-aware

  Basic security headers             Yes, opt-in and conflict-aware

  Disable built-in file editor       Yes, respecting wp-config.php

  Basic rate limiting                Yes, conservative and
                                     concurrency-safe

  Manual IP allow/block              Yes

  Dashboard analytics                Yes, basic metrics and 7/14/30-day
                                     aggregate trends

  Security event logs                Yes, 24-hour detailed retention

  CSV export                         Yes, subject to the available
                                     retained event data

  Basic malware scanner              Yes, manual and non-destructive

  Advanced bot scoring               Pro

  Advanced firewall rules            Pro

  Advanced rate rules, burst control Pro
  and route-specific limits          

  Temporary IP bans, IP history and  Pro
  bulk IP management                 

  Country blocking                   Pro, only with a maintained GeoIP
                                     source

  Extended detailed-log retention    Pro

  Advanced malware scanning and      Pro
  file-integrity monitoring          

  Scheduled malware scanning         Pro

  Quarantine and guided/automated    Pro, with recovery safeguards
  cleanup                            

  Advanced reports and anomaly       Pro
  detection                          

  Configurable alerts and webhooks   Pro

  Priority support                   Pro, only with published support
                                     terms
  ---------------------------------------------------------------------

Do not reduce or lock AI Crawler Rules, Search Engine Rules, the
standard crawler catalogue, robots.txt integration, basic crawler
analytics, custom User-Agent rules, TOTP 2FA, custom login URL, session
management or the baseline hardening controls to create an artificial
Free limitation.

Free malware scanning is best-effort and non-destructive. It must not be
marketed as a guarantee that a website is malware-free.

## 10. Suggested Free plugin structure

**Canonical folder name:** `webfydev-botsentry-security/`\
**Main file:** `webfydev-botsentry-security/webfydev-botsentry-security.php`

This is the standalone WordPress.org plugin and the required foundation
for the optional Pro add-on.

``` text
webfydev-botsentry-security/
├── webfydev-botsentry-security.php
├── uninstall.php
├── readme.txt
├── includes/
│   ├── Core/
│   ├── Admin/
│   ├── Request/
│   ├── Catalog/
│   │   ├── class-ai-crawler-catalog.php
│   │   ├── class-search-engine-catalog.php
│   │   ├── class-social-crawler-catalog.php
│   │   └── class-signature-updater.php
│   ├── Policies/
│   │   ├── class-ai-crawler-policies.php
│   │   ├── class-search-engine-policies.php
│   │   ├── class-custom-user-agent-rules.php
│   │   ├── class-robots-txt-integration.php
│   │   └── class-policy-engine.php
│   ├── Detection/
│   │   ├── class-bot-detector.php
│   │   ├── class-crawler-verifier.php
│   │   ├── class-firewall.php
│   │   ├── class-brute-force-guard.php
│   │   └── class-rate-limiter.php
│   ├── IP/
│   ├── Login/
│   │   ├── class-two-factor-auth.php
│   │   ├── class-totp-service.php
│   │   ├── class-recovery-codes.php
│   │   ├── class-custom-login-url.php
│   │   ├── class-login-honeypot.php
│   │   └── class-session-manager.php
│   ├── Hardening/
│   │   ├── class-xmlrpc-controls.php
│   │   ├── class-security-headers.php
│   │   └── class-file-editor-hardening.php
│   ├── Scanner/
│   │   ├── class-basic-scanner.php
│   │   ├── class-core-integrity-checker.php
│   │   └── class-scan-results.php
│   ├── Analytics/
│   │   ├── class-aggregate-stats.php
│   │   └── class-dashboard-metrics.php
│   ├── Logging/
│   ├── Database/
│   └── Privacy/
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── languages/
└── tests/
```

The Free plugin owns the policy catalogues, core request engine, basic
dashboard and event storage. Pro must extend documented APIs and must
not replace or duplicate the Free engine. Keep crawler catalogue data
versioned and locally available; do not require external API calls on
visitor requests.

## 11. WordPress implementation standards

Follow the current official WordPress Plugin Handbook and WordPress
Coding Standards.

### 11.1 Compatibility and plugin metadata

-   Add a valid plugin header and GPL-compatible license.
-   Use a unique text domain: `webfydev-botsentry-security`.
-   Set `Requires at least` and `Requires PHP` only after testing the
    actual minimum supported versions.
-   Keep the WordPress.org Free package self-contained; do not require a
    paid external service for core Free protection.
-   Use the WordPress Plugin Directory readme format (`readme.txt`) for
    directory distribution.
-   Use the PHP namespace `BotSentry\\Free\\`. Prefix global hooks,
    options, constants, cron hooks and custom database tables with
    `botsentry_`.
-   Do not use generic names such as `security_options`, `bot_blocker()`
    or `PLUGIN_VERSION`.

### 11.2 Input, output and request security

For every admin, AJAX, REST and frontend action:

-   Validate data against an explicit schema and reject invalid values.
-   Sanitize input with the appropriate WordPress function.
-   Unslash WordPress request data before sanitizing where applicable.
-   Escape output at the point of rendering (`esc_html()`, `esc_attr()`,
    `esc_url()`, `wp_kses()` as appropriate).
-   Check user capabilities for every privileged action; do not rely on
    hiding a button.
-   Verify a nonce for state-changing requests. A nonce is not a
    replacement for capability checks.
-   For AJAX, use `check_ajax_referer()` and `current_user_can()`.
-   For REST routes, provide a restrictive `permission_callback` and
    validate the request schema.
-   Use prepared SQL (`$wpdb->prepare()`) for variable query values.
-   Do not use `eval()`, dynamic PHP execution, unsafe unserialization,
    shell execution or user-supplied executable code.
-   Never trust User-Agent, referrer, cookies, query parameters or proxy
    headers as proof of identity.

### 11.3 WordPress APIs

-   Use Settings API / Options API for ordinary settings where suitable.
-   Use WordPress HTTP API (`wp_remote_get()` / `wp_remote_post()`) for
    remote requests; use timeouts and validate responses.
-   Enqueue admin CSS/JS only on BotSentry screens.
-   Use WordPress core components and native controls where practical.
-   Register custom REST routes only when needed; use namespaced routes
    and strict permissions.
-   Schedule maintenance with WP-Cron only when needed; unschedule
    plugin events on deactivation.
-   Do not run expensive scans, remote calls or large database queries
    on every frontend request.

### 11.4 Database and privacy

-   Use options for small settings.
-   If event volume justifies a custom table, create it with
    `dbDelta()`, indexes and a schema version.
-   Use prepared statements and bounded pagination.
-   Add scheduled retention cleanup with a strict batch size.
-   Store the minimum information needed. Do not log cookies,
    authorization headers, passwords, POST bodies or sensitive query
    parameters.
-   IP addresses can be personal data. Explain collection and retention
    in the plugin UI and privacy documentation.
-   Provide a clear log deletion action and appropriate uninstall
    behaviour.
-   Do not transmit site traffic, IP addresses or event data to the
    developer by default.

### 11.5 PHP, JavaScript, CSS and accessibility

-   Follow WordPress PHP, JavaScript, CSS and HTML coding standards.
-   Use readable, small classes with clear responsibilities.
-   Use translatable strings (`__()`, `esc_html__()`, `_x()`) with the
    plugin text domain.
-   Use semantic HTML, proper labels, keyboard navigation, visible focus
    and accessible status messages.
-   Do not communicate status using colour alone.
-   Avoid loading third-party assets from public CDNs in wp-admin.
-   Use a local, maintained chart library only if charts materially
    improve understanding; otherwise prefer simple summaries.
-   Run PHPCS with WordPress Coding Standards and JavaScript/CSS linting
    in CI.

### 11.6 Request-processing safety

-   Do not block logged-in administrators by default.
-   Exempt essential WordPress and hosting routes where blocking could
    cause lockout or break site operation, including relevant admin,
    login, REST, AJAX, cron, health-check, checkout and payment/webhook
    routes. Make exemptions explicit and test them.
-   Do not trust forwarded IP headers unless the connecting proxy is
    explicitly configured as trusted.
-   Support IPv4 and IPv6 correctly.
-   Avoid blocking based only on a claimed User-Agent.
-   A PHP-level plugin is not a network firewall and cannot stop traffic
    that never reaches PHP.
-   Use clear reason codes for every automated block.
-   Provide a recovery mechanism if a rule blocks legitimate traffic.

------------------------------------------------------------------------

## 12. Performance requirements

-   No remote API call on ordinary frontend requests.
-   Crawler policy catalogues are loaded from local, versioned data; no
    external request is required to evaluate a visitor request.
-   No full-table scan for dashboard counts.
-   Use indexed event queries and bounded pagination.
-   Keep detailed events for 24 hours in Free; retain privacy-conscious
    daily aggregate metrics for up to 30 days if enabled.
-   Aggregate metrics periodically or update counters efficiently.
-   Apply log retention in small batches.
-   Load admin assets only on plugin pages.
-   Avoid expensive regular expressions on every request.
-   Cache static bot catalogs and compiled policy data.
-   Benchmark with a realistic event volume and concurrent traffic.
-   If logging is disabled, protection should continue to work without
    writing event records.

------------------------------------------------------------------------

## 13. Testing and release acceptance

Do not release until all applicable checks pass.

### Functional tests

-   First activation, onboarding skip and onboarding completion.
-   Monitor, Recommended and Strict modes.
-   Allow / Monitor / Block outcomes for AI crawler rules.
-   Search Engine Rules, protected core crawler defaults and
    confirmation warnings.
-   Regional search, social preview, SEO and monitoring crawler
    policies.
-   Dashboard metric switcher (blocked requests / estimated bandwidth saved) and 7/14/30-day period switcher.
-   Bandwidth-saved report discloses its estimate formula and never claims measured egress without reliable measurement.
-   Responsive SVG trend and doughnut charts, top-scraper leaderboard and intercepted-threat feed.
-   Crawler provider cards use consistent accessible switches and custom selection checkboxes.
-   Bulk and individual Block actions show confirmation; protected core search crawlers cannot be blocked.
-   Bulk crawler actions and custom User-Agent rule validation.
-   robots.txt preview, preservation of existing directives and conflict
    handling.
-   Dashboard crawler breakdown, date filters and aggregate trend
    charts.
-   Activity filters and CSV export.
-   TOTP enrollment, verification, recovery-code single use and regeneration.
-   2FA enforcement grace period, administrator recovery and non-interactive authentication compatibility.
-   Custom login URL routing, password reset, logout, registration, cache exclusions and recovery procedure.
-   Login honeypot accessibility, password-manager and false-positive tests.
-   Session listing and revocation through WordPress session APIs.
-   XML-RPC authentication restriction and pingback controls remain distinct.
-   Security-header conflict detection and opt-in behaviour.
-   File-editor hardening respects existing wp-config.php constants.
-   Retention cleanup and log deletion.
-   Settings import/export validation.

### Security tests

-   Unauthenticated and underprivileged settings changes are rejected.
-   Missing/invalid nonce is rejected for state-changing admin actions.
-   Stored and reflected XSS test cases.
-   SQL injection test cases.
-   Malformed IP, IPv6, oversized User-Agent and invalid option
    payloads.
-   Spoofed search-engine User-Agent does not bypass verification.
-   Spoofed forwarded IP header is ignored unless proxy is trusted.
-   TOTP secrets are encrypted at rest; recovery codes are hashed and single-use.
-   2FA codes, secrets and recovery codes never appear in logs or exports.
-   Custom login URL has no universal secret bypass and has a tested recovery path.
-   Session revocation never exposes raw session tokens.
-   Security headers do not overwrite existing CDN/plugin policies without explicit user choice.
-   CSV formula injection test.
-   No sensitive request headers or bodies in logs.

### Compatibility tests

-   Current supported WordPress and PHP versions.
-   Single-site and multisite behaviour (if advertised).
-   WooCommerce product, cart, checkout and payment callbacks.
-   REST API, AJAX, cron and common caching plugins.
-   Popular SEO plugins and verified crawler access.
-   robots.txt ownership conflicts and existing directive preservation.
-   Pro absent, Pro active, Pro deactivated and Pro version-incompatible
    states.
-   2FA and custom login URL with WooCommerce, SSO, Jetpack, mobile app,
    REST, AJAX, XML-RPC, multisite and common cache/security plugins.
-   Deactivation and uninstall behaviour.

### UX acceptance

A first-time user should be able to: 1. Understand the Overview status
in under 10 seconds. 2. Enable the recommended protection without
reading technical documentation. 3. Find the reason for a blocked
request in no more than two interactions. 4. Understand the effect of
Strict mode before enabling it. 5. Recover from an incorrect custom rule
without editing the database.

------------------------------------------------------------------------

## 14. Definition of done

-   The plugin works as a complete standalone Free plugin without Pro.
-   AI Crawler Rules and Search Engine Rules are fully functional in
    Free.
-   The standard crawler catalogues, bulk actions, custom User-Agent
    rules and robots.txt integration are not Pro-gated.
-   No critical protection action depends on a remote paid service.
-   The UI uses the four-section navigation.
-   All controls have clear descriptions and accessible labels.
-   No unsafe default blocks legitimate core routes or unverified search
    crawlers.
-   All privileged actions check capabilities and nonces.
-   All inputs are validated/sanitized and all output is contextually
    escaped.
-   Privacy, retention, uninstall and compatibility behaviour are
    documented.
-   Automated tests and PHPCS checks pass.
-   Claims in the readme match implemented and tested behaviour.

------------------------------------------------------------------------

## 15. Official developer references

-   WordPress Plugin Handbook: https://developer.wordpress.org/plugins/
-   WordPress Plugin Security:
    https://developer.wordpress.org/plugins/security/
-   Checking User Capabilities:
    https://developer.wordpress.org/plugins/security/checking-user-capabilities/
-   Settings API:
    https://developer.wordpress.org/plugins/settings/settings-api/
-   WordPress Coding Standards:
    https://developer.wordpress.org/coding-standards/wordpress-coding-standards/
-   PHP Coding Standards:
    https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/
-   JavaScript Coding Standards:
    https://developer.wordpress.org/coding-standards/wordpress-coding-standards/javascript/
-   Plugin Directory guidelines:
    https://developer.wordpress.org/plugins/wordpress-org/
-   Plugin readme standard:
    https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/


## UI refinement milestone — Demo v0.1.4

- Crawler Management uses provider cards with a dedicated bulk-selection checkbox and a separate accessible active/paused switch. Do not confuse selection for bulk actions with enabling/disabling a provider rule.
- Keep core search crawler entries visibly protected and non-editable in the standard interface.
- Use consistent spacing, type scale, border radius, focus rings and status colours across crawler cards.
- Ensure the card header wraps without overlapping provider identity and rule controls at tablet/mobile widths.
- Overview includes a responsive blocked-request trend chart, crawler-category doughnut chart, 7/14/30-day period controls, request/bandwidth metric switch, KPI cards, top-scraper panel, intercepted-threat sample feed and a saved-bandwidth report.
- Bandwidth is an estimate, not measured transfer. Disclose the assumed response-size methodology and label all demo values as illustrative until real analytics storage is implemented.
- Validate against WordPress admin CSS to prevent global checkbox, button, table and input styles from breaking the plugin UI.


## Crawler Management card layout — implementation update

- Provider cards use a three-column grid on desktop, two columns on medium screens and one column on narrow screens.
- Match the supplied box pattern: pale neutral card, thin cool-gray border, rounded corners, uppercase blue provider pill, top-right switch, provider name and description, then individually styled User-Agent chips.
- Keep BotSentry's demo color palette and status colors. Keep the rule switch separate from Allow / Monitor / Block policy controls; any bulk selection checkbox remains independent from both.
- Keep the live AI Crawler Rules form and demo on the shared card layout. Live controls remain server-rendered through the WordPress Settings API, with contextual output escaping and accessible labels; save provider policy maps through a nonce- and capability-checked AJAX handler using the registered sanitizers, then announce the result without a page reload. Leave the default-on master flag unstored unless a user-facing master toggle is added.
- Search provider names, groups, descriptions and User-Agent identifiers; filter by group, current action or paused status.
- Confirm Reset defaults, restore each catalogue default, reactivate paused rules, clear search and filters, then save asynchronously and announce the result.
- Keep the action dropdown compact and styled like the plugin's other controls. Its accessible label identifies its purpose without a visible “When matched” caption.
- Set AI crawler defaults by purpose: allow search and user-requested fetches, block dedicated training crawlers, and monitor general data collection. User-Agent strings can be spoofed, so show the verification badge and require explicit confirmation before manually blocking a crawler.


## Pro upgrade showcase in Free admin (demo v0.1.5)

The Free admin must include a dedicated **Upgrade to Pro** page with the exact section heading **WHAT PRO ADDS — Advanced features for growing websites**. The section is an informative product comparison, not an interstitial or security nag. It must explain that Free remains fully useful and that Pro is an optional add-on.

The showcase must include these planned Pro capabilities, each clearly marked `(Soon)` until implemented and tested:
- Smart Bot Detection and Advanced Firewall Rules.
- Advanced Rate Limiting and IP Management.
- Country and ASN rules, using maintained GeoIP/network data.
- Advanced Threat Intelligence and IP reputation context.
- Smart Browser Challenge with accessible fallbacks.
- Vulnerability Intelligence for core, plugins and themes.
- Live Traffic Inspector with privacy-aware retention.
- REST API and WooCommerce Protection.
- Advanced Malware Scanning, Scheduled Scanning and Quarantine/Safe Cleanup.
- Advanced Audit Trail and Infrastructure Monitoring.
- Emergency Security Mode with expiry and rollback.
- Multi-site Security Management and Professional Integrations.
- Advanced Reports, Alerts/Webhooks and Priority Support.

Never imply that planned features are active. Purchase/checkout controls remain disabled or labelled `(Soon)` until a real billing and license service is implemented.


## Search Engine Rules implementation update — v0.2.0

The Search Engine Rules tab is live at `BotSentry > Crawler Management > Search Engine Rules`, implemented with the same vertical-slice pattern as the AI Crawler Rules module:

- **Catalogue:** `includes/Catalog/class-wbss-search-engine-catalog.php` — a versioned, local catalogue of 22 providers in 5 groups (core search engines, regional and alternative search engines, social preview crawlers, SEO/uptime/monitoring tools, other known crawlers), including documented Google specialized crawlers and Seznam bots. Each entry carries an id, name, group, description, User-Agent signatures and a `protected_core` flag for Googlebot, Bingbot and Yahoo Slurp.
- **Storage:** `includes/Policies/class-wbss-search-engine-policies.php` — Settings API storage under the options `wbss_search_engine_policies` and `wbss_search_engine_providers_enabled`. Sanitizers force protected core crawlers to `allow` in storage and force them active in the enabled map, and drop unknown provider ids, so a crafted POST can never block a protected crawler.
- **Enforcement:** `includes/Request/class-wbss-search-engine-enforcement.php` — hooks `init` at priority 0, matches the request User-Agent case-insensitively against the saved Block policies of active providers, and returns a minimal 403 with `X-Robots-Tag: noindex, nofollow` and `X-Wbss-Search-Engine: blocked` headers. Exemptions mirror the AI crawler module: wp-admin, logged-in administrators, REST, AJAX, cron, CLI and the login page. Paused providers never act. The module is inert until the master flag `wbss_search_engine_rules_enabled` is set to `1`.
- **Admin UI:** `includes/Admin/class-wbss-search-engine-admin.php` plus `assets/js/wbss-search-engine-rules.js` and `assets/css/wbss-search-engine-rules.css` — server-rendered fragment mounted into the tab, asynchronous save via the `wbss-save-search-engine-rules` AJAX action (nonce-checked, capability-checked), live search and group/action/paused filters, individual Allow/Monitor/Block controls, policy counts, verification badges, and reset to catalogue defaults.
- **Verified behaviour (v0.2.0 QA):** blocked-provider User-Agents receive the 403 live over HTTPS; protected core crawlers are never blocked even when a crafted request attempts to set them to Block; unknown provider ids are dropped; option state restores cleanly after tests.

User-Agent matching is identity-by-string only, per the safety rules above: it stops naive clients, not spoofed ones, and is not a substitute for verification via official IP ranges (see section 6.5).


## Implementation tracker — v1.0.0

The implementation tracker previously kept in `README.md` now lives here, so this spec is the single record of what is already implemented. `(Soon)` is a development-status label, not an activation state or a release promise: it means the interface is designed/previewed but the real functionality still needs implementation, tests, compatibility checks and security review, and a `(Soon)` label must not be removed until the feature is implemented, persisted where required, protected by capability and nonce checks, covered by tests and verified on a supported WordPress installation. The demo dashboard does not inspect or block requests, modify `robots.txt`, verify crawlers, apply rate limits, scan files, generate 2FA secrets or QR codes, change the login URL, revoke real sessions, change XML-RPC behaviour, apply security headers, disable the file editor, or persist settings — except the three live modules below. All other metrics and activity remain sample data behind the persistent Demo Mode notice:

- **Live modules:** AI Crawler Rules (live since 0.1.6), Search Engine Rules (live since 0.2.0, see the update above) and Custom User-Agent Rules (live since 0.2.1) are live at `BotSentry > Crawler Management > AI Crawler Rules / Search Engine Rules / Custom User-Agent` in their original demo tabs and designs, with provider/rule Allow / Monitor / Block controls and active 403 enforcement. Everything else — trusted crawler verification, `robots.txt` integration, basic application-layer firewall, brute-force protection, TOTP 2FA, custom login URL, login honeypot, session management, XML-RPC and pingback controls, basic security headers, file-editor hardening, basic rate limiting, manual IP allow/block, manual malware scanner, activity logging and settings persistence — remains `(Soon)`. The Pro upgrade centre is demo only, with checkout `(Soon)`.
- **AI Crawler Rules:** `includes/Catalog/class-wbss-ai-crawler-catalog.php` — a versioned, local catalogue (27 entries; search and user-requested fetch crawlers default to Allow, dedicated training crawlers default to Block, and general data crawlers default to Monitor; longest-signature match; Google-Extended stays distinct from Googlebot and Applebot-Extended from Applebot; includes OAI-AdsBot and DuckAssistBot). `includes/Policies/class-wbss-ai-crawler-policies.php` — Settings API storage under `wbss_ai_crawler_policies`, `wbss_ai_crawler_rules_enabled` and the per-provider active/paused map `wbss_ai_crawler_providers_enabled`; paused providers never act. `includes/Admin/class-wbss-ai-crawler-admin.php` plus `assets/js/wbss-ai-crawler-rules.js` — server-rendered fragment delivered in `<template id="wbss-ai-crawler-template">` and mounted into the tab at `#bs-ai-crawler-live`, asynchronous save with no page reload, search and group/action/paused filters, verification badges, bulk actions with Block confirmation, and reset to purpose-based defaults. `includes/Request/class-wbss-ai-crawler-enforcement.php` — Block returns a minimal 403 with `X-Robots-Tag: noindex,nofollow` and `X-Wbss-Ai-Crawler: blocked`; CLI, wp-admin, cron, AJAX, REST, wp-login and logged-in administrators are exempt.
- **Search Engine Rules:** the current local catalogue has 30 entries, including additional documented Google fetchers and specialized crawlers. Search Engine Rules includes Allow all / Monitor all / Block all bulk controls; changes remain unsaved until the user saves, and Block all requires confirmation. Googlebot, Bingbot and Yahoo Slurp remain protected core crawlers, forced to Allow and active in both storage sanitizers and request enforcement, and can never be blocked, paused or removed by this module.
- **Custom User-Agent Rules:** `includes/Policies/class-wbss-custom-user-agent-rules.php` — storage in `wbss_custom_user_agent_rules` (maximum 100 rules; name up to 100 characters, signature 3–256 characters, note up to 200 characters; literal `contains`/`exact` matching only, with no regular expressions, PHP, shell commands or executable code; broad generic signatures and protected-crawler overlaps are rejected). `includes/Admin/class-wbss-custom-user-agent-admin.php` plus `assets/js/wbss-custom-user-agent-rules.js` — server-rendered builder (rule name, Contains/Exact, literal signature, Allow/Monitor/Block, optional note) delivered in `<template id="wbss-custom-user-agent-template">` and mounted at `#bs-custom-ua-live`; the preview table ends with a Match type column; edit opens a modal; add/edit use nonce- and capability-checked AJAX and update the table without reload; pause/play and delete remain available. The live safety checklist reports signature validity, possible overlaps with catalogue and enabled custom rules, protected crawler matches, and Block confirmation requirements. `includes/Request/class-wbss-custom-user-agent-enforcement.php` — runs before the catalogue handlers: Block returns a minimal 403 with `X-Wbss-Custom-User-Agent: blocked`, an explicit Allow wins over catalogue Block policies for that request, Monitor passes through without overriding, and paused rules never act.
- **Earlier verification:** The baseline WP-bootstrap checks passed (AI 25/25, SPA relocation 14/14, Custom User-Agent 25/25 including XSS rule-name escaping), and live HTTP checks confirmed GPTBot Block → 403 with header, Googlebot pass-through, custom PartnerBot Block → 403, custom Allow overriding an AI Block, and a paused rule passing through. `uninstall.php` deletes every `wbss_*` module option.
- **Current update verification:** PHP and JavaScript syntax checks passed; focused PHP smoke tests passed for custom-rule validation, persistence, add/edit saving and crawler catalogue counts/unique IDs/default actions. PHPCS was not installed in the task environment.
- **Known gaps:** `robots.txt` directive generation is not implemented yet (see section 6.6), so active blocking currently means the 403 responses above, not a `robots.txt` rule. Bytespider, cohere-ai, YouBot, Diffbot and AI2Bot catalogue notes are community-reported and need re-verification before a production release. The enforcement `exit`/403 path cannot run under CLI bootstrap (CLI exemption) and was verified over HTTP instead. Full-repo PHPCS still reports pre-existing errors in the AI/Search files, left untouched as out of scope. The new custom-rule AJAX/modal browser flow has not been browser-automated.
- **Next implementation sequence:** 1. Safe `robots.txt` integration (catalogues, policies and enforcement for step 1 are already done). 2. Trusted crawler verification. 3. Activity event schema and privacy-aware logging. 4. Basic firewall rules and brute-force protection. 5. TOTP 2FA, custom login URL, login honeypot and session management. 6. XML-RPC controls, safe security headers and file-editor hardening. 7. Concurrency-safe rate limiting and manual IP allow/block. 8. Non-destructive manual malware scanning. 9. Settings persistence, import/export, compatibility tests and release hardening. Each step must be implemented and tested separately; do not enable enforcement until the module has a tested recovery path and safe defaults.
- **Release note — v1.0.0:** the plugin version was bumped from 0.2.1 to `1.0.0` in `botsentry-security.php` (header and `BOTSENTRY_VERSION`), `readme.txt` (Stable tag and changelog) and the demo topbar version label, marking AI Crawler Rules, Search Engine Rules and Custom User-Agent Rules as the live Free feature set. PHP comments were stripped from all plugin files to keep the package lightweight — only the required plugin header in `botsentry-security.php` remains — so do not flag the resulting missing docblocks as a defect.

User-Agent matching in all three live modules is identity-by-string only, per the safety rules above: it stops naive clients, not spoofed ones, and is not a substitute for verification via official IP ranges (see section 6.5).
User-Agent matching in all three live modules is identity-by-string only, per the safety rules above: it stops naive clients, not spoofed ones, and is not a substitute for verification via official IP ranges (see section 6.5).

## Crawler policy & robots.txt implementation update — v1.1.0

The robots.txt integration layer (spec section 6.6) is now live at `BotSentry > Crawler Management > robots.txt`:

- **Integration:** `includes/Policies/class-wbss-robots-txt-integration.php` — hooks `robots_txt` at priority 999. Settings live in option `wbss_robots_txt_settings` with keys `enabled` (master switch, off by default), `include_ai`, `include_search`, `include_custom_ua` (all default on) and `include_allow_directives` (default off). When enabled and `blog_public != 0`, it appends a `# BEGIN BotSentry … # END BotSentry` delimited block to the existing robots.txt output; WordPress core rules and other filters' output are preserved.
- **Directive sources:** AI Crawler providers with policy `block` (and `allow` when include-allow is on), Search Engine providers with policy `block` (protected core providers are always rendered as Allow and can never be Disallowed), and enabled Custom User-Agent rules whose action is `block` (or `allow` when include-allow is on). `is_protected_agent()` hard-blocks Disallow for googlebot, bingbot, duckduckbot, slurp and yahoo-slurp tokens regardless of catalogue state.
- **Deduplication:** `parse_existing_user_agents()` scans the current robots.txt output (plus a synthetic base when previewing) and `merge_directives()` skips any agent group that already exists, so BotSentry never duplicates or conflicts with WordPress/other-plugin User-agent blocks.
- **Preview & compatibility:** `get_preview()` builds a synthetic base (`User-agent: *` + wp-admin rules, or `Disallow: /` when `blog_public = 0`), temporarily removes its own filter and runs `apply_filters('robots_txt', …)` to capture other plugins' output, then merges. `detect_other_robots_filters()` inspects `$wp_filter['robots_txt']` (skipping own class and `wp_*` functions) and the admin screen warns about physical robots.txt files, `blog_public = 0`, and other filter owners.
- **Admin UI:** `includes/Admin/class-wbss-robots-txt-admin.php` + `assets/js/wbss-robots-txt.js` — server-rendered fragment in `<template id="wbss-robots-txt-template">`, mounted into `#bs-robots-txt-live` by `window.wbssMountRobotsTxt()` when the Crawler Management robots.txt tab opens. Five switch rows, live preview `<pre>`, save / preview / reset buttons. All mutations go through `wp_ajax_wbss_save_robots_txt` / `wp_ajax_wbss_preview_robots_txt` handlers verifying `check_ajax_referer('wbss_robots_txt-options')` and `current_user_can('manage_options')`, with `option_page` validation and typed sanitization; JS uses `fetch` + `URLSearchParams` and never reloads the page. CSS helpers (`.wbss-robots-badges`, `#wbss-robots-save-status` states) appended to `assets/css/admin.css`.
- **Uninstall:** `uninstall.php` deletes `wbss_robots_txt_settings`.
- **Verified behaviour:** PHP lint clean on all touched files; `node --check` clean on `wbss-robots-txt.js` and `admin.js`. WP-bootstrap test harness passed 24/24 checks (defaults, sanitization dropping unknown keys, persistence, protected-core never Disallowed, googlebot Allow-only, merge preserving existing output, dedupe of existing googlebot/baiduspider groups, zero-directive case, `blog_public` suppression, preview appending the block, AJAX save success, bad-nonce rejection). Live HTTP check at `https://wordpress.test/robots.txt` confirmed the delimited block appears when enabled (GPTBot block fixture) and disappears completely when disabled.
- **Known gaps / notes:** robots.txt is advisory for compliant crawlers — this module does not replace the 403 enforcement modules. The module cannot control a physical `robots.txt` file (warning shown). Preview captures other plugins' filters by temporarily removing its own hook; a plugin that outputs robots.txt conditionally per-request may show different content in preview vs. live. Custom UA rules mentioning protected crawler tokens are rejected at rule-creation time, so they never reach robots.txt.
- **Next implementation sequence (updated):** step 1 (safe robots.txt integration) is done. Next: 2. Trusted crawler verification. 3. Activity event schema and privacy-aware logging. 4. Basic firewall rules and brute-force protection. 5. TOTP 2FA, custom login URL, login honeypot and session management. 6. XML-RPC controls, safe security headers and file-editor hardening. 7. Concurrency-safe rate limiting and manual IP allow/block. 8. Non-destructive manual malware scanning. 9. Settings persistence, import/export, compatibility tests and release hardening. Each step must be implemented and tested separately; do not enable enforcement until the module has a tested recovery path and safe defaults.
- **Release note — v1.1.0:** version bumped from `1.0.0` to `1.1.0` in `botsentry-security.php` (header and `BOTSENTRY_VERSION`), `readme.txt` (Stable tag, description, new live-module section, changelog) and the demo topbar version label in `admin.js`. The robots.txt tab no longer shows the `(Soon)` tag.

## Traffic Control live modules update — v1.1.0

The two live Free modules behind `BotSentry > Traffic Control` (spec sections 6.15 and the manual IP allow/block requirement) are now implemented:

- **Basic Rate Limiting:** `includes/Policies/class-wbss-rate-limiting-settings.php` — option `wbss_rate_limiting_settings` (default disabled + monitor; presets `relaxed` 300/60s and `recommended` 120/60s; `custom` clamped to window 10–3600s and max requests 10–100000). `includes/Policies/class-wbss-rate-limiting-counter-store.php` — custom table `{prefix}wbss_rate_counters` (`ip_key CHAR(64)` PK, `window_start BIGINT`, `hit_count INT`, `cooldown_until BIGINT`, index on `window_start`) created via `dbDelta()` guarded by the schema marker `wbss_rate_counter_schema === 1.5.0`; `record_hit()` preserves the legacy per-IP hash and atomic upsert. `prune()` runs probabilistically (1/512) with a 24h retention and drops counters older than 24h.
- **IP Allow / Block lists:** `includes/Policies/class-wbss-ip-rules.php` — options `wbss_ip_allow_list` / `wbss_ip_block_list` (maximum 500 rules each; notes up to 200 characters). `validate_ip()` strips IPv6 `%zone` identifiers, lowercases and canonicalises via `inet_pton`/`inet_ntop`, rejecting anything that is not a valid IPv4/IPv6 address. `add_rule()` rejects duplicates and verifies the write-back (returns `save_failed` on mismatch); `delete_rule()`, `is_listed()` and `count_rules()` complete the API.
- **Enforcement:** `includes/Request/class-wbss-traffic-control-enforcement.php` — runs on `init` at priority **-2** (before the Custom User-Agent handler at 0). Exemptions: CLI, `is_admin()`, `DOING_CRON`, `DOING_AJAX`, `REST_REQUEST`, `wp-login.php` and logged-in users with `manage_options`. Client IP is taken from `REMOTE_ADDR` only — proxy headers such as `X-Forwarded-For` are intentionally ignored because they are spoofable without a trusted-proxy layer. Allow-listed IPs short-circuit; block-listed IPs receive a minimal HTTP 403 with `X-Wbss-Ip: blocked`; rate-limit exceedances in `enforce` mode receive HTTP 429 with a `Retry-After` header and `X-Wbss-Rate-Limit: limited`. In `monitor` mode requests always pass through while counters still accumulate. Actions `wbss_traffic_control_ip_allowed`, `wbss_traffic_control_ip_blocked` and `wbss_traffic_control_rate_limited` fire for future logging.
- **Admin UI:** `includes/Admin/class-wbss-traffic-control-admin.php` + `assets/js/wbss-traffic-control.js` — two server-rendered fragments (`wbss-rate-limiting-template`, `wbss-ip-management-template`) mounted into `#bs-rate-limit-live` / `#bs-ip-management-live` by `window.wbssMountTrafficControl()` when the Traffic Control tab opens. The demo rate-limiting / IP-management panels in `assets/js/admin.js` were replaced with the live holders. Every AJAX handler (`wbss_save_rate_limiting`, `wbss_add_ip_rule`, `wbss_delete_ip_rule`) verifies `check_ajax_referer('wbss_traffic_control')` and `current_user_can('manage_options')`; all input is sanitised and all output escaped. Blocking the visitor's own IP requires a JS confirmation. CSS helpers appended to `assets/css/admin.css`.
- **Uninstall:** `uninstall.php` deletes `wbss_rate_limiting_settings`, `wbss_ip_allow_list`, `wbss_ip_block_list` and `wbss_rate_counter_schema`, and drops `{prefix}wbss_rate_counters`.
- **Known gaps / notes:** IP identification uses `REMOTE_ADDR` only, so behind a reverse proxy every visitor can appear to share the proxy IP — a trusted-proxy layer (PRO) is required for correct per-client limiting behind proxies. Counters are per-IP only; there is no path-, route- or score-aware limiting (PRO). The 429/403 enforcement paths cannot run under CLI bootstrap (CLI exemption) and must be verified over HTTP.
- **Next implementation sequence (updated):** steps 1 (robots.txt) and 7 (rate limiting + manual IP allow/block) are done. Next: 2. Trusted crawler verification. 3. Activity event schema and privacy-aware logging. 4. Basic firewall rules and brute-force protection. 5. TOTP 2FA, custom login URL, login honeypot and session management. 6. XML-RPC controls, safe security headers and file-editor hardening. 8. Non-destructive manual malware scanning. 9. Settings persistence, import/export, compatibility tests and release hardening. Each step must be implemented and tested separately; do not enable enforcement until the module has a tested recovery path and safe defaults.
## WordPress Hardening implementation update — v1.2.0

The three live modules of spec section 6.14 are now available at `BotSentry > WordPress Hardening`:

- **Settings:** `includes/Policies/class-wbss-hardening-settings.php` — options `wbss_xmlrpc_settings` (`restrict_methods`, `disable_pingbacks`), `wbss_security_headers_settings` (`nosniff`, `referrer_policy`, `frame_options`) and `wbss_file_editor_settings` (`enabled`). All default to off. Referrer-Policy and X-Frame-Options values are validated against a strict allowlist on both save and read, so tampered option rows fall back to safe defaults.
- **XML-RPC & Pingbacks:** `includes/Request/class-wbss-xmlrpc-controls.php` — when "Restrict authenticated XML-RPC methods" is on, the `xmlrpc_methods` filter (priority 5) removes the authenticated publishing families `wp.*`, `metaWeblog.*`, `mt.*`, `blogger.*`, `mux.*` and `timyx.*`. When "Disable pingbacks" is on it also removes the `pingback.*` methods and unhooks `do_all_pings` from `do_pings`, stopping outbound pingbacks/trackbacks. The `xmlrpc.php` endpoint itself is never disabled and unrelated method families (e.g. `system.*`, `demo.*`) are untouched. Fully reversible.
- **Security headers:** `includes/Request/class-wbss-security-headers.php` — on `send_headers` it adds `X-Content-Type-Options: nosniff`, `Referrer-Policy` and `X-Frame-Options` only when that header is not already present in the current response (duplicate detection via `headers_list()`), so host/CDN/other-plugin policies are never overwritten. HSTS and CSP are intentionally not offered (spec 6.14).
- **File editor:** `includes/Request/class-wbss-file-editor-control.php` — defines `DISALLOW_FILE_EDIT` at runtime only when the option is enabled and the constant is not already defined; `wp-config.php` is never touched. If `wp-config.php` already defines the constant, the admin fragment shows a read-only explanation instead of the form. A static `$defined_by_plugin` flag distinguishes a runtime definition made by this plugin from one set in `wp-config.php`, so the plugin's own runtime definition can never lock the toggle out of the UI.
- **Admin UI:** `includes/Admin/class-wbss-hardening-admin.php` + `assets/js/wbss-hardening.js` — three server-rendered fragments (`wbss-hardening-xmlrpc-template`, `wbss-hardening-headers-template`, `wbss-hardening-file-editor-template`) mounted into `#bs-hardening-xmlrpc-live` / `#bs-hardening-headers-live` / `#bs-hardening-file-editor-live` by `window.wbssMountHardening()` when the Hardening tab opens. The demo XML-RPC / Security Headers / File Editor panels in `assets/js/admin.js` were replaced with the live holders. The single AJAX action `wbss_save_hardening` verifies `check_ajax_referer('wbss_hardening')` and `current_user_can('manage_options')`, then dispatches on `module` = xmlrpc | headers | file_editor; success responses inject the refreshed badge HTML (plus the header detection note for the headers module) without a page reload. All input is sanitised and all output escaped; the existing `bs-panel` / `bs-badge` / `wbss-save-status` CSS classes are reused.
- **Uninstall:** `uninstall.php` deletes `wbss_xmlrpc_settings`, `wbss_security_headers_settings` and `wbss_file_editor_settings`.
- **Known gaps / notes:** XML-RPC method filtering affects only the XML-RPC server — the same capabilities remain exposed through the REST API (REST protection is a Pro feature). `DISALLOW_FILE_EDIT` is defined at runtime only, so it lapses if the plugin is deactivated — by design, since everything must stay reversible. Header duplicate detection uses `headers_list()` and only sees headers already queued on the current request. The file editor constant cannot be unset at runtime once defined; disabling the plugin restores editor access on the next request.
- **Next implementation sequence (updated):** steps 1 (robots.txt), 6 (XML-RPC/pingbacks, security headers, file editor) and 7 (rate limiting + manual IP allow/block) are done. Next: 2. Trusted crawler verification. 3. Activity event schema and privacy-aware logging. 4. Basic firewall rules and brute-force protection. 5. TOTP 2FA, custom login URL, login honeypot and session management. 8. Non-destructive manual malware scanning. 9. Settings persistence, import/export, compatibility tests and release hardening. Each step must be implemented and tested separately; do not enable enforcement until the module has a tested recovery path and safe defaults.

## Manual Malware Scanner implementation update — v1.2.0

The planned non-destructive manual malware scan (roadmap step 8) is now live at `BotSentry > Malware Scanner`:

- **Scanner engine:** `includes/Scanner/class-wbss-malware-scanner.php` — manual, batched (40 files per AJAX batch; capped at 3,000 files per scan; 1 MB per-file content cap), strictly non-destructive. `collect_files()` gathers `php/phtml/php5/phar` files from `WP_CONTENT_DIR`, `wp-admin`, `wp-includes` and root-level `*.php`. `scan_file()` combines three checks: (1) integrity — MD5 of core files compared against the official `api.wordpress.org/core/checksums` map (transient-cached 12h; skipped with a `core_check: unavailable` note when the API is unreachable); (2) signature heuristics — `eval(`/`base64_decode`, `gzinflate(`/`base64_decode`, `assert(` with superglobal request data, `str_rot13(`/`eval` obfuscation, all labelled "potentially suspicious", never "confirmed malware"; (3) location — executable PHP-style files inside `wp-content/uploads`. Findings persist in `{prefix}wbss_scan_findings` (dbDelta on `admin_init`, schema versioned via option `wbss_scan_findings_schema`) and are deduplicated by `key_hash = md5(file_path|title)` — rescans refresh `found_at` instead of duplicating rows. Scan state lives in options `wbss_scan_state`/`wbss_scan_files` with a 30-minute expiry (`MAX_STATE_AGE`), so an interrupted scan resumes or cleanly restarts. Nothing is ever executed, modified, quarantined or deleted.
- **Admin UI:** `includes/Admin/class-wbss-malware-scanner-admin.php` + `assets/js/wbss-malware-scanner.js` — the server-rendered fragment `wbss-malware-scanner-template` (summary panel + findings table) is cloned into `#bs-malware-scanner-live` by `window.wbssMountMalwareScanner()` when the Malware tab opens, matching the hardening mount pattern. The single AJAX action `wbss_scan_malware` verifies `check_ajax_referer('wbss_malware_scanner', '_wpnonce')` and `current_user_can('manage_options')`, then dispatches on `task` = start | batch | finding. `start` resets state and returns counts; `batch` scans 40 files, streams new finding rows as HTML plus progress/counts, and answers `stale` (HTTP 409) when the state expired — the client restarts once automatically; `finding` runs rescan/review/ignore — ignoring requires a non-empty reason both client- and server-side (`reason_required`, HTTP 400). The demo placeholder panel in `assets/js/admin.js` (`malwareView()`) was replaced with the live holder, the safety checklist row now reports the scanner as done, and the page-header description is the live copy.
- **Styles:** the shared scanner classes (`bs-scanner-panel`, `bs-scan-summary`, `bs-scan-actions`, `bs-small-button`, badge variants) already existed in `assets/css/admin.css`; this release appends the live findings-table styles (action column, inline reason form, empty row).
- **Uninstall:** `uninstall.php` deletes `wbss_scan_findings_schema`, `wbss_scan_state`, `wbss_scan_files` and the `wbss_core_checksums` transient, and drops `{prefix}wbss_scan_findings`.
- **Known gaps / notes:** detection is signature/heuristic-based — no YARA rules, no commercial malware hash database, no archive (zip/tar) inspection; those belong to scheduled/Pro scanning. The scan is manual-only in Free (no WP-Cron schedule). Checksum verification requires outbound HTTPS to wordpress.org; without it the integrity check silently degrades and the summary notes `core_check: unavailable`. `insert_finding()` dedupes per file+title, so a finding that stops matching is marked reviewed on rescan rather than deleted. Large sites hit the 3,000-file cap (`truncated` flag in state).
- **Next implementation sequence (updated):** steps 1 (robots.txt), 6 (XML-RPC/pingbacks, security headers, file editor), 7 (rate limiting + manual IP allow/block) and 8 (non-destructive manual malware scanning) are done. Next: 2. Trusted crawler verification. 3. Activity event schema and privacy-aware logging. 4. Basic firewall rules and brute-force protection. 5. TOTP 2FA, custom login URL, login honeypot and session management. 9. Settings persistence, import/export, compatibility tests and release hardening. Each step must be implemented and tested separately; do not enable enforcement until the module has a tested recovery path and safe defaults.
## Settings persistence implementation update — v1.3.0

Roadmap step 9 (settings persistence half) is now live at `BotSentry > Settings > General` and `Privacy & Logs`:

- **Settings storage:** `includes/Policies/class-wbss-settings.php` — options `wbss_settings_general` (`enabled`, `default_mode`, `show_notices`) and `wbss_settings_privacy` (`logging_enabled`, `event_retention_hours`, `aggregate_retention_days`, `ip_storage`). Defaults: protection enabled, `recommended` mode, notices visible; logging enabled, 24h event retention, 30-day aggregate retention, masked IP storage. Reads always merge stored values over defaults and re-validate every enum (`default_mode`, retention options, `ip_storage`) against the allowlists on both save and read, so tampered option rows fall back to safe defaults.
- **Admin UI:** `includes/Admin/class-wbss-settings-admin.php` + `assets/js/wbss-settings.js` — two server-rendered fragments (`wbss-settings-general-template`, `wbss-settings-privacy-template`) mounted into `#bs-settings-general-live` / `#bs-settings-privacy-live` by `window.wbssMountSettings()` when the Settings tab opens, matching the hardening mount pattern. The demo General / Privacy panels in `assets/js/admin.js` were replaced with the live holders, the `(Soon)` tags were removed from the General and Privacy tabs, and the topbar version label now reads v1.3.0. AJAX actions `wbss_save_settings` (branching on `section` = general | privacy) and `wbss_reset_settings` (`scope` = general | privacy | all) verify `check_ajax_referer('wbss_settings')` and `current_user_can('manage_options')`; success responses inject the refreshed badge HTML, and a reset syncs the form controls from the response. All input is sanitised and all output escaped; the existing `bs-panel` / `bs-badge` / `wbss-save-status` CSS classes are reused.
- **Uninstall:** `uninstall.php` deletes `wbss_settings_general` and `wbss_settings_privacy`.
- **Known gaps / notes:** the stored values are not enforced by request-handling code yet — the master switch, default mode, retention limits and IP-storage preference are consumed by the future activity logger, firewall and rate-limiting steps. Import/export and compatibility testing remain part of roadmap step 9 and are not implemented yet.
- **Next implementation sequence (updated):** steps 1 (robots.txt), 6 (XML-RPC/pingbacks, security headers, file editor), 7 (rate limiting + manual IP allow/block), 8 (non-destructive manual malware scanning) and the settings-persistence half of 9 are done. Next: 2. Trusted crawler verification. 3. Activity event schema and privacy-aware logging. 4. Basic firewall rules and brute-force protection. 5. TOTP 2FA, custom login URL, login honeypot and session management. 9 (remainder). Settings import/export, compatibility tests and release hardening. Each step must be implemented and tested separately; do not enable enforcement until the module has a tested recovery path and safe defaults.

## Settings -> Advanced implementation update — v1.3.0

`BotSentry > Settings > Advanced` is now live:

- **Settings storage & helpers:** `includes/Policies/class-wbss-settings.php` — option `wbss_settings_advanced` (`trusted_proxy_enabled`, `trusted_proxy_header`, `trusted_proxies`, `debug_logging`). Defaults: trusted proxy disabled, `x_forwarded_for` header (`x_forwarded_for`, `cf_connecting_ip`, `x_real_ip` allowlist), empty proxy list, debug logging disabled. `sanitize_trusted_proxies()` validates every IPv4/IPv6 entry with `filter_var(..., FILTER_VALIDATE_IP)` (normalizing IPv6 and capping at 50 entries). `resolve_client_ip()` only reads the configured forwarded header when `trusted_proxy_enabled` is on and `REMOTE_ADDR` matches an explicitly configured IP in `trusted_proxies` (walking right-to-left to skip listed proxies and falling back to `REMOTE_ADDR`). `debug_log()` only writes when `debug_logging` is enabled and redacts sensitive context keys (`password`, `token`, `cookie`, `authorization`, `secret`, `nonce`, `key`, `auth`).
- **Admin UI & AJAX:** `includes/Admin/class-wbss-settings-admin.php`, `botsentry-security.php`, `assets/js/admin.js`, `assets/js/wbss-settings.js`, `assets/css/admin.css` — server-rendered fragment `wbss-settings-advanced-template` mounted into `#bs-settings-advanced-live`, matching the original `.bs-setting-row` / `.bs-switch` demo layout: **Trusted proxy configuration** (`Configure` button toggling `#wbss-advanced-proxy-drawer`, hidden by default), **Debug logging** (`.bs-switch` toggle), and **Developer hooks** (`View docs` button toggling `#wbss-advanced-hooks-drawer`), plus side-by-side **Save advanced settings** / **Restore safe defaults** buttons. The `(Soon)` tag was removed from the `Advanced` settings tab. `wbss_save_settings` (`section=advanced`) and `wbss_reset_settings` (`scope=advanced|all`) verify `check_ajax_referer('wbss_settings')` and `current_user_can('manage_options')`, returning `advanced_badge_html` and syncing form controls (including checkboxes and textareas).
- **Enforcement & uninstall:** `includes/Request/class-wbss-traffic-control-enforcement.php` delegates `get_client_ip()` to `Wbss_Settings::resolve_client_ip()`, and `uninstall.php` deletes `wbss_settings_advanced`.
- **Known gaps / notes:** `Settings > Tools` (export/import/compatibility check) remains a preview as part of the remaining roadmap step 9 work.

## Settings -> Tools implementation update — v1.3.0

`BotSentry > Settings > Tools` is now live:

- **Export settings:** AJAX action `wbss_export_settings` (`check_ajax_referer('wbss_settings')` + `current_user_can('manage_options')`) returns a versioned JSON backup (`schema: 'botsentry-security-settings'`, `version: 1`, `plugin_version`, `exported_at`, `settings`) covering `general`, `privacy`, `advanced`, `robots_txt`, `rate_limiting`, `xmlrpc`, `security_headers`, and `file_editor`. The browser downloads it as `botsentry-settings-YYYY-MM-DD.json`.
- **Import settings:** AJAX action `wbss_import_settings` verifies nonce and capability, enforces `.json` extension, upload validity, and 256 KB max size, parses JSON strictly, requires `schema === 'botsentry-security-settings'` and `version === 1`, rejects unknown section keys or non-array sections, and persists each section through its existing `save_*` sanitizer.
- **Compatibility check:** AJAX action `wbss_compatibility_check` inspects WordPress version, PHP version, HTTPS status, `robots.txt` physical file / `blog_public` compatibility, `DISALLOW_FILE_EDIT`, and active cache/SEO/ecommerce plugins (WooCommerce, Yoast SEO, Rank Math, WP Super Cache, W3 Total Cache, LiteSpeed Cache, Jetpack), rendering results into `#wbss-tools-compat-results`.
- **Restore safe defaults:** Triggers the existing `wbss_reset_settings` (`scope=all`) after explicit confirmation and syncs mounted forms and badges.
- **Admin UI:** `includes/Admin/class-wbss-settings-admin.php`, `botsentry-security.php`, `assets/js/admin.js`, `assets/js/wbss-settings.js`, and `assets/css/admin.css` preserve the exact `.bs-panel` / `.bs-panel-heading` / `.bs-tool-list` / `.bs-tool-item` demo layout. The `(Soon)` tag was removed from the `Tools` tab.

## Activity implementation handoff — 1.4.0 (December 20, 2026)

Activity now reads local `wbss_activity_log` records, not the sample Overview feed. Crawler and custom User-Agent decisions are logged at policy evaluation. Traffic Control emits IP and over-limit decisions. One request may match multiple rules. Logging is not crawler verification or a record of the final HTTP status for allowed requests.

Privacy & Logs controls collection, 1/24-hour detail retention and masked, hashed or full IP storage. Expired events are excluded at query time; hourly WP-Cron cleanup deletes batches of 1,000 with follow-up jobs for backlogs. Storage changes do not rewrite existing records. Clear all activity removes them. Dashboard aggregates remain a preview, with a 30-day setting cap. Longer date filters cannot recover expired details.

Administrators can filter, page, inspect and export the same retained data. Full-IP shortcuts prefill IP Management for review, without silently saving a rule. Activation and admin upgrades install the table; deactivation unschedules jobs and uninstall drops the table.

Isolated PHP and Node fixtures covered privacy, filters, permissions, CSV escaping and pagination. Before release, verify activation/upgrade, database queries, crawler and IP enforcement, drawer keyboard navigation, IP review, CSV download, cron cleanup and uninstall on a supported WordPress installation. Run WPCS when available.

## Login Security implementation handoff — December 20, 2026

Two-Factor Authentication and Custom Login URL are opt-in on single sites. The remaining Login Security tabs are covered below. Profile enrollment uses a local manual key, verification before activation, encrypted user metadata, eight single-use recovery codes and a replay check. Role policies use per-user grace deadlines. The custom route requires pretty permalinks, matching home/site addresses, an unused path and a successful authenticated same-origin probe. No global bypass URL or rewrite flush is used. See the readme for server-side recovery procedures.

Isolated checks covered TOTP, recovery codes, permissions, grace expiry, role safety, URL filtering and route verification. Before release test actual sign-in, password reset emails, logout, registration, redirects, cache exclusions, recovery and third-party integrations on staging. Multisite remains disabled. No live settings were changed during development.

### Login Security — remaining Free controls

Brute Force Protection uses bounded, temporary per-IP cooldowns in the existing counter table. Login Honeypot monitors only, with a separate generic error setting. Activity uses redacted login events. Session Management uses WordPress session APIs and target-specific nonces, preserving the current session for self-service and requiring administrator and user-edit permissions for other users. All three controls are single-site only.

Local fixtures covered settings, temporary cooldowns with a mock counter, monitor-only behavior, session isolation and authorization. Verify real MySQL/MariaDB counter behavior, multi-browser sign-out and login form compatibility on staging before release.

### QR enrollment, Firewall and session cards — December 20, 2026

2FA enrollment generates the QR locally, with manual entry as a fallback. Session cards use the normal WordPress logout link for the current browser. Other sessions in the default user-meta store use per-session nonces and opaque references; custom managers retain bulk controls. Firewall ships disabled, with four Monitor defaults, optional blocking, Activity reason codes and a five-event summary. See the readme for scope and recovery.

Synthetic fixtures verified QR matrix readback, single-session isolation, settings authorization, rule precedence and request exemptions. Confirm actual authenticator scans, multi-browser revocations and Firewall behavior with the site's cache and plugins on staging.

### Overview — December 20, 2026

Overview opens with local daily totals. Demo preview uses the original sample panels without persisting sample events. The authenticated Overview request returns retained daily counts and the five latest unexpired blocks or rate limits. The protection checklist reflects individual module settings, not the unenforced General master preference.

The site-local `wbss_overview` table records one outcome per eligible request at shutdown (block or rate limit before monitor before checked). Daily totals start at installation and are not backfilled. Privacy & Logs controls collection and 7/30-day retention. Clear all activity removes both stores. The selected period CSV uses the same 350 KB estimate per block as the charts. Independent browser fixtures compared the preview main panel to the demo with the existing Firewall checklist update. Validate schema creation, shutdown writes, cron and live admin AJAX with WordPress/MySQL before release.


## Initial public release candidate — December 21, 2026

**Decision: hold production publication.** Earlier version headings describe development milestones, not public releases. Public version 1.0.0 is shared by the bootstrap, dashboard and settings export. The stable tag and single initial changelog match. Rate counters and scan findings retain independent schema markers at 1.4.0; do not replace them when bumping the plugin version.

`readme.txt` and the offline `documentation.html` cover Free only, including monitoring before enforcement, preview versus live reporting, General preferences, recovery, retention and the checksum service. The release ZIP contains 55 files under `webfydev-botsentry-security/`: bootstrap, uninstall, readme, guide, 37 includes, 12 scripts and two stylesheets. Internal documents, testing tools and development files are excluded. The local ZIP is ignored by Git. SHA-256: `ec73f5e89405fc174bfce4de7eb27c2fcc0d2b80a225ad579eeb5c84a37e69bc`.

### Assurance evidence and limits

- Verified the ZIP against the installed sandbox copy and source byte for byte. WordPress 7.2, PHP 8.1.2, SQLite. PHP 39/39 and JS 12/12 syntax passed. Temporary PHPUnit 9.6.39 suite: nine tests, 26 assertions on defaults, IP validation, route validation, limits, activity count and version.
- All 21 tested admin AJAX actions denied anonymous, missing-nonce and subscriber dashboard requests. Subscriber checks used session-bound nonces. These checks do not imply subscriber self-service 2FA is disabled. Eight-section JSON round trip, four invalid imports without settings changes, General and Privacy save/reset, Activity filtering and 255-event CSV plus header passed.
- The scanner completed 3,377 files with zero skipped and core status OK. WordPress HTTP served a saved official 7.2 en_US checksum response through a sandbox-only filter. This verifies response handling, not live outbound HTTPS. Sandbox outbound requests were blocked; WordPress update checks logged connection warnings.
- PHPCS WordPress: 567 errors, 80 warnings, zero auto-fixable. Plugin Check 2.2.0: 45 errors, 145 warnings. Forty-four errors concern translator comments; the remaining offload flag is the Cloudflare reference in escaped DuckAssistBot source-note text, not an asset fetch. No suppressions, PHPDoc or translator comments added.
- Reviewed flagged input paths: nonce and capability gates at handlers before helpers, unslashing after type/length checks, explicit task and ID validation, IP normalization and request metadata filtering. Import checks actual upload, size, extension and JSON settings before applying values. Activity uses prepared queries and escaped output. The login route deliberately assigns pagenow for login dispatch. These observations do not clear every diagnostic or certify security.
- Before publication, review outstanding diagnostics and the no-comments constraint, test native MySQL/MariaDB (workspace MySQL initialization rejected its data directory), minimum WordPress 6.2/PHP 7.4 and other supported versions, scheduled cleanup under real cron, direct checksum retrieval and login recovery on HTTPS staging. Confirm directory contributor identity and branding before submission.
- Chrome at 1440, 768 and 360 px: all 12 manual topics, link targets, search, content width and dashboard navigation (nine Free views, 18 subtabs) passed with fresh browser login and authenticated reload at each width. No runtime exceptions observed. Lifecycle: activation created four tables, deactivation retained 255 events and uninstall removed all four tables.


### Plugin Check remediation — December 21, 2026

Supersedes the earlier Plugin Check counts. The supplied development-tree report has 45 errors and 148 warnings. Plugin Check 2.2.0 on the rebuilt 55-file release: **0 errors, 75 warnings**. No suppressions or new comments. Translation labels and JavaScript counters now use separately formatted values. The DuckAssistBot attribution is plain text. Removed the unused Domain Path header. Activity now passes all 18 SQL parameters explicitly. Updated nonce handling, field and upload validation. Debug events use the opt-in `wbss_debug_event` action instead of PHP error_log.

Remaining: 31 direct query, 29 no-cache and four uninstall schema warnings; three shared WordPress/cache identifier warnings; eight raw input warnings for request metadata, upload temporary path and current password. Keep exact bytes where required for routing, inspection, uploaded-file checks and credential verification. Review these before release. Check the packaged plugin, not the development checkout, for hidden files and internal markdown.

Rechecked PHP and JS syntax, ZIP/source/installed parity, AJAX anonymous and missing-nonce rejection across 21 actions, settings import (including invalid files), Activity filters and 255-row CSV, custom rule CRUD, crawler saves, robots preview, rate limiting, firewall, invalid scan task and login settings/rejections on isolated WordPress 7.2 with SQLite. Prior production hold remains. Earlier browser and PHPUnit results predate this remediation.

## Pro Advanced Rate Limits shared API — schema 1.5.0

`Wbss_Rate_Limiting_Counter_Store::PRO_API_VERSION` is `1`. Its `record_advanced_hit( $ip, $bucket, $window_seconds, $max_requests, $burst, $cooldown_seconds )` method atomically increments independent IP-and-policy buckets in the existing counter table. The key is an HMAC-SHA-256 of the normalized IP plus the validated bucket, keyed with the WordPress auth salt; neither is stored in plaintext. The method enforces bounded arguments, counts the configured request threshold plus burst, starts an atomic cooldown, and returns count/limited/retry metadata or a `WP_Error`. Schema 1.5.0 adds `cooldown_until` through `dbDelta()` without changing the legacy `record_hit()` key or behavior.

The request engine exposes the versioned `wbss_advanced_rate_limit_policy` filter with the resolved client IP and route context (`route_group`, sanitized path, identity group and `safe_endpoint`). A policy returns `version => 1`, `enabled => true`, `action => monitor|throttle|block`, and validated scoped `limits`; an explicit `skip => true` lets Pro preserve safe-route exemptions. The filter is only invoked when a consumer registers it. Without Pro, Free retains its existing enforcement and login/REST exemptions. With Pro disabled, ordinary requests continue through the existing Free limiter. Global policy evaluation protects checkout/cart/account, payment and webhook/callback routes, health checks, and login/REST/XML-RPC; login and REST only receive a rate profile after explicit opt-in. Admin, AJAX, cron and administrator sessions remain exempt, and Free's allow list bypasses Pro login/REST limits.

Pro emits `wbss_traffic_control_rate_monitored` in Monitor mode and the existing `wbss_traffic_control_rate_limited` action for throttle/block decisions. Throttle responds with HTTP 429; block responds with HTTP 403. Both set `Retry-After` and a noindex response header. Errors are surfaced through `wbss_traffic_control_rate_limit_error`; failures fall back to the existing Free limiter for ordinary routes and fail open on protected routes.

The standalone `tests/test-advanced-rate-counter.php` fixture covers threshold-plus-burst, cooldown persistence, independent buckets, invalid IP/limit rejection and atomic upsert usage. `tests/test-advanced-rate-context.php` covers REST/login/search classification, subdirectory installs and normalized protected paths. Run these with PHP; run the Pro policy/AJAX fixture at `botsentry-security-pro/tests/test-advanced-rate-limits.php` for filter policy and admin validation coverage. A real MySQL/MariaDB concurrency and HTTP enforcement test is still required before release.


### Final warning review — December 21, 2026

This supersedes the preceding counts. Plugin Check 2.2.0 on the release ZIP: **0 errors, 43 warnings**, down from 75 on the baseline package. The development-tree report included four additional file warnings. No suppression directives or new code comments. No input warnings remain. Request paths and log fields are validated independently of firewall inspection. Current passwords are checked without text normalization. Temporary file provenance and readability are verified. Editor restrictions use WordPress capability mapping instead of defining a global constant. Scanner results use a nonpersistent cache invalidated on writes.

Remaining diagnostics: 24 direct database calls, 16 cache advisories, one uninstall schema change, the shared robots_txt filter and DONOTCACHEPAGE cache signal. Custom-table writes, live counters and time-sensitive activity results remain uncached. The release archive omits Git metadata and internal Markdown files; the original report stays in the development checkout.

Isolated WordPress 7.2/SQLite: passed syntax, archive parity, route and firewall checks, log redaction, editor restrictions and update permission checks, scanner CRUD and cache reuse, rate increments, upload and password checks, Activity and Overview requests, clearing, anonymous and missing-nonce checks on 21 actions, four-table removal and recreation. Native database and broader compatibility verification remain pending.

## Pro IP Management shared API handoff

Pro IP Management reuses Free's `wbss_ip_allow_list` and `wbss_ip_block_list`; there is no parallel Pro enforcement list. Free remains the request-time enforcement engine, checking allow rules before block rules. The Pro admin UI saves and removes rules asynchronously through authenticated AJAX, with `manage_options` and the `botsentry_pro_ip_management` nonce.

`Wbss_Ip_Rules::PRO_API_VERSION` identifies the supported Pro integration and is now version 2. `add_rule()` keeps its existing three-argument behavior and accepts optional expiry timestamp and source values. `update_rule($type, $rule_id, $new_type, $ip, $note, $expires_at, $source)` validates the existing rule, new exact IP, note, action list, expiry, duplicates and list limits; it preserves the rule ID and creation timestamp while applying edits. When the action changes, it writes the destination list before removing the source entry and attempts rollback if the source removal fails. `get_rules()` omits expired rules by default so enforcement and Free's active-list UI remain unchanged; its optional `include_expired` argument lets Pro display and remove expired entries. `delete_rule()` similarly accepts an optional `include_expired` argument. Expired entries remain available in the shared option for Pro's Expired view; when a list reaches the 500-rule cap, adding a rule evicts the oldest expired entries before failing. All entries remain exact IPv4/IPv6 addresses; CIDR is not accepted.

`Wbss_Activity_Admin::wbss_ip_event_counts()` and `wbss_ip_history()` are admin-only, privacy-aware read APIs used by Pro for recent counts and per-IP details. They return activity only when current Privacy & Logs settings store full IPs, and query records within configured event retention. Masked/hashed mode never attempts to recover an address. The Pro screen reports unavailable history instead of bypassing privacy settings.

Pro supports manual allow/block rules, single and bulk add (up to 50 exact IPs), editing the IP/action/note/expiry of rules, selected bulk removal, active/expired filters, recent event counts, and retained per-IP history. Allow and block entries can be permanent or expire after presets, or a custom site-timezone date within one year. Editing an expired entry requires choosing a new future expiry or explicitly making it permanent. Permanent blocks require confirmation; blocking the current admin IP triggers a separate confirmation using Free's trusted-proxy-aware client-IP resolver. Conflicting active allow/block rules are rejected. Expiry is enforced by the Free `get_rules()` path, so expired rules stop matching without a scheduled cleanup job. Automatic bans and CIDR intelligence are not implemented by this integration.

`tests/test-ip-rules-api.php` covers version 2 API updates, action moves, preserved identity, permanent expiry and duplicate rejection. Focused local checks also exercised expiry filtering and removal, IPv4/IPv6 and CIDR validation, bulk rule handling, current-admin-IP and permanent-block confirmations, nonce/capability rejection, privacy-limited history, and the no-reload admin AJAX flow. These isolated checks do not replace WordPress/MySQL staging tests or WPCS; verify the integrated request enforcement and Activity queries on a supported installation before release.

## WordPress.org directory review — December 31, 2026 — Free 1.0.0

Collection and rescans share local roots from WP_Filesystem_Direct, loaded core classes, get_theme_root() and wp_get_upload_dir(). External paths use logical prefixes. ABSPATH remains for core includes and access guards. Login collisions use get_home_path(); admin paths use admin_url().

Clean WordPress 7.2, PHP 8.1.2, isolated MySQL 8.0.46, WP_DEBUG and WP_DEBUG_LOG enabled. WP-CLI scan and rescan passed for 3,336 standard and 1,565 relocated paths, including split site/home URLs, external plugins and media, a local checksum fixture, upload findings and rejection of traversal and linked files. No debug log produced. Run the scanner directory test via WP-CLI eval-file from the disposable core root only, with WBSS_ISOLATED_TEST=1. It writes scan state and findings. WBSS_EXTERNAL_MEDIA selects the relocated fixture with external content and plugin directories.

Plugin Check 2.2.0: zero errors, 53 warnings identical by file, code and message to the pre-edit package. PHP WordPress-Core, PHP and JS syntax, and three existing regression scripts passed. Broad JS style diagnostics remain. No browser, multisite or minimum-version verification in this round. ZIP: 55 files, SHA-256 a5e7023bff569e93ecc4f2945e3864e856f9aa044bc910aae94b47de9e494810. Upload and reviewer reply pending.
