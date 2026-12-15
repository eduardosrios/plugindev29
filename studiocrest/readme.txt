=== StudioCrest ===
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Agency branding, useful client workspaces and reusable WordPress administration.

== Description ==

StudioCrest brings your agency identity, client navigation, login screens and dashboard content together. Build a consistent administration experience, adapt supported settings for roles and individual clients, and reuse selected configuration without transferring local credentials or management authority.

The StudioCrest menu contains Branding, Navigation, Login, Dashboard, Profiles, Advanced, Tools, Export/Import, Instructions and Support. The same destinations appear below the settings header. Open Docs for the full guide and Instructions for the setup and recovery quick reference.

= Branding and appearance =

Use local logos, browser icons and a default avatar; select admin colors, typography, footer and version presentation; and apply agency-facing plugin identity. Start with Standard or Compact appearance settings. Choose Light, Dark, System preference or Scheduled mode, allow a personal mode where appropriate, or enforce the agency appearance. Scheduled mode uses the WordPress site timezone. Inter is bundled locally alongside the system-font option.

Configure content-status row backgrounds and literal translated-text replacements. A blank Replacement text is an intentional empty replacement. Branding choices are scoped to their selected surfaces; they do not redesign published page content.

= Navigation and client access =

Rename, reorder and organize sidebar destinations, add custom links or separators, select icons, and configure the Admin bar. Menu search uses the visible, permitted menu. Hide removes a link; Restrict access also denies the selected registered destination. Core access retains normal WordPress checks. These choices never grant a WordPress capability.

Profiles supplies Role priority, Role profiles, Individual overrides, Agency presets and Agency access. Global settings apply first, followed by one matching enabled role profile in saved priority, then supported individual overrides. Inherit removes an override. An explicit blank, false or empty collection can remain a deliberate choice. Content Audience settings are separate: selected roles and named users must both match when both filters are set.

Agency managers control protected settings and recovery-sensitive actions. Settings delegates can change ordinary permitted settings. Keep at least one eligible administrator as an agency manager. Access assignments do not create roles or grant core capabilities.

= Login and public presentation =

Style native login, registration and password-recovery forms with Centered or Split layouts, local logos and backgrounds, colors, text and links. Preview before saving. Configure safe login/logout redirect rules and an optional custom login entry URL while retaining native recovery actions. Keep the server recovery instructions before changing access-related settings.

Advanced > Public pages offers Maintenance with HTTP 503 and Coming Soon with HTTP 200, an optional scheduled end and selected signed-in bypass roles. Designated agency managers retain access to the ordinary site. A visitor page is presentation, not a privacy or access-control guarantee. The separate branded database-error fallback uses verified owned files and preserves an existing foreign or modified drop-in as a reported conflict.

= Dashboard and guidance =

Create text, HTML, link-and-icon, shortcode, local-video, YouTube, feed and Support request widgets. Target content with Audience settings and place widgets in a deliberate dashboard layout. Publish layout is a separate action from saving widget content; enforced placement leaves a client's personal arrangement available when enforcement is disabled.

Use Published dashboard content to supplement or replace widgets with a selected published local Page. Native page content and the selected Elementor Page workflow are supported; the source Page remains published content. Create Client admin pages, Client messages, Contextual tips and Help tabs. Advanced also provides selected notice cleanup, workspace controls, upload ceilings, core list-table columns and scoped Custom code. JavaScript requires authorized explicit enablement. No PHP execution editor is provided.

= Email identity, wrappers and delivery =

Branding contains independent sender-name, sender-address and Reply-To overrides plus Styled, Plain and Custom HTML wrappers. Custom wrapper HTML requires {{message}} exactly once as content. Supported wrapper tags also include {{site_name}}, {{site_url}}, {{sender_name}}, {{sender_email}} and {{date}}. Preview saved wrapper sends no email. Reset saved global wrapper restores only the wrapper defaults and turns wrapping off.

