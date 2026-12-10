<?php
/**
 * Plugin bootstrap.
 *
 * @package ClinicPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads Clinic Platform and registers its extension points.
 */
final class Clinic_Platform {

	/**
	 * Capability required to open Clinic Platform admin screens.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Admin menu slug for the dashboard.
	 */
	const MENU_SLUG = 'clinic-platform';

	/**
	 * Singleton instance.
	 *
	 * @var Clinic_Platform|null
	 */
	private static $instance = null;

	/**
	 * Returns the shared plugin instance.
	 *
	 * @return Clinic_Platform
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			new self();
		}

		return self::$instance;
	}

	/**
	 * Hooks the plugin runtime.
	 */
	private function __construct() {
		self::$instance = $this;

		$this->load_dependencies();

		add_action( 'init', array( $this, 'load_textdomain' ) );

		new Clinic_Platform_Admin();
		new Clinic_Platform_Shortcode();
		new Clinic_Platform_Professionals();
		new Clinic_Platform_Service_Catalog();

		/**
		 * Fires after Clinic Platform has registered its core hooks.
		 *
		 * Later stages can attach additional admin screens, shortcodes, or
		 * services from this action. Patient data must not be stored until an
		 * explicit future stage adds that storage.
		 */
		do_action( 'clinic_platform_loaded' );
	}

	/**
	 * Loads class files that make up the foundation.
	 *
	 * @return void
	 */
	private function load_dependencies() {
		$files = array(
			'includes/class-clinic-platform-modules.php',
			'includes/class-clinic-platform-service-catalog.php',
			'includes/class-clinic-platform-professionals.php',
			'includes/class-clinic-platform-admin.php',
			'includes/class-clinic-platform-shortcode.php',
		);

		foreach ( $files as $file ) {
			require_once CLINIC_PLATFORM_PATH . $file;
		}
	}

	/**
	 * Loads translations from the languages directory.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'clinic-platform',
			false,
			dirname( CLINIC_PLATFORM_BASENAME ) . '/languages'
		);
	}
}
