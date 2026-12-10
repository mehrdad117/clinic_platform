<?php
/**
 * Internal professional directory for Clinic Platform.
 *
 * @package ClinicPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and manages internal professional profiles.
 *
 * Profiles are private operational records. They are not exposed through
 * public queries or the REST API, and this module does not manage availability,
 * appointments, patient records, or clinical notes.
 */
class Clinic_Platform_Professionals {

	/** Professional post type key. */
	const POST_TYPE = 'clinic_professional';

	/** Meta keys used by the professional profile editor. */
	const META_TITLE       = '_clinic_professional_title';
	const META_CREDENTIALS = '_clinic_professional_credentials';
	const META_LANGUAGES   = '_clinic_professional_languages';
	const META_STATUS      = '_clinic_professional_status';

	/** Nonce action and field. */
	const NONCE_ACTION = 'clinic_professional_save_profile';
	const NONCE_NAME   = 'clinic_professional_profile_nonce';

	/** Registers hooks. */
	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ), 4 );
		add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_profile' ), 10, 2 );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'filter_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
	}

	/** Registers a private, admin-managed professional post type. */
	public function register_post_type() {
		$labels = array(
			'name'               => __( 'Professionals', 'clinic-platform' ),
			'singular_name'      => __( 'Professional', 'clinic-platform' ),
			'menu_name'          => __( 'Professionals', 'clinic-platform' ),
			'add_new'            => __( 'Add New', 'clinic-platform' ),
			'add_new_item'       => __( 'Add New Professional', 'clinic-platform' ),
			'edit_item'          => __( 'Edit Professional', 'clinic-platform' ),
			'new_item'           => __( 'New Professional', 'clinic-platform' ),
			'view_item'          => __( 'View Professional', 'clinic-platform' ),
			'search_items'       => __( 'Search Professionals', 'clinic-platform' ),
			'not_found'          => __( 'No professionals found.', 'clinic-platform' ),
			'not_found_in_trash' => __( 'No professionals found in Trash.', 'clinic-platform' ),
			'all_items'          => __( 'All Professionals', 'clinic-platform' ),
		);

		// Map primitive capabilities to administrators. Let WordPress generate
		// the object-level meta capabilities (edit_post, read_post, delete_post)
		// so map_meta_cap can resolve them correctly for each professional.
		$capabilities = array(
			'edit_posts'             => Clinic_Platform::CAPABILITY,
			'edit_others_posts'      => Clinic_Platform::CAPABILITY,
			'publish_posts'          => Clinic_Platform::CAPABILITY,
			'read_private_posts'     => Clinic_Platform::CAPABILITY,
			'delete_posts'           => Clinic_Platform::CAPABILITY,
			'delete_private_posts'   => Clinic_Platform::CAPABILITY,
			'delete_published_posts' => Clinic_Platform::CAPABILITY,
			'delete_others_posts'    => Clinic_Platform::CAPABILITY,
			'edit_private_posts'     => Clinic_Platform::CAPABILITY,
			'edit_published_posts'   => Clinic_Platform::CAPABILITY,
			'create_posts'           => Clinic_Platform::CAPABILITY,
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => $labels,
				'description'         => __( 'Private operational profiles for clinic professionals.', 'clinic-platform' ),
				'public'              => false,
				'publicly_queryable'  => false,
				'show_ui'             => true,
				'show_in_menu'        => Clinic_Platform::MENU_SLUG,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'exclude_from_search' => true,
				'capability_type'     => 'post',
				'capabilities'        => $capabilities,
				'map_meta_cap'        => true,
				'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			)
		);
	}

	/** Adds a profile details box to the professional editor. */
	public function register_meta_boxes() {
		add_meta_box(
			'clinic-professional-details',
			__( 'Professional Details', 'clinic-platform' ),
			array( $this, 'render_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Renders profile fields.
	 *
	 * @param WP_Post $post Current professional.
	 * @return void
	 */
	public function render_meta_box( $post ) {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$professional_title = get_post_meta( $post->ID, self::META_TITLE, true );
		$credentials        = get_post_meta( $post->ID, self::META_CREDENTIALS, true );
		$languages          = get_post_meta( $post->ID, self::META_LANGUAGES, true );
		$status             = get_post_meta( $post->ID, self::META_STATUS, true );
		$status             = in_array( $status, array( 'active', 'inactive' ), true ) ? $status : 'active';
		?>
		<div class="clinic-professional-fields">
			<p>
				<label for="clinic-professional-title"><strong><?php esc_html_e( 'Professional title / role', 'clinic-platform' ); ?></strong></label>
				<input class="widefat" type="text" id="clinic-professional-title" name="clinic_professional_title" value="<?php echo esc_attr( $professional_title ); ?>" maxlength="120" />
				<span class="description"><?php esc_html_e( 'For example: Clinical Psychologist, Cognitive Rehabilitation Specialist, or Neurotherapist.', 'clinic-platform' ); ?></span>
			</p>
			<p>
				<label for="clinic-professional-credentials"><strong><?php esc_html_e( 'Qualifications', 'clinic-platform' ); ?></strong></label>
				<textarea class="widefat" rows="3" id="clinic-professional-credentials" name="clinic_professional_credentials" maxlength="1000"><?php echo esc_textarea( $credentials ); ?></textarea>
				<span class="description"><?php esc_html_e( 'Record verified degrees, licenses, and professional qualifications only. Do not enter license or identity numbers in this prototype.', 'clinic-platform' ); ?></span>
			</p>
			<p>
				<label for="clinic-professional-languages"><strong><?php esc_html_e( 'Working languages', 'clinic-platform' ); ?></strong></label>
				<input class="widefat" type="text" id="clinic-professional-languages" name="clinic_professional_languages" value="<?php echo esc_attr( $languages ); ?>" maxlength="250" />
				<span class="description"><?php esc_html_e( 'Separate languages with commas, for example: Persian, English.', 'clinic-platform' ); ?></span>
			</p>
			<p>
				<label for="clinic-professional-status"><strong><?php esc_html_e( 'Operational status', 'clinic-platform' ); ?></strong></label>
				<select id="clinic-professional-status" name="clinic_professional_status">
					<option value="active" <?php selected( $status, 'active' ); ?>><?php esc_html_e( 'Active', 'clinic-platform' ); ?></option>
					<option value="inactive" <?php selected( $status, 'inactive' ); ?>><?php esc_html_e( 'Inactive', 'clinic-platform' ); ?></option>
				</select>
				<span class="description"><?php esc_html_e( 'Inactive professionals remain in the system for historical reference but should not be assigned to new work.', 'clinic-platform' ); ?></span>
			</p>
		</div>
		<?php
	}

	/**
	 * Validates and saves profile metadata.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Saved post.
	 * @return void
	 */
	public function save_profile( $post_id, $post ) {
		if ( ! $post instanceof WP_Post || self::POST_TYPE !== $post->post_type ) {
			return;
		}

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! is_string( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$text_fields = array(
			'clinic_professional_title'       => self::META_TITLE,
			'clinic_professional_languages'   => self::META_LANGUAGES,
		);

		foreach ( $text_fields as $field => $meta_key ) {
			$value = isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] )
				? sanitize_text_field( wp_unslash( $_POST[ $field ] ) )
				: '';

			if ( '' === $value ) {
				delete_post_meta( $post_id, $meta_key );
			} else {
				update_post_meta( $post_id, $meta_key, $value );
			}
		}

		$credentials = isset( $_POST['clinic_professional_credentials'] ) && is_string( $_POST['clinic_professional_credentials'] )
			? sanitize_textarea_field( wp_unslash( $_POST['clinic_professional_credentials'] ) )
			: '';

		if ( '' === $credentials ) {
			delete_post_meta( $post_id, self::META_CREDENTIALS );
		} else {
			update_post_meta( $post_id, self::META_CREDENTIALS, $credentials );
		}

		$status = isset( $_POST['clinic_professional_status'] ) && is_string( $_POST['clinic_professional_status'] )
			? sanitize_key( wp_unslash( $_POST['clinic_professional_status'] ) )
			: 'active';
		$status = in_array( $status, array( 'active', 'inactive' ), true ) ? $status : 'active';
		update_post_meta( $post_id, self::META_STATUS, $status );
	}

	/**
	 * Adds useful columns to the professional list.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function filter_columns( $columns ) {
		$updated = array();
		foreach ( $columns as $key => $label ) {
			$updated[ $key ] = $label;
			if ( 'title' === $key ) {
				$updated['professional_role'] = __( 'Professional Role', 'clinic-platform' );
				$updated['professional_status'] = __( 'Status', 'clinic-platform' );
			}
		}
		return $updated;
	}

	/**
	 * Renders custom list columns.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public function render_column( $column, $post_id ) {
		if ( 'professional_role' === $column ) {
			$value = get_post_meta( $post_id, self::META_TITLE, true );
			echo '' !== $value ? esc_html( $value ) : '&mdash;';
		}

		if ( 'professional_status' === $column ) {
			$status = get_post_meta( $post_id, self::META_STATUS, true );
			$status = ( 'inactive' === $status ) ? __( 'Inactive', 'clinic-platform' ) : __( 'Active', 'clinic-platform' );
			echo esc_html( $status );
		}
	}
}