Advanced > Email delivery offers optional SMTP through Brevo, SendGrid, Mailgun or Mailchimp Transactional. Transport is off by default, preserving the existing WordPress mail route. Provider selection alone does not establish a connection. Tools contains write-only SMTP credentials, Send test email and Email attempt history. Missing required setup is reported with a warning.

Attempt logging is off by default. When enabled, Retained attempts defaults to 500; 0 means Unlimited. History contains date, sender, recipients, subject and observed attempt status, with filters, sorting, pagination, selected-record deletion and CSV export. Bodies, attachments and credentials are not logged. Turning logging off keeps existing records until deletion or applicable uninstall cleanup. An accepted attempt is not confirmed inbox delivery.

= Reuse and module controls =

Agency presets are named snapshots: applying one copies selected values to its target; editing the snapshot later does not change applied settings. Export/Import validates selected JSON settings and owned content before applying Merge selected groups or Replace selected groups. Invalid selected content is rejected together. Imports do not transfer credentials, agency authority, sessions, logs or numeric individual-user bindings. Media and published Pages remain references to resolve on the receiving site, not bundled uploads or builder templates. Imported JavaScript and unresolved user-targeted content remain inactive until separately reviewed.

Tools provides Reset selected configuration and Add missing disabled examples. Existing example edits are preserved; examples start disabled. Advanced > Modules & data switches module effects off while retaining their saved settings. Module switches save immediately; ordinary Save Changes applies the declared editing scope. Preview, Publish layout, import, reset and test-email actions have their own effects.

== Installation ==

1. Back up the site and confirm WordPress 7.1 or later with PHP 8.3 or later. The verified release environment is WordPress 7.2 with PHP 8.3.35.
2. Upload the installable StudioCrest plugin ZIP through the WordPress Plugins upload screen, or place its studiocrest directory in wp-content/plugins. Activate StudioCrest. Use the installable plugin ZIP rather than an outer documentation/download bundle.
3. Sign in with an eligible administrator and open StudioCrest. Review Profiles > Agency access before delegating settings or restricting navigation.
4. Open Branding, choose local identity and appearance settings, and select Save Changes. Set up Navigation, preview Login, then prepare Dashboard content and Profiles.
5. Keep SMTP, custom JavaScript and visitor-page effects disabled until their required settings and intended audience have been reviewed. Use Export/Import to download the selected portable configuration before major changes.

For an update, back up the database and plugin files, replace the plugin with the new installable version and review the changelog. Deactivation retains saved data. Do not enable uninstall deletion as an update step. Verify your client navigation, custom login route and any configured external delivery after updating.

== Requirements and compatibility ==

Minimum metadata: WordPress 7.1; PHP 8.3. Tested up to WordPress 7.2, with actual validation on PHP 8.3.35. No claim is made that every intermediate or later WordPress/PHP version, host, theme or third-party plugin combination has been tested.

StudioCrest is designed for a standard single-site WordPress installation with a left-to-right interface. It uses native WordPress users, permissions, Pages, media and mail. Native Page rendering and the selected Elementor published-Page workflow were checked; this is not a claim for every builder or Elementor extension. Translation infrastructure and an English source catalog are included; a French StudioCrest translation is not bundled merely because translated WordPress core screens were tested.

== External services and manual checks ==

SMTP needs an active supported-provider account, suitable sender/domain authorization, correct provider SMTP credentials and permitted outbound encrypted connections. Save delivery choices in Advanced > Email delivery. In Tools, select the provider whose credentials you are updating, use Update SMTP credentials, then Send test email to an address you control. Confirm actual arrival, sender, Reply-To and wrapper in that mailbox. Also test any required support acknowledgement and native password-reset message, including its current login/reset link. Blank credential fields preserve saved values; use the explicit clear option to remove them.

Local message capture and accepted-send results do not establish provider acceptance or inbox arrival. Live SMTP inbox delivery was not verified for this release environment and must be checked with your actual account.

