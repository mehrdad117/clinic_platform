<?php
/**
 * Private administrative client register.
 *
 * @package ClinicPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores only minimal, non-clinical client administration details.
 *
 * This is not an electronic health record. Do not store diagnoses, symptoms,
 * assessments, treatment notes, medication, identity numbers, or documents.
 */
class Clinic_Platform_Clients {

	const POST_TYPE = 'clinic_client';

	const META_CODE       = '_clinic_client_code';
	const META_EMAIL      = '_clinic_client_email';
	const META_PHONE      = '_clinic_client_phone';
	const META_COUNTRY    = '_clinic_client_country';
	const META_LANGUAGE   = '_clinic_client_language';
	const META_CONTACT    = '_clinic_client_contact_method';
	const META_STATUS     = '_clinic_client_status';
	const META_SOURCE     = '_clinic_client_source';
	const META_PERMISSION = '_clinic_client_contact_permission';

	const NONCE_ACTION = 'clinic_client_save_record';
	const NONCE_NAME   = 'clinic_client_record_nonce';

	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ), 3 );
		add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_record' ), 10, 2 );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'filter_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
		add_filter( 'manage_edit-' . self::POST_TYPE . '_sortable_columns', array( $this, 'sortable_columns' ) );
		add_action( 'restrict_manage_posts', array( $this, 'render_list_filters' ) );
		add_action( 'pre_get_posts', array( $this, 'filter_admin_query' ) );
		add_filter( 'admin_body_class', array( $this, 'admin_body_class' ) );
		add_action( 'admin_notices', array( $this, 'render_directory_intro' ) );
	}

	private function copy( $english, $persian ) {
		return is_rtl() ? $persian : $english;
	}

	public function register_post_type() {
		$labels = array(
			'name'               => $this->copy( 'Clients', 'مراجعان' ),
			'singular_name'      => $this->copy( 'Client', 'مراجع' ),
			'menu_name'          => $this->copy( 'Clients', 'مراجعان' ),
			'name_admin_bar'     => $this->copy( 'Client', 'مراجع' ),
			'add_new'            => $this->copy( 'Add New', 'افزودن' ),
			'add_new_item'       => $this->copy( 'Add New Client', 'افزودن مراجع جدید' ),
			'edit_item'          => $this->copy( 'Edit Client', 'ویرایش مراجع' ),
			'new_item'           => $this->copy( 'New Client', 'مراجع جدید' ),
			'all_items'          => $this->copy( 'All Clients', 'همه مراجعان' ),
			'search_items'       => $this->copy( 'Search Clients', 'جست‌وجوی مراجعان' ),
			'not_found'          => $this->copy( 'No clients found.', 'مراجعی پیدا نشد.' ),
			'not_found_in_trash' => $this->copy( 'No clients found in Trash.', 'مراجعی در زباله‌دان نیست.' ),
		);

		// Keep WordPress meta-capabilities (edit_post, read_post, delete_post)
		// distinct from primitive capabilities. Mapping a meta-capability to
		// manage_options pollutes the global post-type capability map and can
		// break unrelated admin screens such as Settings.
		$capabilities = array(
			'edit_posts'            => Clinic_Platform::CAPABILITY,
			'edit_others_posts'     => Clinic_Platform::CAPABILITY,
			'publish_posts'         => Clinic_Platform::CAPABILITY,
			'read_private_posts'    => Clinic_Platform::CAPABILITY,
			'delete_posts'          => Clinic_Platform::CAPABILITY,
			'delete_private_posts'  => Clinic_Platform::CAPABILITY,
			'delete_published_posts'=> Clinic_Platform::CAPABILITY,
			'delete_others_posts'   => Clinic_Platform::CAPABILITY,
			'edit_private_posts'    => Clinic_Platform::CAPABILITY,
			'edit_published_posts'  => Clinic_Platform::CAPABILITY,
			'create_posts'          => Clinic_Platform::CAPABILITY,
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => $labels,
				'description'         => $this->copy( 'Private client administration register. No clinical records.', 'فهرست داخلی اطلاعات اداری مراجعان؛ بدون پرونده بالینی.' ),
				'public'              => false,
				'publicly_queryable'  => false,
				'show_ui'             => true,
				'show_in_menu'        => Clinic_Platform::MENU_SLUG,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'            => false,
				'exclude_from_search' => true,
				'capability_type'     => 'post',
				'capabilities'        => $capabilities,
				'map_meta_cap'        => true,
				'supports'            => array( 'title' ),
			)
		);
	}

	public function register_meta_boxes() {
		add_meta_box(
			'clinic-client-details',
			$this->copy( 'Client administration', 'اطلاعات اداری مراجع' ),
			array( $this, 'render_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	public function render_meta_box( $post ) {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		$values = array(
			'email'      => get_post_meta( $post->ID, self::META_EMAIL, true ),
			'phone'      => get_post_meta( $post->ID, self::META_PHONE, true ),
			'country'    => get_post_meta( $post->ID, self::META_COUNTRY, true ),
			'language'   => get_post_meta( $post->ID, self::META_LANGUAGE, true ),
			'contact'    => get_post_meta( $post->ID, self::META_CONTACT, true ),
			'status'     => get_post_meta( $post->ID, self::META_STATUS, true ),
			'source'     => get_post_meta( $post->ID, self::META_SOURCE, true ),
			'permission' => get_post_meta( $post->ID, self::META_PERMISSION, true ),
		);
		$values['status'] = in_array( $values['status'], array( 'inquiry', 'active', 'inactive', 'archived' ), true ) ? $values['status'] : 'inquiry';
		$values['contact'] = in_array( $values['contact'], array( 'email', 'phone', 'messaging' ), true ) ? $values['contact'] : 'email';
		$values['code'] = get_post_meta( $post->ID, self::META_CODE, true );
		?>
		<div class="cp-client-form">
			<div class="cp-client-form__notice">
				<strong><?php echo esc_html( $this->copy( 'Administrative record only', 'فقط اطلاعات اداری' ) ); ?></strong>
				<p><?php echo esc_html( $this->copy( 'Do not enter diagnoses, symptoms, assessment results, treatment details, identity numbers, or clinical notes. This module is not a clinical record system.', 'تشخیص، نشانه‌ها، نتایج ارزیابی، جزئیات درمان، شماره‌های هویتی یا یادداشت بالینی را وارد نکنید. این ماژول سامانه پرونده بالینی نیست.' ) ); ?></p>
			</div>
			<div class="cp-client-form__meta">
				<span><?php echo esc_html( $this->copy( 'Internal reference', 'شناسه داخلی' ) ); ?></span>
				<strong><?php echo esc_html( $values['code'] ? $values['code'] : $this->copy( 'Assigned after first save', 'پس از اولین ذخیره ساخته می‌شود' ) ); ?></strong>
			</div>
			<div class="cp-client-form__grid">
				<div class="cp-client-field cp-client-field--wide">
					<label for="cp-client-email"><?php echo esc_html( $this->copy( 'Email address', 'ایمیل' ) ); ?></label>
					<input class="widefat" type="email" id="cp-client-email" name="clinic_client_email" value="<?php echo esc_attr( is_string( $values['email'] ) ? $values['email'] : '' ); ?>" maxlength="190" autocomplete="off" />
				</div>
				<div class="cp-client-field">
					<label for="cp-client-phone"><?php echo esc_html( $this->copy( 'Phone / messaging number', 'شماره تماس / پیام‌رسان' ) ); ?></label>
					<input class="widefat" type="text" id="cp-client-phone" name="clinic_client_phone" value="<?php echo esc_attr( is_string( $values['phone'] ) ? $values['phone'] : '' ); ?>" maxlength="40" autocomplete="off" />
				</div>
				<div class="cp-client-field">
					<label for="cp-client-country"><?php echo esc_html( $this->copy( 'Country / region', 'کشور / منطقه' ) ); ?></label>
					<input class="widefat" type="text" id="cp-client-country" name="clinic_client_country" value="<?php echo esc_attr( is_string( $values['country'] ) ? $values['country'] : '' ); ?>" maxlength="100" />
				</div>
				<div class="cp-client-field">
					<label for="cp-client-language"><?php echo esc_html( $this->copy( 'Preferred language', 'زبان ترجیحی' ) ); ?></label>
					<select id="cp-client-language" name="clinic_client_language">
						<option value="fa" <?php selected( $values['language'], 'fa' ); ?>>فارسی / Persian</option>
						<option value="en" <?php selected( $values['language'], 'en' ); ?>>English</option>
						<option value="other" <?php selected( $values['language'], 'other' ); ?>><?php echo esc_html( $this->copy( 'Other / to be confirmed', 'سایر / نیازمند بررسی' ) ); ?></option>
					</select>
				</div>
				<div class="cp-client-field">
					<label for="cp-client-contact"><?php echo esc_html( $this->copy( 'Preferred contact channel', 'روش تماس ترجیحی' ) ); ?></label>
					<select id="cp-client-contact" name="clinic_client_contact">
						<option value="email" <?php selected( $values['contact'], 'email' ); ?>>Email</option>
						<option value="phone" <?php selected( $values['contact'], 'phone' ); ?>><?php echo esc_html( $this->copy( 'Phone', 'تلفن' ) ); ?></option>
						<option value="messaging" <?php selected( $values['contact'], 'messaging' ); ?>><?php echo esc_html( $this->copy( 'Messaging app', 'پیام‌رسان' ) ); ?></option>
					</select>
				</div>
				<div class="cp-client-field">
					<label for="cp-client-status"><?php echo esc_html( $this->copy( 'Relationship status', 'وضعیت ارتباط' ) ); ?></label>
					<select id="cp-client-status" name="clinic_client_status">
						<option value="inquiry" <?php selected( $values['status'], 'inquiry' ); ?>><?php echo esc_html( $this->copy( 'New inquiry', 'درخواست اولیه' ) ); ?></option>
						<option value="active" <?php selected( $values['status'], 'active' ); ?>><?php echo esc_html( $this->copy( 'Active client', 'مراجع فعال' ) ); ?></option>
						<option value="inactive" <?php selected( $values['status'], 'inactive' ); ?>><?php echo esc_html( $this->copy( 'Inactive', 'غیرفعال' ) ); ?></option>
						<option value="archived" <?php selected( $values['status'], 'archived' ); ?>><?php echo esc_html( $this->copy( 'Archived', 'بایگانی‌شده' ) ); ?></option>
					</select>
				</div>
				<div class="cp-client-field cp-client-field--wide">
					<label for="cp-client-source"><?php echo esc_html( $this->copy( 'Referral / acquisition source (optional)', 'منبع آشنایی / ارجاع (اختیاری)' ) ); ?></label>
					<input class="widefat" type="text" id="cp-client-source" name="clinic_client_source" value="<?php echo esc_attr( is_string( $values['source'] ) ? $values['source'] : '' ); ?>" maxlength="120" />
				</div>
				<div class="cp-client-field cp-client-field--wide cp-client-field--permission">
					<label><input type="checkbox" name="clinic_client_contact_permission" value="1" <?php checked( $values['permission'], '1' ); ?> /> <?php echo esc_html( $this->copy( 'Permission to contact through the selected channel has been confirmed', 'اجازه تماس از طریق روش انتخاب‌شده تأیید شده است' ) ); ?></label>
					<p class="description"><?php echo esc_html( $this->copy( 'This operational flag is not a substitute for legally required privacy notices or consent records.', 'این گزینه جایگزین اطلاع‌رسانی حریم خصوصی یا ثبت رضایت قانونی نیست.' ) ); ?></p>
				</div>
			</div>
		</div>
		<?php
	}

	public function save_record( $post_id, $post ) {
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
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = array(
			'clinic_client_email'   => self::META_EMAIL,
			'clinic_client_phone'   => self::META_PHONE,
			'clinic_client_country' => self::META_COUNTRY,
			'clinic_client_source'  => self::META_SOURCE,
		);
		foreach ( $fields as $field => $meta_key ) {
			$raw = isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : '';
			if ( self::META_EMAIL === $meta_key ) {
				$value = sanitize_email( $raw );
				if ( '' !== $raw && ! is_email( $value ) ) {
					$value = '';
				}
			} else {
				$value = sanitize_text_field( $raw );
			}
			if ( '' === $value ) {
				delete_post_meta( $post_id, $meta_key );
			} else {
				update_post_meta( $post_id, $meta_key, $value );
			}
		}

		$language = isset( $_POST['clinic_client_language'] ) && is_string( $_POST['clinic_client_language'] ) ? sanitize_key( wp_unslash( $_POST['clinic_client_language'] ) ) : 'fa';
		update_post_meta( $post_id, self::META_LANGUAGE, in_array( $language, array( 'fa', 'en', 'other' ), true ) ? $language : 'other' );

		$contact = isset( $_POST['clinic_client_contact'] ) && is_string( $_POST['clinic_client_contact'] ) ? sanitize_key( wp_unslash( $_POST['clinic_client_contact'] ) ) : 'email';
		update_post_meta( $post_id, self::META_CONTACT, in_array( $contact, array( 'email', 'phone', 'messaging' ), true ) ? $contact : 'email' );

		$status = isset( $_POST['clinic_client_status'] ) && is_string( $_POST['clinic_client_status'] ) ? sanitize_key( wp_unslash( $_POST['clinic_client_status'] ) ) : 'inquiry';
		update_post_meta( $post_id, self::META_STATUS, in_array( $status, array( 'inquiry', 'active', 'inactive', 'archived' ), true ) ? $status : 'inquiry' );
		update_post_meta( $post_id, self::META_PERMISSION, isset( $_POST['clinic_client_contact_permission'] ) && '1' === $_POST['clinic_client_contact_permission'] ? '1' : '0' );

		$code = get_post_meta( $post_id, self::META_CODE, true );
		if ( ! is_string( $code ) || '' === $code ) {
			update_post_meta( $post_id, self::META_CODE, 'CL-' . gmdate( 'Y' ) . '-' . str_pad( (string) $post_id, 6, '0', STR_PAD_LEFT ) );
		}
	}

	public function filter_columns( $columns ) {
		$updated = array();
		foreach ( $columns as $key => $label ) {
			if ( 'cb' === $key ) {
				$updated[ $key ] = $label;
				$updated['client_code'] = $this->copy( 'Client ID', 'شناسه مراجع' );
				continue;
			}
			$updated[ $key ] = $label;
			if ( 'title' === $key ) {
				$updated['client_contact'] = $this->copy( 'Contact', 'راه تماس' );
				$updated['client_language'] = $this->copy( 'Language', 'زبان' );
				$updated['client_status'] = $this->copy( 'Status', 'وضعیت' );
				$updated['client_permission'] = $this->copy( 'Contact permission', 'اجازه تماس' );
			}
		}
		return $updated;
	}

	public function render_column( $column, $post_id ) {
		if ( 'client_code' === $column ) {
			$code = get_post_meta( $post_id, self::META_CODE, true );
			echo esc_html( is_string( $code ) && '' !== $code ? $code : '—' );
		} elseif ( 'client_contact' === $column ) {
			$email = get_post_meta( $post_id, self::META_EMAIL, true );
			$phone = get_post_meta( $post_id, self::META_PHONE, true );
			$value = is_string( $email ) && '' !== $email ? $email : $phone;
			echo esc_html( is_string( $value ) && '' !== $value ? $value : '—' );
		} elseif ( 'client_language' === $column ) {
			$lang = get_post_meta( $post_id, self::META_LANGUAGE, true );
			$labels = array( 'fa' => 'فارسی', 'en' => 'English', 'other' => $this->copy( 'Other', 'سایر' ) );
			echo esc_html( isset( $labels[ $lang ] ) ? $labels[ $lang ] : '—' );
		} elseif ( 'client_status' === $column ) {
			$status = get_post_meta( $post_id, self::META_STATUS, true );
			$labels = array(
				'inquiry' => $this->copy( 'New inquiry', 'درخواست اولیه' ),
				'active' => $this->copy( 'Active', 'فعال' ),
				'inactive' => $this->copy( 'Inactive', 'غیرفعال' ),
				'archived' => $this->copy( 'Archived', 'بایگانی' ),
			);
			$classes = array( 'inquiry' => 'is-inquiry', 'active' => 'is-active', 'inactive' => 'is-inactive', 'archived' => 'is-archived' );
			$key = isset( $labels[ $status ] ) ? $status : 'inquiry';
			echo '<span class="cp-client-status ' . esc_attr( $classes[ $key ] ) . '">' . esc_html( $labels[ $key ] ) . '</span>';
		} elseif ( 'client_permission' === $column ) {
			$allowed = '1' === get_post_meta( $post_id, self::META_PERMISSION, true );
			echo $allowed
				? '<span class="cp-client-permission is-yes">' . esc_html( $this->copy( 'Confirmed', 'تأییدشده' ) ) . '</span>'
				: '<span class="cp-client-permission is-no">' . esc_html( $this->copy( 'Not confirmed', 'تأیید نشده' ) ) . '</span>';
		}
	}

	public function sortable_columns( $columns ) {
		$columns['client_status'] = 'client_status';
		$columns['client_language'] = 'client_language';
		$columns['client_code'] = 'client_code';
		return $columns;
	}

	public function render_list_filters( $post_type ) {
		if ( self::POST_TYPE !== $post_type ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Filtering only; no data is changed.
		$current = isset( $_GET['clinic_client_status'] ) && is_string( $_GET['clinic_client_status'] ) ? sanitize_key( wp_unslash( $_GET['clinic_client_status'] ) ) : '';
		$options = array(
			'' => $this->copy( 'All statuses', 'همه وضعیت‌ها' ),
			'inquiry' => $this->copy( 'New inquiry', 'درخواست اولیه' ),
			'active' => $this->copy( 'Active', 'فعال' ),
			'inactive' => $this->copy( 'Inactive', 'غیرفعال' ),
			'archived' => $this->copy( 'Archived', 'بایگانی‌شده' ),
		);
		echo '<label class="screen-reader-text" for="clinic-client-status-filter">' . esc_html( $this->copy( 'Filter by status', 'فیلتر بر اساس وضعیت' ) ) . '</label>';
		echo '<select id="clinic-client-status-filter" name="clinic_client_status">';
		foreach ( $options as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '" ' . selected( $current, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	public function filter_admin_query( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || self::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filtering.
		if ( isset( $_GET['clinic_client_status'] ) && is_string( $_GET['clinic_client_status'] ) ) {
			$status = sanitize_key( wp_unslash( $_GET['clinic_client_status'] ) );
			if ( in_array( $status, array( 'inquiry', 'active', 'inactive', 'archived' ), true ) ) {
				$query->set( 'meta_query', array( array( 'key' => self::META_STATUS, 'value' => $status ) ) );
			}
		}
		$orderby = $query->get( 'orderby' );
		$sortable = array(
			'client_status' => self::META_STATUS,
			'client_language' => self::META_LANGUAGE,
			'client_code' => self::META_CODE,
		);
		if ( isset( $sortable[ $orderby ] ) ) {
			$query->set( 'meta_key', $sortable[ $orderby ] );
			$query->set( 'orderby', 'meta_value' );
		}
	}

	public function admin_body_class( $classes ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && self::POST_TYPE === $screen->post_type ) {
			$classes .= ' clinic-client-admin';
		}
		return $classes;
	}

	public function render_directory_intro() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || self::POST_TYPE !== $screen->post_type || 'edit' !== $screen->base ) {
			return;
		}
		?>
		<div class="notice notice-info cp-client-directory-intro">
			<strong><?php echo esc_html( $this->copy( 'Private client administration', 'مدیریت داخلی مراجعان' ) ); ?></strong>
			<p><?php echo esc_html( $this->copy( 'This directory contains contact and workflow information only. Do not record clinical or sensitive health information here.', 'این فهرست فقط اطلاعات تماس و پیگیری اداری را نگه می‌دارد. اطلاعات بالینی یا حساس سلامت را اینجا ثبت نکنید.' ) ); ?></p>
		</div>
		<?php
	}
}
