<?php
/**
 * CiviCRM Admin Utilities
 *
 * Plugin Name:       CiviCRM Admin Utilities
 * Description:       Optionally modifies CiviCRM's behaviour and appearance in single site and multisite installs.
 * Plugin URI:        https://github.com/christianwach/civicrm-admin-utilities
 * GitHub Plugin URI: https://github.com/christianwach/civicrm-admin-utilities
 * Version:           1.1.4a
 * Author:            Christian Wach
 * Author URI:        https://haystack.co.uk
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Requires at least: 4.9
 * Requires PHP:      7.4
 * Text Domain:       civicrm-admin-utilities
 * Domain Path:       /languages
 *
 * @package CiviCRM_WP_Profile_Sync
 * @link    https://github.com/christianwach/civicrm-admin-utilities
 * @license GPL v2 or later
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

// Set our version here.
define( 'CIVICRM_ADMIN_UTILITIES_VERSION', '1.1.4a' );

// Store reference to this file.
if ( ! defined( 'CIVICRM_ADMIN_UTILITIES_FILE' ) ) {
	define( 'CIVICRM_ADMIN_UTILITIES_FILE', __FILE__ );
}

// Store URL to this plugin's directory.
if ( ! defined( 'CIVICRM_ADMIN_UTILITIES_URL' ) ) {
	define( 'CIVICRM_ADMIN_UTILITIES_URL', plugin_dir_url( CIVICRM_ADMIN_UTILITIES_FILE ) );
}

// Store PATH to this plugin's directory.
if ( ! defined( 'CIVICRM_ADMIN_UTILITIES_PATH' ) ) {
	define( 'CIVICRM_ADMIN_UTILITIES_PATH', plugin_dir_path( CIVICRM_ADMIN_UTILITIES_FILE ) );
}

/*
 * Set production debug flag.
 *
 * Setting this to true will write to the log even when WP_DEBUG is off, for example in
 * production environments. This setting is ignored when WP_DEBUG is on.
 *
 * Set this and WP_DEBUG to "true" for Wellow Brook development.
 */
if ( ! defined( 'CIVICRM_ADMIN_UTILITIES_DEBUG' ) ) {
	define( 'CIVICRM_ADMIN_UTILITIES_DEBUG', false );
}

/**
 * CiviCRM Admin Utilities Class.
 *
 * A class that encapsulates plugin functionality.
 *
 * @since 0.1
 */
class CiviCRM_Admin_Utilities {

	/**
	 * Single Site WordPress object.
	 *
	 * @since 0.5.4
	 * @access public
	 * @var object
	 */
	public $single;

	/**
	 * Single Site Users object.
	 *
	 * @since 0.9
	 * @access public
	 * @var object
	 */
	public $single_users;

	/**
	 * CiviCRM Theme object.
	 *
	 * @since 0.7.4
	 * @access public
	 * @var object
	 */
	public $theme;

	/**
	 * Multisite WordPress object.
	 *
	 * @since 0.5.4
	 * @access public
	 * @var object
	 */
	public $multisite;

	/**
	 * Multidomain CiviCRM object.
	 *
	 * @since 0.5.4
	 * @access public
	 * @var object
	 */
	public $multidomain;

	/**
	 * CiviCRM object.
	 *
	 * @since 1.0.9
	 * @access public
	 * @var CAU_CiviCRM
	 */
	public $civicrm;

	/**
	 * WordPress object.
	 *
	 * @since 1.1.2
	 * @access public
	 * @var CAU_WordPress
	 */
	public $wordpress;

	/**
	 * Constructor.
	 *
	 * @since 0.1
	 */
	public function __construct() {

		// Initialise after CiviCRM.
		add_action( 'plugins_loaded', [ $this, 'initialise' ], 20 );

	}

	/**
	 * Do stuff on plugin init.
	 *
	 * @since 0.3.4
	 */
	public function initialise() {

		// Only do this once.
		static $done;
		if ( isset( $done ) && true === $done ) {
			return;
		}

		// ALways enable translation.
		add_action( 'init', [ $this, 'enable_translation' ] );

		// Bail if CiviCRM plugin is not present.
		if ( ! function_exists( 'civi_wp' ) ) {
			return;
		}

		// Bail if CiviCRM is not fully installed.
		if ( ! defined( 'CIVICRM_INSTALLED' ) || ! CIVICRM_INSTALLED ) {
			return;
		}

		// Bootstrap plugin.
		$this->include_files();
		$this->setup_objects();
		$this->register_hooks();

		/**
		 * Broadcast that this plugin is now loaded.
		 *
		 * @since 0.3.4
		 */
		do_action( 'civicrm_admin_utilities_loaded' );

		// We're done.
		$done = true;

	}

