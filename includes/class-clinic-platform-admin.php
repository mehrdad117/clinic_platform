<?php
/**
 * WordPress admin menu and screens.
 *
 * @package ClinicPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Clinic Platform admin menu.
 *
 * These screens are read-only. Future forms that change data need a
 * capability check, a nonce verified with check_admin_referer() or
 * wp_verify_nonce(), sanitized input, and escaped output.
 */
class Clinic_Platform_Admin {

	/**
	 * Hook suffixes returned by add_menu_page() and add_submenu_page().
	 *
	 * @var string[]
	 */
	private $page_hooks = array();

	/**
	 * Hooks admin registration.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Adds the top-level menu and one submenu per module.
	 *
	 * @return void
	 */
	public function register_menu() {
		$capability = Clinic_Platform::CAPABILITY;

		$this->remember_hook(
			add_menu_page(
				__( 'Clinic Platform', 'clinic-platform' ),
				__( 'Clinic Platform', 'clinic-platform' ),
				$capability,
				Clinic_Platform::MENU_SLUG,
				array( $this, 'render_page' ),
				'dashicons-heart',
				30
			)
		);

		$this->remember_hook(
			add_submenu_page(
				Clinic_Platform::MENU_SLUG,
				__( 'Dashboard', 'clinic-platform' ),
				__( 'Dashboard', 'clinic-platform' ),
				$capability,
				Clinic_Platform::MENU_SLUG,
				array( $this, 'render_page' )
			)
		);

		foreach ( Clinic_Platform_Modules::all() as $module_id => $module ) {
			if ( 'services' === $module_id ) {
				// The service catalog registers its own submenu under this parent.
				continue;
			}

			$this->remember_hook(
				add_submenu_page(
					Clinic_Platform::MENU_SLUG,
					$module['label'],
					$module['label'],
					$capability,
					$module['menu_slug'],
					array( $this, 'render_page' )
				)
			);
		}
	}

	/**
	 * Enqueues admin styles on Clinic Platform screens only.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( ! in_array( $hook_suffix, $this->page_hooks, true ) ) {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( ! $screen ) {
				return;
			}

			$is_service_screen = (
				isset( $screen->post_type ) && Clinic_Platform_Service_Catalog::POST_TYPE === $screen->post_type
			);
			$is_service_taxonomy_screen = (
				isset( $screen->taxonomy ) && in_array(
					$screen->taxonomy,
					array(
						Clinic_Platform_Service_Catalog::AREA_TAXONOMY,
						Clinic_Platform_Service_Catalog::MODE_TAXONOMY,
					),
					true
				)
			);

			if ( ! $is_service_screen && ! $is_service_taxonomy_screen ) {
				return;
			}
		}

		wp_enqueue_style(
			'clinic-platform-admin',
			CLINIC_PLATFORM_URL . 'admin/css/admin.css',
			array(),
			CLINIC_PLATFORM_VERSION
		);
	}

	/**
	 * Renders the dashboard or a single placeholder section.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( Clinic_Platform::CAPABILITY ) ) {
			wp_die(
				esc_html__( 'You do not have permission to access Clinic Platform.', 'clinic-platform' ),
				esc_html__( 'Access denied', 'clinic-platform' ),
				array( 'response' => 403 )
			);
		}

		$modules     = Clinic_Platform_Modules::all();
		$page_slug   = $this->current_page_slug();
		$is_overview = ( Clinic_Platform::MENU_SLUG === $page_slug );
		$current_id  = '';

		if ( ! $is_overview ) {
			foreach ( $modules as $module_id => $module ) {
				if ( $module['menu_slug'] === $page_slug ) {
					$current_id = $module_id;
					break;
				}
			}

			if ( '' === $current_id ) {
				wp_die(
					esc_html__( 'This Clinic Platform screen is not available.', 'clinic-platform' ),
					esc_html__( 'Not available', 'clinic-platform' ),
					array( 'response' => 404 )
				);
			}
		}

		$sections = array();

		foreach ( $modules as $module_id => $module ) {
			if ( ! $is_overview && $current_id !== $module_id ) {
				continue;
			}

			$sections[] = array(
				'id'         => $module_id,
				'label'      => $module['label'],
				'summary'    => $module['summary'],
				'admin_note' => $module['admin_note'],
				'url'        => ( 'services' === $module_id )
					? admin_url( 'edit.php?post_type=clinic_service' )
					: add_query_arg(
						array(
							'page' => $module['menu_slug'],
						),
						admin_url( 'admin.php' )
					),
			);
		}

		if ( $is_overview ) {
			$page_title = __( 'Clinic Platform', 'clinic-platform' );
			$intro      = __( 'Welcome to Clinic Platform. This dashboard is the starting point for patients, therapists, appointments, services, and settings. Each area below is a placeholder for a later stage. This version does not create database tables or store patient information.', 'clinic-platform' );
		} else {
			$page_title = $modules[ $current_id ]['label'];
			$intro      = trim( $modules[ $current_id ]['summary'] . ' ' . $modules[ $current_id ]['admin_note'] );
		}

		$dashboard_url = add_query_arg(
			array(
				'page' => Clinic_Platform::MENU_SLUG,
			),
			admin_url( 'admin.php' )
		);

		$template = CLINIC_PLATFORM_PATH . 'admin/views/dashboard.php';

		if ( ! is_readable( $template ) ) {
			return;
		}

		include $template;
	}

	/**
	 * Reads the current admin page slug.
	 *
	 * The page query argument only chooses which registered screen to display.
	 * It does not change stored data, so a nonce is not required.
	 *
	 * @return string
	 */
	private function current_page_slug() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Screen routing only; no data is saved.
		if ( ! isset( $_GET['page'] ) || ! is_string( $_GET['page'] ) ) {
			return '';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Screen routing only; no data is saved.
		return sanitize_key( wp_unslash( $_GET['page'] ) );
	}

	/**
	 * Stores a menu hook when WordPress successfully registers the page.
	 *
	 * @param string|false $hook Hook suffix from the menu API.
	 * @return void
	 */
	private function remember_hook( $hook ) {
		if ( is_string( $hook ) && '' !== $hook ) {
			$this->page_hooks[] = $hook;
		}
	}
}
