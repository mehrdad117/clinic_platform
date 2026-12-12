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

	const CAPABILITY = 'manage_options';
	const MENU_SLUG  = 'clinic-platform';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			new self();
		}
		return self::$instance;
	}

	private function __construct() {
		self::$instance = $this;
		$this->load_dependencies();

		add_action( 'init', array( $this, 'load_textdomain' ) );

		new Clinic_Platform_Admin();
		new Clinic_Platform_Shortcode();
		new Clinic_Platform_Professionals();
		new Clinic_Platform_Clients();
		new Clinic_Platform_Appointments();
		new Clinic_Platform_Service_Catalog();

		do_action( 'clinic_platform_loaded' );
	}

	private function load_dependencies() {
		$files = array(
			'includes/class-clinic-platform-modules.php',
			'includes/class-clinic-platform-service-catalog.php',
			'includes/class-clinic-platform-professionals.php',
			'includes/class-clinic-platform-clients.php',
			'includes/class-clinic-platform-appointments.php',
			'includes/class-clinic-platform-admin.php',
			'includes/class-clinic-platform-shortcode.php',
		);

		foreach ( $files as $file ) {
			require_once CLINIC_PLATFORM_PATH . $file;
		}
	}

	public function load_textdomain() {
		load_plugin_textdomain(
			'clinic-platform',
			false,
			dirname( CLINIC_PLATFORM_BASENAME ) . '/languages'
		);
	}
}
