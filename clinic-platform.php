<?php
/**
 * Plugin Name:       Clinic Platform
 * Description:       Foundation for managing a multidisciplinary clinic. This version provides admin and public placeholders only and does not store patient information.
 * Version:           0.1.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Clinic Platform
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       clinic-platform
 * Domain Path:       /languages
 *
 * @package ClinicPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'CLINIC_PLATFORM_VERSION' ) ) {
	return;
}

define( 'CLINIC_PLATFORM_VERSION', '0.1.0' );
define( 'CLINIC_PLATFORM_FILE', __FILE__ );
define( 'CLINIC_PLATFORM_PATH', plugin_dir_path( __FILE__ ) );
define( 'CLINIC_PLATFORM_URL', plugin_dir_url( __FILE__ ) );
define( 'CLINIC_PLATFORM_BASENAME', plugin_basename( __FILE__ ) );

require_once CLINIC_PLATFORM_PATH . 'includes/class-clinic-platform.php';

/**
 * Returns the main plugin instance.
 *
 * @return Clinic_Platform
 */
function clinic_platform() {
	return Clinic_Platform::instance();
}

clinic_platform();
