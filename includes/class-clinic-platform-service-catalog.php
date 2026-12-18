<?php
/**
 * Service catalog post type, taxonomies, and public listing.
 *
 * @package ClinicPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the public service catalog.
 *
 * Service records contain public-facing service descriptions only. This class
 * does not create patient records, appointments, or clinical notes.
 */
class Clinic_Platform_Service_Catalog {

	/** Custom post type key. */
	const POST_TYPE = 'clinic_service';

	/** Service specialty taxonomy. */
	const SPECIALTY_TAXONOMY = 'clinic_service_specialty';

	/** @deprecated Kept as an internal alias for earlier plugin integrations. */
	const AREA_TAXONOMY = 'clinic_service_specialty';

	/** Conditions or populations relevant to a service. */
	const CONDITION_TAXONOMY = 'clinic_service_condition';

	/** Intervention and treatment approach taxonomy. */
	const INTERVENTION_TAXONOMY = 'clinic_service_intervention';

	/** Service delivery mode taxonomy. */
	const MODE_TAXONOMY = 'clinic_service_mode';

	/** Public listing shortcode. */
	const SHORTCODE = 'clinic_services';

	/** Registers catalog hooks. */
	public function __construct() {
		add_action( 'init', array( $this, 'register_content_types' ), 5 );
		add_action( 'init', array( $this, 'register_shortcodes' ), 20 );
		add_action( 'admin_init', array( $this, 'maybe_flush_rewrite_rules' ) );
		add_filter( 'admin_body_class', array( $this, 'admin_body_class' ) );
		add_action( 'admin_notices', array( $this, 'render_admin_intro' ) );
		add_action( 'admin_notices', array( $this, 'render_taxonomy_admin_intro' ) );
	}

	/** Adds a scoped class to service catalog administration screens. */
	public function admin_body_class( $classes ) {
		if ( ! is_admin() || ! function_exists( 'get_current_screen' ) ) {
			return $classes;
		}

		$screen = get_current_screen();
		if ( ! $screen ) {
			return $classes;
		}

		$service_taxonomies = array(
			self::SPECIALTY_TAXONOMY,
			self::CONDITION_TAXONOMY,
			self::INTERVENTION_TAXONOMY,
			self::MODE_TAXONOMY,
		);
		$is_service_post = isset( $screen->post_type ) && self::POST_TYPE === $screen->post_type;
		$is_service_taxonomy = isset( $screen->taxonomy ) && in_array( $screen->taxonomy, $service_taxonomies, true );

		if ( $is_service_post || $is_service_taxonomy ) {
			$classes .= ' clinic-service-admin';
		}

		return $classes;
	}

