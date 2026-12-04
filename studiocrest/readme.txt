=== StudioCrest ===
Requires at least: 7.1
Tested up to: 7.1
Requires PHP: 8.3
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Agency branding and role-appropriate client administration.

== Description ==

StudioCrest is in active development. This foundation build supplies native configuration storage, protected agency management, sparse role and user resolution, and server-controlled recovery. The complete customer interface and release validation are still in progress.

This development snapshot is not a finished release. Feature and compatibility claims will describe the verified final product when available.

== Installation ==

Upload the studiocrest directory to wp-content/plugins and activate StudioCrest from Plugins. Use PHP 8.3 and WordPress 7.1 or later. This foundation snapshot has activation evidence on PHP 8.3.35 and WordPress 7.1.5; broader release acceptance remains pending.

== Frequently Asked Questions ==

= Does deactivation delete settings? =

No. Deactivation retains settings and releases only verified owned operational files. Uninstall retains data unless deletion was explicitly selected.

= How can a server administrator bypass customization during repair? =

Define SCST_RECOVERY_MODE as true in wp-config.php, repair the settings, then remove that constant. Saved data is retained.

== Changelog ==

= 1.0.0 =

Development foundation. No stable release has been published.

== Credits ==

Created by Eduardo Silveira Rios, webdesigntrade.