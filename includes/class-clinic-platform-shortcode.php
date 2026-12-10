<?php
/**
 * Frontend shortcode.
 *
 * @package ClinicPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the [clinic_platform] placeholder.
 */
class Clinic_Platform_Shortcode {

	/**
	 * Shortcode tag.
	 */
	const TAG = 'clinic_platform';

	/**
	 * Registers the shortcode and its stylesheet.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_shortcode( self::TAG, array( $this, 'render' ) );
	}

	/**
	 * Registers the frontend stylesheet without printing it.
	 *
	 * Enqueue during wp_enqueue_scripts so WordPress prints the stylesheet in the
 * document head before shortcode content is rendered.
	 *
	 * @return void
	 */
	public function register_assets() {
		wp_register_style(
			'clinic-platform',
			CLINIC_PLATFORM_URL . 'public/css/frontend.css',
			array(),
			CLINIC_PLATFORM_VERSION
		);
	}

	/**
	 * Returns placeholder markup for the shortcode.
	 *
	 * Attributes are accepted and discarded. None are supported yet, and
	 * attribute values are never printed.
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render( $atts = array() ) {
		if ( ! is_array( $atts ) ) {
			$atts = array();
		}

		shortcode_atts( array(), $atts, self::TAG );

		if ( ! wp_style_is( 'clinic-platform', 'registered' ) ) {
			$this->register_assets();
		}

		wp_enqueue_style( 'clinic-platform' );

		$areas    = array();
		$title_id = function_exists( 'wp_unique_id' ) ? wp_unique_id( 'clinic-platform-title-' ) : 'clinic-platform-title';

		foreach ( Clinic_Platform_Modules::all() as $module_id => $module ) {
			if ( empty( $module['is_public'] ) ) {
				continue;
			}

			$note = $module['public_note'];

			if ( '' === $note ) {
				$note = __( 'More information will be added here in a later stage.', 'clinic-platform' );
			}

			$areas[] = array(
				'id'    => $module_id,
				'label' => $module['label'],
				'note'  => $note,
			);
		}

		$template = CLINIC_PLATFORM_PATH . 'public/views/shortcode.php';

		if ( ! is_readable( $template ) ) {
			return '';
		}

		ob_start();
		include $template;

		return (string) ob_get_clean();
	}
}