	/** Adds concise guidance to service list and editor screens. */
	public function render_admin_intro() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || ! isset( $screen->post_type ) || self::POST_TYPE !== $screen->post_type ) {
			return;
		}

		$is_fa = is_rtl();
		$is_editor = in_array( $screen->base, array( 'post', 'post-new' ), true );
		$title = $is_fa
			? ( $is_editor ? 'تعریف خدمت کلینیک' : 'کاتالوگ خدمات کلینیک' )
			: ( $is_editor ? 'Build a clinic service' : 'Clinic service catalog' );
		$message = $is_fa
			? ( $is_editor
				? 'اطلاعات عمومی خدمت را ثبت کنید. از دسته‌بندی‌ها برای مشخص‌کردن تخصص، گروه هدف، مداخله و شیوه ارائه استفاده کنید.'
				: 'خدمات قابل ارائه را از این بخش مدیریت کنید. هر خدمت باید توضیح روشن و دسته‌بندی‌های دقیق داشته باشد.' )
			: ( $is_editor
				? 'Add public-facing service information. Use the classification panels to define specialty, population, intervention, and delivery mode.'
				: 'Manage the services presented by the clinic. Keep each description clear and its classifications accurate.' );
		?>
		<div class="notice notice-info cp-service-admin-intro">
			<strong><?php echo esc_html( $title ); ?></strong>
			<p><?php echo esc_html( $message ); ?></p>
		</div>
		<?php
	}

	/** Adds focused guidance to service classification screens. */
	public function render_taxonomy_admin_intro() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || empty( $screen->taxonomy ) ) {
			return;
		}

		$taxonomy_labels = array(
			self::SPECIALTY_TAXONOMY    => array( 'تخصص‌ها', 'Specialties', 'تخصص‌های قابل ارائه کلینیک را تعریف کنید تا خدمات و متخصصان به‌درستی دسته‌بندی شوند.', 'Define clinic specialties to classify services and professionals consistently.' ),
			self::CONDITION_TAXONOMY    => array( 'گروه‌های هدف و شرایط', 'Conditions & populations', 'گروه‌های هدف یا شرایط مرتبط با خدمات را با نام‌های روشن و بدون موارد تکراری ثبت کنید.', 'Use clear, non-duplicated labels for populations and conditions related to services.' ),
			self::INTERVENTION_TAXONOMY => array( 'روش‌های مداخله', 'Interventions', 'روش‌ها و رویکردهای مداخله را با اصطلاحات یکدست ثبت کنید.', 'Keep intervention and treatment approach labels consistent.' ),
			self::MODE_TAXONOMY        => array( 'شیوه‌های ارائه', 'Delivery modes', 'شیوه ارائه خدمت مانند آنلاین، حضوری یا ترکیبی را مشخص کنید.', 'Specify how each service is delivered, such as online, in person, or hybrid.' ),
		);

		if ( ! isset( $taxonomy_labels[ $screen->taxonomy ] ) ) {
			return;
		}

		$copy = $taxonomy_labels[ $screen->taxonomy ];
		$is_fa = is_rtl();
		$title = $is_fa ? $copy[0] : $copy[1];
		$message = $is_fa ? $copy[2] : $copy[3];
		?>
		<div class="notice notice-info cp-service-taxonomy-intro">
			<strong><?php echo esc_html( $title ); ?></strong>
			<p><?php echo esc_html( $message ); ?></p>
		</div>
		<?php
	}

	/**
	 * Registers service content and its classification taxonomies.
	 *
	 * @return void
	 */
	public function register_content_types() {
		$labels = array(
			'name'                  => __( 'Services', 'clinic-platform' ),
			'singular_name'         => __( 'Service', 'clinic-platform' ),
			'menu_name'             => __( 'Services', 'clinic-platform' ),
			'name_admin_bar'        => __( 'Service', 'clinic-platform' ),
			'add_new'               => __( 'Add New', 'clinic-platform' ),
			'add_new_item'          => __( 'Add New Service', 'clinic-platform' ),
			'edit_item'             => __( 'Edit Service', 'clinic-platform' ),
			'new_item'              => __( 'New Service', 'clinic-platform' ),
			'view_item'             => __( 'View Service', 'clinic-platform' ),
			'view_items'            => __( 'View Services', 'clinic-platform' ),
			'search_items'          => __( 'Search Services', 'clinic-platform' ),
			'not_found'             => __( 'No services found.', 'clinic-platform' ),
			'not_found_in_trash'    => __( 'No services found in Trash.', 'clinic-platform' ),
			'all_items'             => __( 'All Services', 'clinic-platform' ),
			'archives'              => __( 'Service Archives', 'clinic-platform' ),
			'attributes'            => __( 'Service Attributes', 'clinic-platform' ),
			'insert_into_item'      => __( 'Insert into service', 'clinic-platform' ),
			'uploaded_to_this_item' => __( 'Uploaded to this service', 'clinic-platform' ),
			'filter_items_list'     => __( 'Filter services list', 'clinic-platform' ),
			'items_list_navigation' => __( 'Services list navigation', 'clinic-platform' ),
			'items_list'            => __( 'Services list', 'clinic-platform' ),
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => $labels,
				'description'         => __( 'Public descriptions of clinic services.', 'clinic-platform' ),
				'public'              => true,
				'publicly_queryable'  => true,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_rest'        => true,
				'has_archive'         => true,
				'rewrite'             => array( 'slug' => 'services' ),
				'menu_position'       => 5,
				'menu_icon'           => 'dashicons-clipboard',
				'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'exclude_from_search' => false,
			)
		);

		$this->register_classification_taxonomies();
		$this->register_mode_taxonomy();
	}

	/**
	 * Registers separate taxonomies for specialty, condition, and intervention.
	 *
	 * @return void
	 */
	private function register_classification_taxonomies() {
		$definitions = array(
			self::SPECIALTY_TAXONOMY => array(
				'name'          => __( 'Specialties', 'clinic-platform' ),
				'singular_name' => __( 'Specialty', 'clinic-platform' ),
				'menu_name'     => __( 'Specialties', 'clinic-platform' ),
				'search_items'  => __( 'Search Specialties', 'clinic-platform' ),
				'all_items'     => __( 'All Specialties', 'clinic-platform' ),
				'parent_item'   => __( 'Parent Specialty', 'clinic-platform' ),
				'edit_item'     => __( 'Edit Specialty', 'clinic-platform' ),
				'update_item'   => __( 'Update Specialty', 'clinic-platform' ),
				'add_new_item'  => __( 'Add New Specialty', 'clinic-platform' ),
				'new_item_name' => __( 'New Specialty Name', 'clinic-platform' ),
			),
			self::CONDITION_TAXONOMY => array(
				'name'          => __( 'Conditions & Populations', 'clinic-platform' ),
				'singular_name' => __( 'Condition or Population', 'clinic-platform' ),
				'menu_name'     => __( 'Conditions & Populations', 'clinic-platform' ),
				'search_items'  => __( 'Search Conditions & Populations', 'clinic-platform' ),
				'all_items'     => __( 'All Conditions & Populations', 'clinic-platform' ),
				'parent_item'   => __( 'Parent Condition or Population', 'clinic-platform' ),
				'edit_item'     => __( 'Edit Condition or Population', 'clinic-platform' ),
				'update_item'   => __( 'Update Condition or Population', 'clinic-platform' ),
				'add_new_item'  => __( 'Add New Condition or Population', 'clinic-platform' ),
				'new_item_name' => __( 'New Condition or Population Name', 'clinic-platform' ),
			),
			self::INTERVENTION_TAXONOMY => array(
				'name'          => __( 'Interventions', 'clinic-platform' ),
				'singular_name' => __( 'Intervention', 'clinic-platform' ),
				'menu_name'     => __( 'Interventions', 'clinic-platform' ),
				'search_items'  => __( 'Search Interventions', 'clinic-platform' ),
				'all_items'     => __( 'All Interventions', 'clinic-platform' ),
				'parent_item'   => __( 'Parent Intervention', 'clinic-platform' ),
				'edit_item'     => __( 'Edit Intervention', 'clinic-platform' ),
				'update_item'   => __( 'Update Intervention', 'clinic-platform' ),
				'add_new_item'  => __( 'Add New Intervention', 'clinic-platform' ),
				'new_item_name' => __( 'New Intervention Name', 'clinic-platform' ),
			),
		);

		foreach ( $definitions as $taxonomy => $labels ) {
			$labels['parent_item_colon'] = __( 'Parent item:', 'clinic-platform' );

			register_taxonomy(
				$taxonomy,
				array( self::POST_TYPE, Clinic_Platform_Professionals::POST_TYPE ),
				array(
					'labels'            => $labels,
					'public'            => true,
					'hierarchical'      => true,
					'show_ui'           => true,
					'show_admin_column' => true,
					'show_in_rest'      => true,
					'rewrite'           => array( 'slug' => str_replace( '_', '-', $taxonomy ) ),
				)
			);
		}
	}

	/**
	 * Registers service delivery mode taxonomy.
	 *
	 * @return void
	 */
	private function register_mode_taxonomy() {
		$labels = array(
			'name'                       => __( 'Delivery Modes', 'clinic-platform' ),
			'singular_name'              => __( 'Delivery Mode', 'clinic-platform' ),
			'search_items'               => __( 'Search Delivery Modes', 'clinic-platform' ),
			'popular_items'              => __( 'Popular Delivery Modes', 'clinic-platform' ),
			'all_items'                  => __( 'All Delivery Modes', 'clinic-platform' ),
			'edit_item'                  => __( 'Edit Delivery Mode', 'clinic-platform' ),
			'update_item'                => __( 'Update Delivery Mode', 'clinic-platform' ),
			'add_new_item'               => __( 'Add New Delivery Mode', 'clinic-platform' ),
			'new_item_name'              => __( 'New Delivery Mode Name', 'clinic-platform' ),
			'separate_items_with_commas' => __( 'Separate delivery modes with commas', 'clinic-platform' ),
			'add_or_remove_items'        => __( 'Add or remove delivery modes', 'clinic-platform' ),
			'choose_from_most_used'      => __( 'Choose from the most used delivery modes', 'clinic-platform' ),
			'menu_name'                  => __( 'Delivery Modes', 'clinic-platform' ),
		);

		register_taxonomy(
			self::MODE_TAXONOMY,
			array( self::POST_TYPE, Clinic_Platform_Professionals::POST_TYPE ),
			array(
				'labels'            => $labels,
				'public'            => true,
				'hierarchical'      => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array( 'slug' => 'delivery-mode' ),
			)
		);
	}

	/**
	 * Refreshes rewrite rules once when the catalog version changes.
	 *
	 * @return void
	 */
	public function maybe_flush_rewrite_rules() {
		$stored_version = get_option( 'clinic_platform_rewrite_version', '' );

		if ( CLINIC_PLATFORM_VERSION !== $stored_version ) {
			flush_rewrite_rules( false );
			update_option( 'clinic_platform_rewrite_version', CLINIC_PLATFORM_VERSION, false );
		}
	}

	/** Registers the public listing shortcode. */
	public function register_shortcodes() {
		add_shortcode( self::SHORTCODE, array( $this, 'render_services' ) );
	}

	/**
	 * Renders published service cards.
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_services( $atts = array() ) {
		$atts = shortcode_atts(
			array( 'limit' => 12 ),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);

		$limit = absint( $atts['limit'] );
		$limit = ( $limit < 1 ) ? 12 : min( 48, $limit );

		$query = new WP_Query(
			array(
				'post_type'           => self::POST_TYPE,
				'post_status'         => 'publish',
				'posts_per_page'      => $limit,
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
				'orderby'             => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
			)
		);

		$is_fa = is_rtl();
		$title = $is_fa ? 'خدمات کلینیک' : __( 'Our Services', 'clinic-platform' );
		$empty = $is_fa ? 'خدمات در حال آماده‌سازی هستند.' : __( 'Services are being prepared. Please check back soon.', 'clinic-platform' );

		if ( ! $query->have_posts() ) {
			return '<section class="clinic-services" dir="' . esc_attr( $is_fa ? 'rtl' : 'ltr' ) . '"><h2 class="clinic-services__title">' . esc_html( $title ) . '</h2><p class="clinic-services__empty">' . esc_html( $empty ) . '</p></section>';
		}

		ob_start();
		?>
		<section class="clinic-services" dir="<?php echo esc_attr( $is_fa ? 'rtl' : 'ltr' ); ?>">
			<h2 class="clinic-services__title"><?php echo esc_html( $title ); ?></h2>
			<div class="clinic-services__grid">
				<?php
				while ( $query->have_posts() ) :
					$query->the_post();
					$excerpt = get_the_excerpt();
					if ( '' === trim( $excerpt ) ) {
						$excerpt = wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_the_content() ) ), 28 );
					}
					$metadata_labels = $is_fa
						? array(
							'specialty'    => 'تخصص',
							'condition'    => 'مناسب برای',
							'intervention' => 'روش مداخله',
							'mode'         => 'شیوه ارائه',
						)
						: array(
							'specialty'    => __( 'Specialty', 'clinic-platform' ),
							'condition'    => __( 'For', 'clinic-platform' ),
							'intervention' => __( 'Approach', 'clinic-platform' ),
							'mode'         => __( 'Delivery', 'clinic-platform' ),
						);
					$metadata_groups = array(
						array(
							'key'   => 'specialty',
							'terms' => get_the_terms( get_the_ID(), self::SPECIALTY_TAXONOMY ),
					),
						array(
							'key'   => 'condition',
							'terms' => get_the_terms( get_the_ID(), self::CONDITION_TAXONOMY ),
						),
						array(
							'key'   => 'intervention',
							'terms' => get_the_terms( get_the_ID(), self::INTERVENTION_TAXONOMY ),
						),
						array(
							'key'   => 'mode',
							'terms' => get_the_terms( get_the_ID(), self::MODE_TAXONOMY ),
						),
					);
					?>
					<article class="clinic-services__card">
						<?php if ( has_post_thumbnail() ) : ?>
							<div class="clinic-services__image"><?php the_post_thumbnail( 'large', array( 'loading' => 'lazy' ) ); ?></div>
						<?php endif; ?>
						<div class="clinic-services__body">
							<h3 class="clinic-services__name"><a href="<?php echo esc_url( get_permalink() ); ?>"><?php echo esc_html( get_the_title() ); ?></a></h3>
							<?php if ( '' !== trim( $excerpt ) ) : ?><p class="clinic-services__excerpt"><?php echo esc_html( $excerpt ); ?></p><?php endif; ?>
							<div class="clinic-services__metadata">
								<?php foreach ( $metadata_groups as $group ) : ?>
									<?php
									if ( is_wp_error( $group['terms'] ) || empty( $group['terms'] ) ) {
										continue;
									}
									$group_label = $metadata_labels[ $group['key'] ];
									?>
									<div class="clinic-services__meta-group clinic-services__meta-group--<?php echo esc_attr( $group['key'] ); ?>">
										<span class="clinic-services__meta-label"><?php echo esc_html( $group_label ); ?></span>
										<ul class="clinic-services__tags" aria-label="<?php echo esc_attr( $group_label ); ?>">
											<?php foreach ( $group['terms'] as $term ) : ?>
												<li><?php echo esc_html( $term->name ); ?></li>
											<?php endforeach; ?>
										</ul>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					</article>
				<?php endwhile; ?>
			</div>
		</section>
		<?php
		wp_reset_postdata();

		return (string) ob_get_clean();
	}
}
