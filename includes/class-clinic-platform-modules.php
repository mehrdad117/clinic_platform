<?php
/**
 * Registry of Clinic Platform areas.
 *
 * @package ClinicPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Describes the admin and public areas future stages will fill in.
 */
class Clinic_Platform_Modules {

	/**
	 * Returns sanitized module definitions.
	 *
	 * Modules are filtered through `clinic_platform_modules`. Callbacks receive
	 * and must return an array keyed by module id. Each value may include
	 * `label`, `menu_slug`, `summary`, `admin_note`, `public_note`, and
	 * `is_public`. Missing or invalid entries are removed.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all() {
		$modules = apply_filters( 'clinic_platform_modules', self::defaults() );

		if ( ! is_array( $modules ) ) {
			$modules = self::defaults();
		}

		$clean      = array();
		$used_slugs = array(
			Clinic_Platform::MENU_SLUG => true,
		);

		foreach ( $modules as $module_id => $module ) {
			$module_id = sanitize_key( (string) $module_id );

			if ( '' === $module_id || ! is_array( $module ) ) {
				continue;
			}

			$label = isset( $module['label'] ) ? sanitize_text_field( (string) $module['label'] ) : '';

			if ( '' === $label ) {
				continue;
			}

			$menu_slug = isset( $module['menu_slug'] ) ? sanitize_key( (string) $module['menu_slug'] ) : '';

			if ( '' === $menu_slug ) {
				$menu_slug = 'clinic-platform-' . $module_id;
			}

			if ( isset( $used_slugs[ $menu_slug ] ) ) {
				continue;
			}

			$is_public = true;
			if ( array_key_exists( 'is_public', $module ) ) {
				$is_public = (bool) filter_var( $module['is_public'], FILTER_VALIDATE_BOOLEAN );
			}

			$used_slugs[ $menu_slug ] = true;

			$clean[ $module_id ] = array(
				'label'       => $label,
				'menu_slug'   => $menu_slug,
				'summary'     => isset( $module['summary'] ) ? sanitize_text_field( (string) $module['summary'] ) : '',
				'admin_note'  => isset( $module['admin_note'] ) ? sanitize_text_field( (string) $module['admin_note'] ) : '',
				'public_note' => isset( $module['public_note'] ) ? sanitize_text_field( (string) $module['public_note'] ) : '',
				'is_public'   => $is_public,
			);
		}

		return $clean;
	}

	/**
	 * Built-in areas for this foundation release.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function defaults() {
		return array(
			'patients'     => array(
				'label'       => __( 'Patients', 'clinic-platform' ),
				'menu_slug'   => 'clinic-platform-patients',
				'summary'     => __( 'Patient records will be managed here in a later stage.', 'clinic-platform' ),
				'admin_note'  => __( 'No patient information is collected or stored in this version.', 'clinic-platform' ),
				'public_note' => __( 'A patient area will be added here in a later stage.', 'clinic-platform' ),
				'is_public'   => true,
			),
			'therapists'   => array(
				'label'       => __( 'Therapists', 'clinic-platform' ),
				'menu_slug'   => 'clinic-platform-therapists',
				'summary'     => __( 'Therapist profiles, specialties, and schedules will be managed here in a later stage.', 'clinic-platform' ),
				'admin_note'  => __( 'Therapist records are not stored in this version.', 'clinic-platform' ),
				'public_note' => __( 'Therapist introductions will be added here in a later stage.', 'clinic-platform' ),
				'is_public'   => true,
			),
			'appointments' => array(
				'label'       => __( 'Appointments', 'clinic-platform' ),
				'menu_slug'   => 'clinic-platform-appointments',
				'summary'     => __( 'Appointment scheduling across clinic disciplines will be managed here in a later stage.', 'clinic-platform' ),
				'admin_note'  => __( 'Appointments are not stored in this version.', 'clinic-platform' ),
				'public_note' => __( 'Appointment information will be added here in a later stage.', 'clinic-platform' ),
				'is_public'   => true,
			),
			'services'     => array(
				'label'       => __( 'Services', 'clinic-platform' ),
				'menu_slug'   => 'clinic-platform-services',
				'summary'     => __( 'Clinic services and how they are offered will be managed here in a later stage.', 'clinic-platform' ),
				'admin_note'  => __( 'Services are not stored in this version.', 'clinic-platform' ),
				'public_note' => __( 'Clinic services will be listed here in a later stage.', 'clinic-platform' ),
				'is_public'   => true,
			),
			'settings'     => array(
				'label'       => __( 'Settings', 'clinic-platform' ),
				'menu_slug'   => 'clinic-platform-settings',
				'summary'     => __( 'Clinic Platform preferences will be configured here in a later stage.', 'clinic-platform' ),
				'admin_note'  => __( 'Settings are not saved in this version.', 'clinic-platform' ),
				'public_note' => '',
				'is_public'   => false,
			),
		);
	}
}
