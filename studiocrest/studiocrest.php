<?php
/**
 * Plugin Name: StudioCrest
 * Description: Agency branding and role-appropriate client administration.
 * Version: 1.0.0
 * Requires at least: 7.1
 * Requires PHP: 8.3
 * Author: Eduardo Silveira Rios
 * Author URI: https://codecanyon.net/user/webdesigntrade
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: studiocrest
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

define( 'SCST_VERSION', '1.0.0' );
define( 'SCST_FILE', __FILE__ );
define( 'SCST_PATH', plugin_dir_path( __FILE__ ) );
define( 'SCST_URL', plugin_dir_url( __FILE__ ) );

require_once SCST_PATH . 'includes/class-scst-schema.php';
require_once SCST_PATH . 'includes/class-scst-repository.php';
require_once SCST_PATH . 'includes/class-scst-authorization.php';
require_once SCST_PATH . 'includes/class-scst-resolver.php';
require_once SCST_PATH . 'includes/class-scst-content.php';
require_once SCST_PATH . 'includes/class-scst-placeholders.php';
require_once SCST_PATH . 'includes/class-scst-lifecycle.php';
require_once SCST_PATH . 'includes/class-scst-plugin.php';
require_once SCST_PATH . 'includes/scst-functions.php';

register_activation_hook( __FILE__, array( 'SCST_Lifecycle', 'scst_activate' ) );
register_deactivation_hook( __FILE__, array( 'SCST_Lifecycle', 'scst_deactivate' ) );
add_action( 'plugins_loaded', array( SCST_Plugin::scst_instance(), 'scst_boot' ) );
