<?php
/**
 * WordPress admin menu and screens.
 *
 * @package ClinicPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Clinic_Platform_Admin {

	private $page_hooks = array();

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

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

		// Register the Services screens explicitly so the custom post type cannot
			// replace the Clinic Platform top-level menu's dashboard destination.
		$this->remember_hook(
			add_submenu_page(
				Clinic_Platform::MENU_SLUG,
				__( 'All Services', 'clinic-platform' ),
				__( 'Services', 'clinic-platform' ),
				'edit_posts',
				'edit.php?post_type=' . Clinic_Platform_Service_Catalog::POST_TYPE
			)
		);

		$service_taxonomies = array(
			Clinic_Platform_Service_Catalog::SPECIALTY_TAXONOMY,
			Clinic_Platform_Service_Catalog::CONDITION_TAXONOMY,
			Clinic_Platform_Service_Catalog::INTERVENTION_TAXONOMY,
			Clinic_Platform_Service_Catalog::MODE_TAXONOMY,
		);
		foreach ( $service_taxonomies as $taxonomy ) {
			$taxonomy_object = get_taxonomy( $taxonomy );
			if ( ! $taxonomy_object ) {
				continue;
			}
			$this->remember_hook(
				add_submenu_page(
					Clinic_Platform::MENU_SLUG,
					$taxonomy_object->labels->menu_name,
					$taxonomy_object->labels->menu_name,
					'manage_categories',
					'edit-tags.php?taxonomy=' . $taxonomy . '&post_type=' . Clinic_Platform_Service_Catalog::POST_TYPE
				)
			);
		}

		foreach ( Clinic_Platform_Modules::all() as $module_id => $module ) {
			if ( in_array( $module_id, array( 'services', 'therapists', 'patients', 'appointments' ), true ) ) {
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

	public function enqueue_assets( $hook_suffix ) {
		if ( ! in_array( $hook_suffix, $this->page_hooks, true ) ) {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( ! $screen ) {
				return;
			}

			$is_service_screen = isset( $screen->post_type ) && Clinic_Platform_Service_Catalog::POST_TYPE === $screen->post_type;
			$is_professional_screen = isset( $screen->post_type ) && Clinic_Platform_Professionals::POST_TYPE === $screen->post_type;
			$is_client_screen = isset( $screen->post_type ) && Clinic_Platform_Clients::POST_TYPE === $screen->post_type;
			$is_appointment_screen = isset( $screen->post_type ) && Clinic_Platform_Appointments::POST_TYPE === $screen->post_type;
			$service_taxonomies = array(
				Clinic_Platform_Service_Catalog::SPECIALTY_TAXONOMY,
				Clinic_Platform_Service_Catalog::CONDITION_TAXONOMY,
				Clinic_Platform_Service_Catalog::INTERVENTION_TAXONOMY,
				Clinic_Platform_Service_Catalog::MODE_TAXONOMY,
			);
			$is_service_taxonomy_screen = isset( $screen->taxonomy ) && in_array( $screen->taxonomy, $service_taxonomies, true );

			if ( ! $is_service_screen && ! $is_professional_screen && ! $is_client_screen && ! $is_appointment_screen && ! $is_service_taxonomy_screen ) {
				return;
			}
		}

		$admin_css_file = CLINIC_PLATFORM_PATH . 'admin/css/admin.css';
		$admin_css_version = file_exists( $admin_css_file ) ? (string) filemtime( $admin_css_file ) : CLINIC_PLATFORM_VERSION;

		wp_enqueue_style(
			'clinic-platform-admin',
			CLINIC_PLATFORM_URL . 'admin/css/admin.css',
			array(),
			$admin_css_version
		);

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && isset( $screen->post_type ) && Clinic_Platform_Appointments::POST_TYPE === $screen->post_type ) {
			$script_file = CLINIC_PLATFORM_PATH . 'admin/js/appointment-professional-filter.js';
			$script_version = file_exists( $script_file ) ? (string) filemtime( $script_file ) : CLINIC_PLATFORM_VERSION;
			wp_enqueue_script(
				'clinic-platform-appointment-professional-filter',
				CLINIC_PLATFORM_URL . 'admin/js/appointment-professional-filter.js',
				array(),
				$script_version,
				true
			);
		}
	}

	public function render_page() {
		if ( ! current_user_can( Clinic_Platform::CAPABILITY ) ) {
			wp_die(
				esc_html__( 'You do not have permission to access Clinic Platform.', 'clinic-platform' ),
				esc_html__( 'Access denied', 'clinic-platform' ),
				array( 'response' => 403 )
			);
		}

		$modules = Clinic_Platform_Modules::all();
		$page_slug = $this->current_page_slug();
		$is_overview = Clinic_Platform::MENU_SLUG === $page_slug;
		$current_id = '';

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
			$url = add_query_arg( array( 'page' => $module['menu_slug'] ), admin_url( 'admin.php' ) );
			if ( 'services' === $module_id ) {
				$url = admin_url( 'edit.php?post_type=clinic_service' );
			} elseif ( 'therapists' === $module_id ) {
				$url = admin_url( 'edit.php?post_type=' . Clinic_Platform_Professionals::POST_TYPE );
			} elseif ( 'patients' === $module_id ) {
				$url = admin_url( 'edit.php?post_type=' . Clinic_Platform_Clients::POST_TYPE );
			} elseif ( 'appointments' === $module_id ) {
				$url = admin_url( 'edit.php?post_type=' . Clinic_Platform_Appointments::POST_TYPE );
			}
			$sections[] = array(
				'id' => $module_id,
				'label' => $module['label'],
				'summary' => $module['summary'],
				'admin_note' => $module['admin_note'],
				'url' => $url,
			);
		}

		if ( $is_overview ) {
			$page_title = __( 'Clinic Platform', 'clinic-platform' );
			$intro = __( 'Welcome to Clinic Platform. Manage services, professionals, and client administration from one workspace. Clinical records are not part of this module.', 'clinic-platform' );
		} else {
			$page_title = $modules[ $current_id ]['label'];
			$intro = trim( $modules[ $current_id ]['summary'] . ' ' . $modules[ $current_id ]['admin_note'] );
		}

		$dashboard_url = add_query_arg( array( 'page' => Clinic_Platform::MENU_SLUG ), admin_url( 'admin.php' ) );
		$template = CLINIC_PLATFORM_PATH . 'admin/views/dashboard.php';
		if ( ! is_readable( $template ) ) {
			return;
		}
		include $template;
	}

	private function current_page_slug() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Screen routing only; no data is saved.
		if ( ! isset( $_GET['page'] ) || ! is_string( $_GET['page'] ) ) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Screen routing only; no data is saved.
		return sanitize_key( wp_unslash( $_GET['page'] ) );
	}

	private function remember_hook( $hook ) {
		if ( is_string( $hook ) && '' !== $hook ) {
			$this->page_hooks[] = $hook;
		}
	}
}
