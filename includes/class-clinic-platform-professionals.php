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
 * public queries or the REST API. Scheduling, contracts, payments, patient
 * records, and clinical notes belong to separate future modules.
 */
class Clinic_Platform_Professionals {

	const POST_TYPE = 'clinic_professional';

	const META_TITLE       = '_clinic_professional_title';
	const META_CREDENTIALS = '_clinic_professional_credentials';
	const META_LANGUAGES   = '_clinic_professional_languages';
	const META_STATUS      = '_clinic_professional_status';
	const META_WORKING_HOURS = '_clinic_professional_working_hours';
	const META_UNAVAILABLE_DATES = '_clinic_professional_unavailable_dates';
	const META_UNAVAILABLE_SLOTS = '_clinic_professional_unavailable_slots';

	const NONCE_ACTION = 'clinic_professional_save_profile';
	const NONCE_NAME   = 'clinic_professional_profile_nonce';

	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ), 4 );
		add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
		add_action( 'edit_form_after_title', array( $this, 'render_bio_guidance' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_profile' ), 10, 2 );

		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'filter_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
		add_filter( 'manage_edit-' . self::POST_TYPE . '_sortable_columns', array( $this, 'sortable_columns' ) );
		add_action( 'restrict_manage_posts', array( $this, 'render_list_filters' ) );
		add_action( 'pre_get_posts', array( $this, 'filter_admin_query' ) );
		add_filter( 'admin_body_class', array( $this, 'admin_body_class' ) );
		add_action( 'admin_notices', array( $this, 'render_directory_intro' ) );
	}

	/**
	 * Returns concise interface copy in the current WordPress admin direction.
	 *
	 * @param string $english English copy.
	 * @param string $persian Persian copy.
	 * @return string
	 */
	private function copy( $english, $persian ) {
		return is_rtl() ? $persian : $english;
	}

	/** Registers a private, administrator-managed professional post type. */
	public function register_post_type() {
		$labels = array(
			'name'                  => $this->copy( 'Professionals', 'متخصصان' ),
			'singular_name'         => $this->copy( 'Professional', 'متخصص' ),
			'menu_name'             => $this->copy( 'Professionals', 'متخصصان' ),
			'name_admin_bar'        => $this->copy( 'Professional', 'متخصص' ),
			'add_new'               => $this->copy( 'Add New', 'افزودن متخصص' ),
			'add_new_item'          => $this->copy( 'Add New Professional', 'افزودن متخصص جدید' ),
			'edit_item'             => $this->copy( 'Edit Professional', 'ویرایش متخصص' ),
			'new_item'              => $this->copy( 'New Professional', 'متخصص جدید' ),
			'view_item'             => $this->copy( 'View Professional', 'مشاهده متخصص' ),
			'search_items'          => $this->copy( 'Search Professionals', 'جست‌وجوی متخصصان' ),
			'not_found'             => $this->copy( 'No professionals found.', 'متخصصی پیدا نشد.' ),
			'not_found_in_trash'    => $this->copy( 'No professionals found in Trash.', 'متخصصی در زباله‌دان نیست.' ),
			'all_items'             => $this->copy( 'All Professionals', 'همه متخصصان' ),
			'featured_image'        => $this->copy( 'Profile photo', 'تصویر پروفایل' ),
			'set_featured_image'    => $this->copy( 'Set profile photo', 'انتخاب تصویر پروفایل' ),
			'remove_featured_image' => $this->copy( 'Remove profile photo', 'حذف تصویر پروفایل' ),
			'use_featured_image'    => $this->copy( 'Use as profile photo', 'استفاده به‌عنوان تصویر پروفایل' ),
		);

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
				'description'         => $this->copy( 'Private operational profiles for clinic professionals.', 'پروفایل داخلی اعضای تیم کلینیک.' ),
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

	/** Adds structured profile fields to the editor. */
	public function register_meta_boxes() {
		add_meta_box(
			'clinic-professional-details',
			$this->copy( 'Professional profile', 'اطلاعات حرفه‌ای متخصص' ),
			array( $this, 'render_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Renders guidance for the native biography and summary editors.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public function render_bio_guidance( $post ) {
		if ( ! $post instanceof WP_Post || self::POST_TYPE !== $post->post_type ) {
			return;
		}
		?>
		<div class="cp-professional-editor-intro">
			<strong><?php echo esc_html( $this->copy( 'Internal professional biography', 'معرفی داخلی متخصص' ) ); ?></strong>
			<p><?php echo esc_html( $this->copy( 'Use the main editor for a professional biography and the excerpt for a short internal summary. These details are not published as a public profile.', 'از ویرایشگر اصلی برای معرفی حرفه‌ای و از چکیده برای خلاصه کوتاه داخلی استفاده کنید. این اطلاعات به‌صورت صفحه عمومی منتشر نمی‌شوند.' ) ); ?></p>
		</div>
		<?php
	}

	/**
	 * Renders structured profile fields.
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
		<div class="cp-professional-form">
			<div class="cp-professional-form__intro">
				<span class="cp-professional-form__eyebrow"><?php echo esc_html( $this->copy( 'TEAM DIRECTORY', 'مدیریت تیم' ) ); ?></span>
				<p><?php echo esc_html( $this->copy( 'Keep each profile accurate and concise. Use only verified professional information.', 'اطلاعات هر پروفایل را دقیق و مختصر ثبت کنید و فقط از اطلاعات حرفه‌ای تأییدشده استفاده کنید.' ) ); ?></p>
			</div>

			<div class="cp-professional-form__grid">
				<div class="cp-professional-field cp-professional-field--wide">
					<label for="clinic-professional-title"><?php echo esc_html( $this->copy( 'Professional title / role', 'عنوان یا نقش حرفه‌ای' ) ); ?></label>
					<input class="widefat" type="text" id="clinic-professional-title" name="clinic_professional_title" value="<?php echo esc_attr( is_string( $professional_title ) ? $professional_title : '' ); ?>" maxlength="120" placeholder="<?php echo esc_attr( $this->copy( 'e.g. Clinical Psychologist', 'مثلاً روان‌شناس بالینی' ) ); ?>" />
					<p class="description"><?php echo esc_html( $this->copy( 'Examples: Clinical Psychologist, Cognitive Rehabilitation Specialist, Neurotherapist.', 'مثال: روان‌شناس بالینی، متخصص توان‌بخشی شناختی، نوروتراپیست.' ) ); ?></p>
				</div>

				<div class="cp-professional-field cp-professional-field--wide">
					<label for="clinic-professional-credentials"><?php echo esc_html( $this->copy( 'Verified qualifications', 'مدارک و صلاحیت‌های تأییدشده' ) ); ?></label>
					<textarea class="widefat" rows="4" id="clinic-professional-credentials" name="clinic_professional_credentials" maxlength="1500" placeholder="<?php echo esc_attr( $this->copy( 'Degrees, relevant training, and verified professional qualifications.', 'مدارک تحصیلی، دوره‌های مرتبط و صلاحیت‌های حرفه‌ای تأییدشده.' ) ); ?>"><?php echo esc_textarea( is_string( $credentials ) ? $credentials : '' ); ?></textarea>
					<p class="description"><?php echo esc_html( $this->copy( 'Do not enter identity numbers, license numbers, or copies of official documents here.', 'شماره ملی، شماره نظام یا تصویر مدارک هویتی را در این قسمت وارد نکنید.' ) ); ?></p>
				</div>

				<div class="cp-professional-field">
					<label for="clinic-professional-languages"><?php echo esc_html( $this->copy( 'Working languages', 'زبان‌های کاری' ) ); ?></label>
					<input class="widefat" type="text" id="clinic-professional-languages" name="clinic_professional_languages" value="<?php echo esc_attr( is_string( $languages ) ? $languages : '' ); ?>" maxlength="250" placeholder="<?php echo esc_attr( $this->copy( 'Persian, English', 'فارسی، انگلیسی' ) ); ?>" />
					<p class="description"><?php echo esc_html( $this->copy( 'Separate languages with commas.', 'زبان‌ها را با ویرگول جدا کنید.' ) ); ?></p>
				</div>

				<div class="cp-professional-field cp-professional-field--status">
					<label for="clinic-professional-status"><?php echo esc_html( $this->copy( 'Operational status', 'وضعیت همکاری' ) ); ?></label>
					<select id="clinic-professional-status" name="clinic_professional_status">
						<option value="active" <?php selected( $status, 'active' ); ?>><?php echo esc_html( $this->copy( 'Active', 'فعال' ) ); ?></option>
						<option value="inactive" <?php selected( $status, 'inactive' ); ?>><?php echo esc_html( $this->copy( 'Inactive', 'غیرفعال' ) ); ?></option>
					</select>
					<p class="description"><?php echo esc_html( $this->copy( 'Inactive profiles are retained for reference and should not be assigned to new work.', 'پروفایل متخصص غیرفعال برای سوابق حفظ می‌شود و نباید به فعالیت جدید تخصیص یابد.' ) ); ?></p>
				</div>
			</div>


			<div class="cp-professional-form__footer cp-professional-hours">
				<strong><?php echo esc_html( $this->copy( 'Weekly working hours', 'ساعات کاری هفتگی' ) ); ?></strong>
				<p><?php echo esc_html( $this->copy( 'Set one continuous working window for each available day. Leave a day unchecked when unavailable.', 'برای هر روز کاری یک بازه پیوسته تعیین کنید. روزهای غیرکاری را بدون انتخاب باقی بگذارید.' ) ); ?></p>
				<input type="hidden" name="clinic_professional_hours_present" value="1" />
				<div class="cp-professional-hours__grid">
				<?php
				$working_hours = get_post_meta( $post->ID, self::META_WORKING_HOURS, true );
				$working_hours = is_array( $working_hours ) ? $working_hours : array();
				$weekdays = array( 0 => $this->copy( 'Sunday', 'یکشنبه' ), 1 => $this->copy( 'Monday', 'دوشنبه' ), 2 => $this->copy( 'Tuesday', 'سه‌شنبه' ), 3 => $this->copy( 'Wednesday', 'چهارشنبه' ), 4 => $this->copy( 'Thursday', 'پنجشنبه' ), 5 => $this->copy( 'Friday', 'جمعه' ), 6 => $this->copy( 'Saturday', 'شنبه' ) );
				foreach ( $weekdays as $day => $day_label ) :
					$day_hours = isset( $working_hours[ $day ] ) && is_array( $working_hours[ $day ] ) ? $working_hours[ $day ] : array();
					$enabled = isset( $day_hours['start'], $day_hours['end'] );
					$start = $enabled && is_string( $day_hours['start'] ) ? $day_hours['start'] : '09:00';
					$end = $enabled && is_string( $day_hours['end'] ) ? $day_hours['end'] : '17:00';
				?>
					<div class="cp-professional-hours__row">
						<label><input type="checkbox" name="clinic_professional_hours[<?php echo esc_attr( $day ); ?>][enabled]" value="1" <?php checked( $enabled ); ?> /> <?php echo esc_html( $day_label ); ?></label>
						<label><?php echo esc_html( $this->copy( 'From', 'از' ) ); ?> <input type="time" name="clinic_professional_hours[<?php echo esc_attr( $day ); ?>][start]" value="<?php echo esc_attr( $start ); ?>" /></label>
						<label><?php echo esc_html( $this->copy( 'To', 'تا' ) ); ?> <input type="time" name="clinic_professional_hours[<?php echo esc_attr( $day ); ?>][end]" value="<?php echo esc_attr( $end ); ?>" /></label>
					</div>
				<?php endforeach; ?>
				</div>
			</div>


			<?php
			$unavailable_dates = get_post_meta( $post->ID, self::META_UNAVAILABLE_DATES, true );
			$unavailable_dates = is_array( $unavailable_dates ) ? $unavailable_dates : array();
			?>
			<div class="cp-professional-form__footer cp-professional-time-off">
				<strong><?php echo esc_html( $this->copy( 'Full-day leave and holidays', 'مرخصی و تعطیلات تمام‌روز' ) ); ?></strong>
				<p><?php echo esc_html( $this->copy( 'Enter unavailable dates, one per line, using YYYY-MM-DD (Gregorian). Active appointments cannot be scheduled on these dates.', 'تاریخ‌های عدم دسترسی را هرکدام در یک خط و با قالب میلادی YYYY-MM-DD وارد کنید. در این تاریخ‌ها نوبت فعال ثبت نمی‌شود.' ) ); ?></p>
				<textarea class="large-text" rows="4" name="clinic_professional_unavailable_dates" placeholder="2027-01-01&#10;2027-01-02"><?php echo esc_textarea( implode( "\n", $unavailable_dates ) ); ?></textarea>
			</div>

			<?php
			$unavailable_slots = get_post_meta( $post->ID, self::META_UNAVAILABLE_SLOTS, true );
			$unavailable_slots = is_array( $unavailable_slots ) ? $unavailable_slots : array();
			$slot_lines = array();
			foreach ( $unavailable_slots as $slot ) {
				if ( is_array( $slot ) && isset( $slot['date'], $slot['start'], $slot['end'] ) ) {
					$slot_lines[] = $slot['date'] . ',' . $slot['start'] . ',' . $slot['end'];
				}
			}
			?>
			<div class="cp-professional-form__footer cp-professional-time-off-slots">
				<strong><?php echo esc_html( $this->copy( 'Partial-day unavailability', 'عدم دسترسی در بخشی از روز' ) ); ?></strong>
				<p><?php echo esc_html( $this->copy( 'Enter one date-specific unavailable interval per line: YYYY-MM-DD,HH:MM,HH:MM (Gregorian date, start, end). Example: 2027-01-12,10:30,11:30. Any overlapping active appointment will be blocked. These entries do not repeat weekly.', 'هر بازه عدم دسترسی را در یک خط با قالب تاریخ میلادی، ساعت شروع و پایان وارد کنید: YYYY-MM-DD,HH:MM,HH:MM. مثال: 2027-01-12,10:30,11:30. هر نوبت فعالی که با این بازه هم‌پوشانی داشته باشد ثبت نمی‌شود. این بازه‌ها تکرار هفتگی ندارند.' ) ); ?></p>
				<textarea class="large-text" rows="4" name="clinic_professional_unavailable_slots" placeholder="2027-01-12,10:30,11:30&#10;2027-01-15,14:00,15:00"><?php echo esc_textarea( implode( "\n", $slot_lines ) ); ?></textarea>
			</div>

			<div class="cp-professional-form__footer">
				<strong><?php echo esc_html( $this->copy( 'Classifications', 'دسته‌بندی‌های حرفه‌ای' ) ); ?></strong>
				<p><?php echo esc_html( $this->copy( 'Assign specialties and delivery modes in the taxonomy panels. These are shared with the service catalog.', 'تخصص‌ها و شیوه‌های ارائه را از پنل‌های دسته‌بندی انتخاب کنید. این دسته‌بندی‌ها با کاتالوگ خدمات مشترک هستند.' ) ); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * Saves profile metadata after nonce and capability validation.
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
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$text_fields = array(
			'clinic_professional_title'     => self::META_TITLE,
			'clinic_professional_languages' => self::META_LANGUAGES,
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


		if ( isset( $_POST['clinic_professional_unavailable_dates'] ) && is_string( $_POST['clinic_professional_unavailable_dates'] ) ) {
			$raw_dates = trim( wp_unslash( $_POST['clinic_professional_unavailable_dates'] ) );
			if ( '' === $raw_dates ) {
				delete_post_meta( $post_id, self::META_UNAVAILABLE_DATES );
			} else {
				$lines = preg_split( '/[\\r\\n,]+/', $raw_dates );
				$clean_dates = array();
				$all_dates_valid = ! empty( $lines );
				foreach ( $lines as $line ) {
					$date = trim( sanitize_text_field( $line ) );
					if ( '' === $date ) { continue; }
					if ( ! preg_match( '/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/', $date, $parts ) || ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) {
						$all_dates_valid = false;
						break;
					}
					$clean_dates[] = $date;
				}
				if ( $all_dates_valid && ! empty( $clean_dates ) ) {
					$clean_dates = array_values( array_unique( $clean_dates ) );
					sort( $clean_dates );
					update_post_meta( $post_id, self::META_UNAVAILABLE_DATES, $clean_dates );
				}
			}
		}

		if ( isset( $_POST['clinic_professional_unavailable_slots'] ) && is_string( $_POST['clinic_professional_unavailable_slots'] ) ) {
			$raw_slots = trim( wp_unslash( $_POST['clinic_professional_unavailable_slots'] ) );
			if ( '' === $raw_slots ) {
				delete_post_meta( $post_id, self::META_UNAVAILABLE_SLOTS );
			} else {
				$lines = preg_split( '/[\\r\\n]+/', $raw_slots );
				$clean_slots = array();
				$all_slots_valid = ! empty( $lines );
				foreach ( $lines as $line ) {
					if ( '' === trim( $line ) ) { continue; }
					$parts = array_map( 'trim', explode( ',', sanitize_text_field( $line ) ) );
					if ( 3 !== count( $parts ) || ! preg_match( '/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/', $parts[0], $date_parts ) || ! checkdate( (int) $date_parts[2], (int) $date_parts[3], (int) $date_parts[1] ) || ! preg_match( '/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $parts[1] ) || ! preg_match( '/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $parts[2] ) || $parts[1] >= $parts[2] ) {
						$all_slots_valid = false;
						break;
					}
					$clean_slots[] = array( 'date' => $parts[0], 'start' => $parts[1], 'end' => $parts[2] );
				}
				if ( $all_slots_valid && ! empty( $clean_slots ) ) {
					$unique_slots = array();
					foreach ( $clean_slots as $slot ) {
						$unique_slots[ $slot['date'] . '|' . $slot['start'] . '|' . $slot['end'] ] = $slot;
					}
					$clean_slots = array_values( $unique_slots );
					usort( $clean_slots, function( $a, $b ) {
						return strcmp( $a['date'] . ' ' . $a['start'], $b['date'] . ' ' . $b['start'] );
					} );
					update_post_meta( $post_id, self::META_UNAVAILABLE_SLOTS, $clean_slots );
				}
			}
		}

		if ( isset( $_POST['clinic_professional_hours_present'] ) ) {
			$submitted_hours = isset( $_POST['clinic_professional_hours'] ) && is_array( $_POST['clinic_professional_hours'] ) ? wp_unslash( $_POST['clinic_professional_hours'] ) : array();
			$clean_hours = array();
			$has_enabled_day = false;
			$all_enabled_days_valid = true;
			foreach ( range( 0, 6 ) as $day ) {
				if ( ! isset( $submitted_hours[ $day ] ) || ! is_array( $submitted_hours[ $day ] ) || empty( $submitted_hours[ $day ]['enabled'] ) ) { continue; }
				$has_enabled_day = true;
				$day_data = $submitted_hours[ $day ];
				$start = isset( $day_data['start'] ) && is_string( $day_data['start'] ) ? sanitize_text_field( $day_data['start'] ) : '';
				$end = isset( $day_data['end'] ) && is_string( $day_data['end'] ) ? sanitize_text_field( $day_data['end'] ) : '';
				if ( ! preg_match( '/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $start ) || ! preg_match( '/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $end ) || $start >= $end ) {
					$all_enabled_days_valid = false;
					continue;
				}
				$clean_hours[ $day ] = array( 'start' => $start, 'end' => $end );
			}
			if ( ! $has_enabled_day ) {
				delete_post_meta( $post_id, self::META_WORKING_HOURS );
			} elseif ( $all_enabled_days_valid && ! empty( $clean_hours ) ) {
				update_post_meta( $post_id, self::META_WORKING_HOURS, $clean_hours );
			}
		}
	}

	/** Adds operational columns to the directory table. */
	public function filter_columns( $columns ) {
		$updated = array();
		foreach ( $columns as $key => $label ) {
			if ( 'cb' === $key ) {
				$updated[ $key ] = $label;
				$updated['profile_photo'] = $this->copy( 'Photo', 'تصویر' );
				continue;
			}
			$updated[ $key ] = $label;
			if ( 'title' === $key ) {
				$updated['professional_role'] = $this->copy( 'Role', 'نقش حرفه‌ای' );
				$updated['professional_languages'] = $this->copy( 'Languages', 'زبان‌ها' );
				$updated['professional_specialties'] = $this->copy( 'Specialties', 'تخصص‌ها' );
				$updated['professional_modes'] = $this->copy( 'Delivery modes', 'شیوه ارائه' );
				$updated['professional_status'] = $this->copy( 'Status', 'وضعیت' );
			}
		}
		return $updated;
	}

	/** Renders a directory table cell. */
	public function render_column( $column, $post_id ) {
		if ( 'profile_photo' === $column ) {
			if ( has_post_thumbnail( $post_id ) ) {
				echo get_the_post_thumbnail( $post_id, array( 42, 42 ), array( 'class' => 'cp-professional-avatar' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress thumbnail HTML is escaped by core.
			} else {
				echo '<span class="cp-professional-avatar cp-professional-avatar--empty" aria-hidden="true">' . esc_html( $this->copy( '—', '—' ) ) . '</span>';
			}
		}

		if ( 'professional_role' === $column ) {
			$value = get_post_meta( $post_id, self::META_TITLE, true );
			echo is_string( $value ) && '' !== $value ? esc_html( $value ) : '&mdash;';
		}

		if ( 'professional_languages' === $column ) {
			$value = get_post_meta( $post_id, self::META_LANGUAGES, true );
			echo is_string( $value ) && '' !== $value ? esc_html( $value ) : '&mdash;';
		}

		if ( 'professional_specialties' === $column || 'professional_modes' === $column ) {
			$taxonomy = ( 'professional_specialties' === $column )
				? Clinic_Platform_Service_Catalog::SPECIALTY_TAXONOMY
				: Clinic_Platform_Service_Catalog::MODE_TAXONOMY;
			$terms = get_the_terms( $post_id, $taxonomy );
			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				$names = wp_list_pluck( $terms, 'name' );
				echo esc_html( implode( ', ', $names ) );
			} else {
				echo '&mdash;';
			}
		}

		if ( 'professional_status' === $column ) {
			$status = get_post_meta( $post_id, self::META_STATUS, true );
			$is_active = ( 'inactive' !== $status );
			$label = $is_active ? $this->copy( 'Active', 'فعال' ) : $this->copy( 'Inactive', 'غیرفعال' );
			echo '<span class="cp-professional-status ' . esc_attr( $is_active ? 'is-active' : 'is-inactive' ) . '">' . esc_html( $label ) . '</span>';
		}
	}

	/** Makes role and status columns sortable. */
	public function sortable_columns( $columns ) {
		$columns['professional_role'] = 'professional_role';
		$columns['professional_status'] = 'professional_status';
		return $columns;
	}

	/** Adds status, specialty, and delivery-mode filters to the directory. */
	public function render_list_filters( $post_type ) {
		if ( self::POST_TYPE !== $post_type ) {
			return;
		}

		$selected_status = isset( $_GET['professional_status'] ) && is_string( $_GET['professional_status'] )
			? sanitize_key( wp_unslash( $_GET['professional_status'] ) )
			: '';
		?>
		<label class="screen-reader-text" for="professional-status-filter"><?php echo esc_html( $this->copy( 'Filter by status', 'فیلتر بر اساس وضعیت' ) ); ?></label>
		<select name="professional_status" id="professional-status-filter">
			<option value=""><?php echo esc_html( $this->copy( 'All statuses', 'همه وضعیت‌ها' ) ); ?></option>
			<option value="active" <?php selected( $selected_status, 'active' ); ?>><?php echo esc_html( $this->copy( 'Active', 'فعال' ) ); ?></option>
			<option value="inactive" <?php selected( $selected_status, 'inactive' ); ?>><?php echo esc_html( $this->copy( 'Inactive', 'غیرفعال' ) ); ?></option>
		</select>
		<?php
		$taxonomy_filters = array(
			Clinic_Platform_Service_Catalog::SPECIALTY_TAXONOMY => $this->copy( 'All specialties', 'همه تخصص‌ها' ),
			Clinic_Platform_Service_Catalog::MODE_TAXONOMY      => $this->copy( 'All delivery modes', 'همه شیوه‌ها' ),
		);
		foreach ( $taxonomy_filters as $taxonomy => $label ) {
			$selected = isset( $_GET[ $taxonomy ] ) && is_string( $_GET[ $taxonomy ] )
				? sanitize_title( wp_unslash( $_GET[ $taxonomy ] ) )
				: '';
			wp_dropdown_categories(
				array(
					'show_option_all' => $label,
					'taxonomy'        => $taxonomy,
					'name'            => $taxonomy,
					'orderby'         => 'name',
					'selected'        => $selected,
					'hierarchical'    => true,
					'hide_empty'      => false,
					'value_field'     => 'slug',
					'echo'            => true,
				)
			);
		}
	}

	/** Applies list filters and sorting only to the professional directory query. */
	public function filter_admin_query( $query ) {
		if ( ! is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
			return;
		}
		if ( self::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}

		// Keep existing constraints as a nested group so their relation is preserved.
		$meta_query = array();
		$existing_meta_query = $query->get( 'meta_query' );
		if ( is_array( $existing_meta_query ) && ! empty( $existing_meta_query ) ) {
			$meta_query[] = $existing_meta_query;
		}
		$has_meta_constraints = ! empty( $meta_query );

		$status = isset( $_GET['professional_status'] ) && is_string( $_GET['professional_status'] )
			? sanitize_key( wp_unslash( $_GET['professional_status'] ) )
			: '';
		if ( in_array( $status, array( 'active', 'inactive' ), true ) ) {
			if ( 'active' === $status ) {
				// Older profiles without an explicit status are displayed as active.
				$meta_query['professional_status_filter'] = array(
					'relation' => 'OR',
					array(
						'key'   => self::META_STATUS,
						'value' => 'active',
					),
					array(
						'key'     => self::META_STATUS,
						'compare' => 'NOT EXISTS',
					),
				);
			} else {
				$meta_query['professional_status_filter'] = array(
					'key'   => self::META_STATUS,
					'value' => $status,
				);
			}
			$has_meta_constraints = true;
		}

		$tax_query = array();
		$existing_tax_query = $query->get( 'tax_query' );
		if ( is_array( $existing_tax_query ) && ! empty( $existing_tax_query ) ) {
			$tax_query[] = $existing_tax_query;
		}
		foreach ( array( Clinic_Platform_Service_Catalog::SPECIALTY_TAXONOMY, Clinic_Platform_Service_Catalog::MODE_TAXONOMY ) as $taxonomy ) {
			if ( isset( $_GET[ $taxonomy ] ) && is_string( $_GET[ $taxonomy ] ) ) {
				$term = sanitize_title( wp_unslash( $_GET[ $taxonomy ] ) );
				if ( '' !== $term ) {
					$tax_query[] = array(
						'taxonomy' => $taxonomy,
						'field'    => 'slug',
						'terms'    => $term,
					);
				}
			}
		}
		if ( ! empty( $tax_query ) ) {
			if ( count( $tax_query ) > 1 ) {
				$tax_query = array_merge( array( 'relation' => 'AND' ), $tax_query );
			}
			$query->set( 'tax_query', $tax_query );
		}

		$orderby = isset( $_GET['orderby'] ) && is_string( $_GET['orderby'] )
			? sanitize_key( wp_unslash( $_GET['orderby'] ) )
			: '';
		if ( in_array( $orderby, array( 'professional_role', 'professional_status' ), true ) ) {
			$sort_key = ( 'professional_role' === $orderby ) ? self::META_TITLE : self::META_STATUS;
			$meta_query['professional_sort'] = array(
				'key'     => $sort_key,
				'compare' => 'EXISTS',
				'type'    => 'CHAR',
			);
			$has_meta_constraints = true;

			$order = strtoupper( (string) $query->get( 'order' ) );
			$order = in_array( $order, array( 'ASC', 'DESC' ), true ) ? $order : 'ASC';
			$query->set(
				'orderby',
				array(
					'professional_sort' => $order,
					'title'             => 'ASC',
				)
			);
		}

		if ( $has_meta_constraints ) {
			$query->set( 'meta_query', $meta_query );
		}
	}

	/** Adds a module-specific body class for scoped visual styling. */
	public function admin_body_class( $classes ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && self::POST_TYPE === $screen->post_type ) {
			$classes .= ' clinic-professional-admin';
		}
		return $classes;
	}

	/** Displays a short orientation panel above the professional directory. */
	public function render_directory_intro() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || self::POST_TYPE !== $screen->post_type || 'edit' !== $screen->base ) {
			return;
		}
		?>
		<div class="notice cp-professional-directory-intro">
			<strong><?php echo esc_html( $this->copy( 'Professional directory', 'فهرست متخصصان' ) ); ?></strong>
			<p><?php echo esc_html( $this->copy( 'Manage verified professional profiles, specialties, working languages, and delivery modes. Scheduling and payments are managed in separate workspaces.', 'پروفایل حرفه‌ای، تخصص‌ها، زبان‌های کاری و شیوه ارائه خدمات را مدیریت کنید. زمان‌بندی و پرداخت‌ها در بخش‌های جداگانه مدیریت خواهند شد.' ) ); ?></p>
		</div>
		<?php
	}
}