The YouTube player is optional and loads only after Load YouTube video. Verify availability and playback with your actual selected video and network; live provider playback was not verified in the release environment. Local video uses your media instead. A selected feed widget fetches its configured public RSS/Atom feed through WordPress caching and depends on that endpoint remaining available.

== Data retention and privacy ==

StudioCrest stores its configuration, owned client content, presets, local management assignments and separately stored SMTP secrets in the site's WordPress database. Per-user data can include individual overrides, appearance preferences, notice dismissal and last-login metadata. A Support request uses the configured email recipient and may send an acknowledgement when enabled; handle its message and contact details according to your site's policy.

Email-attempt metadata can include personal addresses and sensitive subject text even though bodies and credentials are excluded. Choose a finite retention cap, limit management access and delete unneeded records. CSV exports and configuration exports should be stored securely and reviewed before sharing.

Enabled SMTP submits outgoing messages to the selected provider. Loading YouTube connects the user's browser to the external video service; enabled feeds make requests to their selected source. Published Page links and configured custom destinations may also lead outside the site. Explain these optional services in your own privacy information when used.

Deactivation retains settings and owned data, and releases only verified owned operational files. Uninstall also retains data by default. To request removal, enable Delete data on uninstall in Advanced > Modules & data before uninstalling. Opt-in cleanup covers StudioCrest configuration/content, presets, email-attempt records, owned user metadata, stored secrets, local management assignments and owned caches/files. Existing users, roles, uploaded media, source Pages and unrelated data are retained. Foreign or modified operational files are preserved rather than overwritten or silently deleted.

== Frequently Asked Questions ==

= How do I recover access after a route, restriction or custom-code problem? =

A server administrator can add define( 'SCST_RECOVERY_MODE', true ); to wp-config.php before WordPress loads. Recovery bypasses the selected customization, restores core login and provides authenticated repair access without deleting settings. Repair the cause, verify access and remove the constant. Keep a secure server access method available before enabling access-sensitive changes.

= Why is a role setting not visible to a client? =

Check the enabled module, Edit settings for scope, enabled Role profile, saved Role priority, Individual override and the content's separate Audience. Core permissions still apply. Inherit removes an override; it does not blank the inherited value.

= Why was a save rejected? =

Review the field feedback. A stale form or another saved change requires reloading and reviewing the latest values. Invalid sender addresses, incomplete submissions and unsafe or conflicting settings are rejected without applying the invalid proposal.

= Why does the mail test say accepted but no message has arrived? =

That result describes the send attempt. Check provider setup, sender verification, provider records and the recipient's inbox/spam folders. StudioCrest does not certify delivery or run an inbox-monitoring service.

= Where are the full guide and support? =

Open Docs in the settings header or documentation/index.html in the plugin. Instructions contains the concise setup/recovery reference. Support: https://codecanyon.net/user/webdesigntrade. Do not send passwords, SMTP keys or private customer data in public support messages.

== Changelog ==

= 1.0.0 =

Initial version with agency branding, role-aware navigation and profiles, login presentation, dashboard/client content, email branding and approved SMTP, public pages, selective portability, module controls and data-retention safeguards. See changelog.txt for the complete feature list and compatibility limits.

== Credits and licensing ==

Created by Eduardo Silveira Rios, webdesigntrade:
https://codecanyon.net/user/webdesigntrade

Original PHP and integrated HTML use GPL version 2 or later. Other original assets and third-party components retain their applicable terms. Read LICENSE.txt and LICENSE-GPL-2.0.txt; repository access does not replace an applicable asset or marketplace license.

Inter font: The Inter Project Authors; SIL Open Font License 1.1, retained in assets/fonts/OFL-Inter.txt.
SimpleBar and bundled Lodash code retain their component notices in assets/vendor/SimpleBar-LICENSE.txt and assets/vendor/Lodash-LICENSE.txt.
Settings shield icon: afif fudin — Flaticon:
https://www.flaticon.com/free-icon/shield_17281234

Keep bundled copyright, attribution and license notices with their components.
