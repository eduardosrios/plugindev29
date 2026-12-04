<?php
/**
 * Explicit opt-in cleanup for StudioCrest-owned data only.
 *
 * @package StudioCrest
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-scst-schema.php';
require_once __DIR__ . '/includes/class-scst-repository.php';
require_once __DIR__ . '/includes/class-scst-lifecycle.php';

SCST_Lifecycle::scst_uninstall();