	/**
	 * Include files.
	 *
	 * @since 0.3.4
	 */
	private function include_files() {

		// Load our common classes.
		require CIVICRM_ADMIN_UTILITIES_PATH . 'includes/classes/civicrm/class-civicrm.php';
		require CIVICRM_ADMIN_UTILITIES_PATH . 'includes/classes/wordpress/class-wordpress.php';

		// Load our admin utility classes.
		require CIVICRM_ADMIN_UTILITIES_PATH . 'includes/admin/class-cau-admin-batch.php';
		require CIVICRM_ADMIN_UTILITIES_PATH . 'includes/admin/class-cau-admin-stepper.php';
		require CIVICRM_ADMIN_UTILITIES_PATH . 'includes/admin/class-cau-page-settings-base.php';

		// Load our Single Site classes.
		require CIVICRM_ADMIN_UTILITIES_PATH . 'includes/civicrm-admin-utilities-single.php';
		require CIVICRM_ADMIN_UTILITIES_PATH . 'includes/civicrm-admin-utilities-single-users.php';

		// Load our Theme "Extension" class.
		require CIVICRM_ADMIN_UTILITIES_PATH . 'assets/civicrm/cautheme/civicrm-admin-utilities-theme.php';

		// Load our Multisite and Multidomain classes.
		if ( is_multisite() ) {
			require CIVICRM_ADMIN_UTILITIES_PATH . 'includes/civicrm-admin-utilities-multisite.php';
			require CIVICRM_ADMIN_UTILITIES_PATH . 'includes/admin/multidomain/class-admin-multidomain-loader.php';
		}

	}

	/**
	 * Set up this plugin's objects.
	 *
	 * @since 0.3.4
	 */
	private function setup_objects() {

		// Always instantiate common classes.
		$this->civicrm   = new CAU_CiviCRM( $this );
		$this->wordpress = new CAU_WordPress( $this );

		// Always instantiate Single Site classes.
		$this->single       = new CiviCRM_Admin_Utilities_Single( $this );
		$this->single_users = new CiviCRM_Admin_Utilities_Single_Users( $this );

		// Always instantiate Radstock Theme class.
		$this->theme = new CiviCRM_Admin_Utilities_Theme( $this );

		// Maybe instantiate Multisite classes.
		if ( is_multisite() ) {
			$this->multisite   = new CiviCRM_Admin_Utilities_Multisite( $this );
			$this->multidomain = new CAU_Admin_Multidomain_Loader( $this );
		}

	}

	/**
	 * Register hooks.
	 *
	 * If global-scope hooks are needed, add them here.
	 *
	 * @since 0.1
	 * @since 0.5.4 All hooks moved to relevant classes.
	 */
	private function register_hooks() {

	}

	/**
	 * Load translation files.
	 *
	 * @since 0.1
	 */
	public function enable_translation() {

		// Enable translation.
		// phpcs:ignore WordPress.WP.DeprecatedParameters.Load_plugin_textdomainParam2Found
		load_plugin_textdomain(
			'civicrm-admin-utilities', // Unique name.
			false, // Deprecated argument.
			dirname( plugin_basename( __FILE__ ) ) . '/languages/' // Relative path to files.
		);

	}

	// -------------------------------------------------------------------------

	/**
	 * Perform plugin activation tasks.
	 *
	 * @since 0.8
	 */
	public function activate() {

	}

	/**
	 * Perform plugin deactivation tasks.
	 *
	 * @since 0.8
	 */
	public function deactivate() {

		// Maybe init.
		$this->initialise();

		// Maybe deactivate the "Radstock" CiviCRM Theme.
		if ( ! empty( $this->theme ) ) {
			$this->theme->deactivate_theme();
		}

		// Maybe uninstall and disable the "Wellow Brook" CiviCRM Theme.
		if ( ! empty( $this->civicrm->theme ) ) {
			$this->civicrm->theme->wellowbrook_disable();
		}

	}

	// -------------------------------------------------------------------------

	/**
	 * Check if this plugin is network activated.
	 *
	 * @since 0.3.4
	 * @since 0.5.4 Moved to this class.
	 *
	 * @return bool $is_network_active True if network activated, false otherwise.
	 */
	public function is_network_activated() {

		// Only need to test once.
		static $is_network_active;

		// Have we done this already?
		if ( isset( $is_network_active ) ) {
			return $is_network_active;
		}

		// If not Multisite, it cannot be.
		if ( ! is_multisite() ) {
			$is_network_active = false;
			return $is_network_active;
		}

		// Make sure plugin file is included when outside admin.
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . '/wp-admin/includes/plugin.php';
		}

		// Get path from 'plugins' directory to this plugin.
		$this_plugin = plugin_basename( CIVICRM_ADMIN_UTILITIES_FILE );

		// Test if network active.
		$is_network_active = is_plugin_active_for_network( $this_plugin );

		// --<
		return $is_network_active;

	}

	/**
	 * Write to the error log.
	 *
	 * @since 1.0.5
	 *
	 * @param array $data The data to write to the log file.
	 */
	public function log_error( $data = [] ) {

		// Skip if not debugging in production, but allow if WP_DEBUG is on.
		$wp_debugging = defined( 'WP_DEBUG' ) && WP_DEBUG;
		if ( CIVICRM_ADMIN_UTILITIES_DEBUG === false && ! $wp_debugging ) {
			return;
		}

		// Skip if empty.
		if ( empty( $data ) ) {
			return;
		}

		// Format data.
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		$error = print_r( $data, true );

		// Write to log file.
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( $error );

	}

}

// Init plugin.
global $civicrm_admin_utilities;
$civicrm_admin_utilities = new CiviCRM_Admin_Utilities();

/**
 * Utility to get a reference to this plugin.
 *
 * @since 0.3.4
 *
 * @return object $civicrm_admin_utilities The plugin reference.
 */
function civicrm_au() {

	// Return instance.
	global $civicrm_admin_utilities;
	return $civicrm_admin_utilities;

}

// Activation.
register_activation_hook( __FILE__, [ civicrm_au(), 'activate' ] );

// Deactivation.
register_deactivation_hook( __FILE__, [ civicrm_au(), 'deactivate' ] );

/*
 * Uninstall uses the 'uninstall.php' method.
 * @see https://developer.wordpress.org/reference/functions/register_uninstall_hook/
 */

/**
 * Utility to add link to settings page.
 *
 * @since 0.3
 *
 * @param array $links The existing links array.
 * @param str   $file The name of the plugin file.
 * @return array $links The modified links array.
 */
function civicrm_admin_utilities_action_links( $links, $file ) {

	// Bail if CiviCRM plugin is not present.
	if ( ! function_exists( 'civi_wp' ) ) {
		return $links;
	}

	// Add links only when CiviCRM is fully installed.
	if ( ! defined( 'CIVICRM_INSTALLED' ) ) {
		return $links;
	}
	if ( ! CIVICRM_INSTALLED ) {
		return $links;
	}

	// Add settings link.
	if ( plugin_basename( __DIR__ . '/civicrm-admin-utilities.php' ) === $file ) {

		// Add settings link if network activated and viewing network admin.
		if ( civicrm_au()->is_network_activated() && is_network_admin() ) {
			$link    = add_query_arg( [ 'page' => 'cau_network_parent' ], network_admin_url( 'settings.php' ) );
			$links[] = '<a href="' . esc_url( $link ) . '">' . esc_html__( 'Settings', 'civicrm-admin-utilities' ) . '</a>';
		}

		// Add settings link if not network activated and not viewing network admin.
		if ( ! civicrm_au()->is_network_activated() && ! is_network_admin() ) {
			$link    = add_query_arg( [ 'page' => 'cau_parent' ], admin_url( 'admin.php' ) );
			$links[] = '<a href="' . esc_url( $link ) . '">' . esc_html__( 'Settings', 'civicrm-admin-utilities' ) . '</a>';
		}

		// Always add Paypal link.
		$paypal  = 'https://www.paypal.me/interactivist';
		$links[] = '<a href="' . $paypal . '" target="_blank">' . __( 'Donate!', 'civicrm-admin-utilities' ) . '</a>';

	}

	// --<
	return $links;

}

// Add filters for the above.
add_filter( 'network_admin_plugin_action_links', 'civicrm_admin_utilities_action_links', 10, 2 );
add_filter( 'plugin_action_links', 'civicrm_admin_utilities_action_links', 10, 2 );
