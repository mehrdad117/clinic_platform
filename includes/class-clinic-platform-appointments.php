<?php
/**
 * Private appointment scheduling and administration.
 *
 * @package ClinicPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Administrative appointment register.
 *
 * Uses the WordPress site timezone. This module is not a public booking engine
 * and serializes appointment saves with a database advisory lock to prevent
 * concurrent admin requests from creating overlapping active bookings.
 */
class Clinic_Platform_Appointments {

	const POST_TYPE       = 'clinic_appointment';
	const META_CLIENT     = '_clinic_appointment_client';
	const META_PROFESSIONAL = '_clinic_appointment_professional';
	const META_SERVICE    = '_clinic_appointment_service';
	const META_DATE       = '_clinic_appointment_date';
	const META_TIME       = '_clinic_appointment_time';
	const META_DURATION   = '_clinic_appointment_duration';
	const META_MODE       = '_clinic_appointment_mode';
	const META_STATUS     = '_clinic_appointment_status';
	const META_REFERENCE  = '_clinic_appointment_reference';
	const NONCE_ACTION    = 'clinic_appointment_save';
	const NONCE_NAME      = 'clinic_appointment_nonce';

	private function copy( $english, $persian ) {
		return is_rtl() ? $persian : $english;
	}

	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ), 3 );
		add_action( 'add_meta_boxes', array( $this, 'register_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_appointment' ), 10, 2 );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'column_content' ), 10, 2 );
		add_filter( 'manage_edit-' . self::POST_TYPE . '_sortable_columns', array( $this, 'sortable_columns' ) );
		add_action( 'restrict_manage_posts', array( $this, 'list_filters' ) );
		add_action( 'pre_get_posts', array( $this, 'filter_query' ) );
		add_action( 'admin_notices', array( $this, 'admin_notice' ) );
		add_filter( 'admin_body_class', array( $this, 'admin_body_class' ) );
	}

	public function register_post_type() {
		$labels = array(
			'name' => $this->copy( 'Appointments', 'نوبت‌ها' ),
			'singular_name' => $this->copy( 'Appointment', 'نوبت' ),
			'menu_name' => $this->copy( 'Appointments', 'نوبت‌ها' ),
			'add_new_item' => $this->copy( 'Add Appointment', 'ثبت نوبت جدید' ),
			'edit_item' => $this->copy( 'Edit Appointment', 'ویرایش نوبت' ),
			'all_items' => $this->copy( 'All Appointments', 'همه نوبت‌ها' ),
			'search_items' => $this->copy( 'Search Appointments', 'جست‌وجوی نوبت‌ها' ),
			'not_found' => $this->copy( 'No appointments found.', 'نوبتی پیدا نشد.' ),
		);
		$caps = array(
			'edit_posts' => Clinic_Platform::CAPABILITY,
			'edit_others_posts' => Clinic_Platform::CAPABILITY,
			'publish_posts' => Clinic_Platform::CAPABILITY,
			'read_private_posts' => Clinic_Platform::CAPABILITY,
			'delete_posts' => Clinic_Platform::CAPABILITY,
			'delete_private_posts' => Clinic_Platform::CAPABILITY,
			'delete_published_posts' => Clinic_Platform::CAPABILITY,
			'delete_others_posts' => Clinic_Platform::CAPABILITY,
			'edit_private_posts' => Clinic_Platform::CAPABILITY,
			'edit_published_posts' => Clinic_Platform::CAPABILITY,
			'create_posts' => Clinic_Platform::CAPABILITY,
		);
		register_post_type(
			self::POST_TYPE,
			array(
				'labels' => $labels,
				'description' => $this->copy( 'Private operational appointment schedule.', 'برنامه داخلی و محرمانه نوبت‌های کلینیک.' ),
				'public' => false,
				'publicly_queryable' => false,
				'show_ui' => true,
				'show_in_menu' => Clinic_Platform::MENU_SLUG,
				'show_in_rest' => false,
				'has_archive' => false,
				'rewrite' => false,
				'query_var' => false,
				'exclude_from_search' => true,
				'capability_type' => 'post',
				'capabilities' => $caps,
				'map_meta_cap' => true,
				'supports' => array( 'title' ),
			)
		);
	}

	public function register_meta_box() {
		add_meta_box(
			'clinic-appointment-details',
			$this->copy( 'Appointment details', 'جزئیات نوبت' ),
			array( $this, 'render_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	private function options_for_post_type( $post_type, $status = 'any' ) {
		return get_posts(
			array(
				'post_type' => $post_type,
				'post_status' => $status,
				'posts_per_page' => 500,
				'orderby' => 'title',
				'order' => 'ASC',
				'no_found_rows' => true,
			)
		);
	}

	public function render_meta_box( $post ) {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		$client_id = absint( get_post_meta( $post->ID, self::META_CLIENT, true ) );
		$professional_id = absint( get_post_meta( $post->ID, self::META_PROFESSIONAL, true ) );
		$service_id = absint( get_post_meta( $post->ID, self::META_SERVICE, true ) );
		$date = get_post_meta( $post->ID, self::META_DATE, true );
		$time = get_post_meta( $post->ID, self::META_TIME, true );
		$duration = absint( get_post_meta( $post->ID, self::META_DURATION, true ) );
		$mode_id = absint( get_post_meta( $post->ID, self::META_MODE, true ) );
		$status = get_post_meta( $post->ID, self::META_STATUS, true );
		$reference = get_post_meta( $post->ID, self::META_REFERENCE, true );
		$statuses = array(
			'pending' => $this->copy( 'Pending confirmation', 'در انتظار تأیید' ),
			'confirmed' => $this->copy( 'Confirmed', 'تأییدشده' ),
			'completed' => $this->copy( 'Completed', 'انجام‌شده' ),
			'cancelled' => $this->copy( 'Cancelled', 'لغوشده' ),
			'no_show' => $this->copy( 'No-show', 'عدم حضور' ),
		);
		if ( ! isset( $statuses[ $status ] ) ) {
			$status = 'pending';
		}
		$clients = $this->options_for_post_type( Clinic_Platform_Clients::POST_TYPE );
		$professionals = $this->options_for_post_type( Clinic_Platform_Professionals::POST_TYPE );
		$services = $this->options_for_post_type( Clinic_Platform_Service_Catalog::POST_TYPE, 'publish' );
		$all_modes = get_terms(
			array(
				'taxonomy' => Clinic_Platform_Service_Catalog::MODE_TAXONOMY,
				'hide_empty' => false,
			)
		);
		$mode_terms = array();
		if ( ! is_wp_error( $all_modes ) ) {
			foreach ( $all_modes as $term ) {
				$mode_terms[ $term->term_id ] = $term;
			}
		}
		if ( $service_id ) {
			$service_mode_ids = wp_get_object_terms( $service_id, Clinic_Platform_Service_Catalog::MODE_TAXONOMY, array( 'fields' => 'ids' ) );
			if ( is_wp_error( $service_mode_ids ) ) {
				$mode_terms = array();
			} else {
				$mode_terms = array_intersect_key( $mode_terms, array_flip( array_map( 'absint', $service_mode_ids ) ) );
			}
		}
		if ( $professional_id ) {
			$professional_mode_ids = wp_get_object_terms( $professional_id, Clinic_Platform_Service_Catalog::MODE_TAXONOMY, array( 'fields' => 'ids' ) );
			if ( is_wp_error( $professional_mode_ids ) ) {
				$mode_terms = array();
			} elseif ( ! empty( $professional_mode_ids ) ) {
				$mode_terms = array_intersect_key( $mode_terms, array_flip( array_map( 'absint', $professional_mode_ids ) ) );
			}
		}
		?>
		<div class="cp-appointment-form">
			<div class="cp-appointment-form__notice">
				<strong><?php echo esc_html( $this->copy( 'Internal scheduling only', 'فقط برای زمان‌بندی داخلی' ) ); ?></strong>
				<p><?php echo esc_html( $this->copy( 'Use the title field above as a short administrative label. All times use the WordPress site timezone. This module does not send reminders, collect payments, or store clinical notes.', 'عنوان بالای صفحه را به‌عنوان برچسب کوتاه اداری وارد کنید. تمام زمان‌ها بر اساس منطقه زمانی تنظیم‌شده در وردپرس هستند. این ماژول یادآوری ارسال نمی‌کند، پرداخت دریافت نمی‌کند و یادداشت بالینی ذخیره نمی‌کند.' ) ); ?></p>
			</div>
			<div class="cp-appointment-form__reference">
				<span><?php echo esc_html( $this->copy( 'Appointment reference', 'شناسه نوبت' ) ); ?></span>
				<strong><?php echo esc_html( is_string( $reference ) && '' !== $reference ? $reference : $this->copy( 'Assigned after save', 'پس از ذخیره ساخته می‌شود' ) ); ?></strong>
			</div>
			<div class="cp-appointment-form__grid">
				<div class="cp-appointment-field">
					<label for="cp-appt-client"><?php echo esc_html( $this->copy( 'Client', 'مراجع' ) ); ?></label>
					<select required id="cp-appt-client" name="clinic_appointment_client"><option value=""><?php echo esc_html( $this->copy( 'Select a client', 'انتخاب مراجع' ) ); ?></option>
					<?php foreach ( $clients as $item ) : ?><option value="<?php echo esc_attr( $item->ID ); ?>" <?php selected( $client_id, $item->ID ); ?>><?php echo esc_html( $item->post_title ); ?></option><?php endforeach; ?>
					</select>
				</div>
				<div class="cp-appointment-field">
					<label for="cp-appt-professional"><?php echo esc_html( $this->copy( 'Professional', 'متخصص' ) ); ?></label>
					<select required id="cp-appt-professional" name="clinic_appointment_professional"><option value=""><?php echo esc_html( $this->copy( 'Select a professional', 'انتخاب متخصص' ) ); ?></option>
					<?php foreach ( $professionals as $item ) : if ( 'inactive' === get_post_meta( $item->ID, Clinic_Platform_Professionals::META_STATUS, true ) ) { continue; } $item_specialties = wp_get_object_terms( $item->ID, Clinic_Platform_Service_Catalog::SPECIALTY_TAXONOMY, array( 'fields' => 'ids' ) ); $item_specialty_error = is_wp_error( $item_specialties ); $item_specialty_ids = $item_specialty_error ? array() : array_map( 'absint', $item_specialties ); ?><option value="<?php echo esc_attr( $item->ID ); ?>" data-specialties="<?php echo esc_attr( wp_json_encode( $item_specialty_ids ) ); ?>" data-specialty-error="<?php echo $item_specialty_error ? '1' : '0'; ?>" <?php selected( $professional_id, $item->ID ); ?>><?php echo esc_html( $item->post_title ); ?></option><?php endforeach; ?>
					</select>
					<p id="cp-appt-professional-feedback" class="description" aria-live="polite" hidden data-error-message="<?php echo esc_attr( $this->copy( 'Specialty data could not be verified. Refresh the page and try again.', 'اطلاعات تخصصی قابل بررسی نیست؛ صفحه را تازه‌سازی و دوباره تلاش کنید.' ) ); ?>" data-select-service-message="<?php echo esc_attr( $this->copy( 'Select a service to check professional compatibility.', 'برای بررسی سازگاری متخصص، ابتدا خدمت را انتخاب کنید.' ) ); ?>" data-incompatible-message="<?php echo esc_attr( $this->copy( 'The currently saved professional is not compatible with this service. Select another professional before saving.', 'متخصص ذخیره‌شده با این خدمت سازگار نیست؛ پیش از ذخیره متخصص دیگری انتخاب کنید.' ) ); ?>" data-no-match-message="<?php echo esc_attr( $this->copy( 'No active professionals are assigned to the specialty required by this service.', 'هیچ متخصص فعالی با تخصص موردنیاز این خدمت ثبت نشده است.' ) ); ?>"></p>
				</div>
				<div class="cp-appointment-field cp-appointment-field--wide">
					<label for="cp-appt-service"><?php echo esc_html( $this->copy( 'Service', 'خدمت' ) ); ?></label>
					<select required id="cp-appt-service" name="clinic_appointment_service"><option value=""><?php echo esc_html( $this->copy( 'Select a published service', 'انتخاب خدمت منتشرشده' ) ); ?></option>
					<?php foreach ( $services as $item ) : $item_specialties = wp_get_object_terms( $item->ID, Clinic_Platform_Service_Catalog::SPECIALTY_TAXONOMY, array( 'fields' => 'ids' ) ); $item_specialty_error = is_wp_error( $item_specialties ); $item_specialty_ids = $item_specialty_error ? array() : array_map( 'absint', $item_specialties ); ?><option value="<?php echo esc_attr( $item->ID ); ?>" data-specialties="<?php echo esc_attr( wp_json_encode( $item_specialty_ids ) ); ?>" data-specialty-error="<?php echo $item_specialty_error ? '1' : '0'; ?>" <?php selected( $service_id, $item->ID ); ?>><?php echo esc_html( $item->post_title ); ?></option><?php endforeach; ?>
					</select>
				</div>
				<div class="cp-appointment-field">
					<label for="cp-appt-date"><?php echo esc_html( $this->copy( 'Date', 'تاریخ' ) ); ?></label>
					<input required type="date" id="cp-appt-date" name="clinic_appointment_date" value="<?php echo esc_attr( is_string( $date ) ? $date : '' ); ?>" />
				</div>
				<div class="cp-appointment-field">
					<label for="cp-appt-time"><?php echo esc_html( $this->copy( 'Start time', 'ساعت شروع' ) ); ?></label>
					<input required type="time" id="cp-appt-time" name="clinic_appointment_time" value="<?php echo esc_attr( is_string( $time ) ? $time : '' ); ?>" />
				</div>
				<div class="cp-appointment-field">
					<label for="cp-appt-duration"><?php echo esc_html( $this->copy( 'Duration (minutes)', 'مدت (دقیقه)' ) ); ?></label>
					<select required id="cp-appt-duration" name="clinic_appointment_duration">
						<?php foreach ( array( 15, 30, 45, 60, 75, 90, 105, 120, 150, 180, 210, 240 ) as $minutes ) : ?><option value="<?php echo esc_attr( $minutes ); ?>" <?php selected( $duration ? $duration : 60, $minutes ); ?>><?php echo esc_html( $minutes ); ?></option><?php endforeach; ?>
					</select>
				</div>
				<div class="cp-appointment-field">
					<label for="cp-appt-mode"><?php echo esc_html( $this->copy( 'Delivery mode', 'شیوه ارائه' ) ); ?></label>
					<select required id="cp-appt-mode" name="clinic_appointment_mode"><option value=""><?php echo esc_html( $this->copy( 'Select a compatible mode', 'انتخاب شیوه سازگار' ) ); ?></option>
					<?php foreach ( $mode_terms as $term_id => $term ) : ?><option value="<?php echo esc_attr( $term_id ); ?>" <?php selected( $mode_id, $term_id ); ?>><?php echo esc_html( $term->name ); ?></option><?php endforeach; ?>
					</select>
					<p class="description"><?php echo esc_html( $this->copy( 'Modes are limited to those assigned to the selected service and, when configured, the professional.', 'فقط شیوه‌های متصل به خدمت و در صورت تعریف، متخصص قابل انتخاب هستند.' ) ); ?></p>
				</div>
				<div class="cp-appointment-field">
					<label for="cp-appt-status"><?php echo esc_html( $this->copy( 'Appointment status', 'وضعیت نوبت' ) ); ?></label>
					<select id="cp-appt-status" name="clinic_appointment_status"><?php foreach ( $statuses as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status, $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select>
				</div>
			</div>
			<p class="description cp-appointment-timezone"><?php echo esc_html( sprintf( $this->copy( 'Configured site timezone: %s', 'منطقه زمانی تنظیم‌شده سایت: %s' ), wp_timezone_string() ) ); ?></p>
		</div>
		<?php
	}

	private function fail_save( $post_id, $message ) {
		set_transient( 'cp_appt_error_' . get_current_user_id(), $message, 90 );
	}

	private function valid_date_time( $date, $time ) {
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $time ) ) {
			return false;
		}
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . $time, wp_timezone() );
		$errors = DateTimeImmutable::getLastErrors();
		return $parsed instanceof DateTimeImmutable && ( false === $errors || ( 0 === $errors['warning_count'] && 0 === $errors['error_count'] ) ) && $parsed->format( 'Y-m-d H:i' ) === $date . ' ' . $time;
	}

	/**
	 * Acquire one site-scoped scheduling lock for the duration of a save.
	 * A single lock keeps compatibility with MySQL versions that allow only
	 * one named lock per connection. Admin scheduling volume is intentionally
	 * prioritized for correctness over parallel writes.
	 *
	 * @return string|false Lock name on success, false when unavailable.
	 */
	private function acquire_schedule_lock() {
		global $wpdb;

		$lock_name = 'cp_appt_' . md5( $wpdb->prefix . '|' . get_current_blog_id() );
		$locked = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, %d )', $lock_name, 5 ) );

		return '1' === (string) $locked ? $lock_name : false;
	}

	/**
	 * Release the scheduling lock after the conflict check and metadata writes.
	 *
	 * @param string $lock_name Lock name returned by acquire_schedule_lock().
	 */
	private function release_schedule_lock( $lock_name ) {
		global $wpdb;

		if ( is_string( $lock_name ) && '' !== $lock_name ) {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $lock_name ) );
		}
	}


	/**
	 * Checks whether an appointment fits inside the professional's weekly hours.
	 * Unconfigured legacy profiles remain unrestricted; configured schedules fail closed.
	 *
	 * @param int               $professional_id Professional post ID.
	 * @param DateTimeImmutable $start           Appointment start in site timezone.
	 * @param int               $duration        Appointment duration in minutes.
	 * @return bool
	 */
	private function fits_working_hours( $professional_id, $start, $duration ) {
		$hours = get_post_meta( $professional_id, Clinic_Platform_Professionals::META_WORKING_HOURS, true );
		if ( empty( $hours ) ) { return true; }
		if ( ! is_array( $hours ) ) { return false; }
		$day = (int) $start->format( 'w' );
		if ( ! isset( $hours[ $day ] ) || ! is_array( $hours[ $day ] ) || ! isset( $hours[ $day ]['start'], $hours[ $day ]['end'] ) ) { return false; }
		$from = $hours[ $day ]['start'];
		$to = $hours[ $day ]['end'];
		if ( ! is_string( $from ) || ! is_string( $to ) || ! preg_match( '/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $from ) || ! preg_match( '/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $to ) || $from >= $to ) { return false; }
		$end = $start->modify( '+' . absint( $duration ) . ' minutes' );
		return $start->format( 'H:i' ) >= $from && $end->format( 'Y-m-d' ) === $start->format( 'Y-m-d' ) && $end->format( 'H:i' ) <= $to;
	}


	/**
	 * Determines whether a professional is unavailable for the entire date.
	 *
	 * @param int    $professional_id Professional post ID.
	 * @param string $date            Date in site-local Y-m-d format.
	 * @return bool
	 */
	private function is_unavailable_date( $professional_id, $date ) {
		$dates = get_post_meta( $professional_id, Clinic_Platform_Professionals::META_UNAVAILABLE_DATES, true );
		if ( empty( $dates ) ) { return false; }
		if ( ! is_array( $dates ) ) { return true; }
		return in_array( $date, $dates, true );
	}

	/**
	 * Determines whether an appointment overlaps a date-specific unavailable interval.
	 * Corrupt stored interval data fails closed for active appointment saves.
	 *
	 * @param int    $professional_id Professional post ID.
	 * @param string $date            Appointment date in site-local Y-m-d format.
	 * @param string $time            Appointment start in H:i format.
	 * @param int    $duration        Appointment duration in minutes.
	 * @return bool
	 */
	private function overlaps_unavailable_slot( $professional_id, $date, $time, $duration ) {
		$slots = get_post_meta( $professional_id, Clinic_Platform_Professionals::META_UNAVAILABLE_SLOTS, true );
		if ( empty( $slots ) ) { return false; }
		if ( ! is_array( $slots ) ) { return true; }
		$appointment_start = (int) substr( $time, 0, 2 ) * 60 + (int) substr( $time, 3, 2 );
		$appointment_end = $appointment_start + absint( $duration );
		foreach ( $slots as $slot ) {
			if ( ! is_array( $slot ) || ! isset( $slot['date'], $slot['start'], $slot['end'] ) || ! is_string( $slot['date'] ) || ! is_string( $slot['start'] ) || ! is_string( $slot['end'] ) || ! preg_match( '/^\\d{4}-\\d{2}-\\d{2}$/', $slot['date'], $date_parts ) || ! checkdate( (int) $date_parts[2], (int) $date_parts[3], (int) $date_parts[1] ) || ! preg_match( '/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $slot['start'] ) || ! preg_match( '/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $slot['end'] ) || $slot['start'] >= $slot['end'] ) {
				return true;
			}
			if ( $slot['date'] !== $date ) { continue; }
			$slot_start = (int) substr( $slot['start'], 0, 2 ) * 60 + (int) substr( $slot['start'], 3, 2 );
			$slot_end = (int) substr( $slot['end'], 0, 2 ) * 60 + (int) substr( $slot['end'], 3, 2 );
			if ( $appointment_start < $slot_end && $appointment_end > $slot_start ) {
				return true;
			}
		}
		return false;
	}

	private function has_conflict( $post_id, $professional_id, $client_id, $date, $time, $duration ) {
		$appointments = get_posts(
			array(
				'post_type' => self::POST_TYPE,
				'post_status' => array( 'publish', 'private', 'draft', 'pending' ),
				'posts_per_page' => -1,
				'meta_query' => array(
					array( 'key' => self::META_DATE, 'value' => $date, 'compare' => '=' ),
					array( 'key' => self::META_STATUS, 'value' => array( 'pending', 'confirmed' ), 'compare' => 'IN' ),
				),
				'fields' => 'ids',
				'no_found_rows' => true,
			)
		);
		$start_dt = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . $time, wp_timezone() );
		if ( ! $start_dt ) {
			return true;
		}
		$start = $start_dt->getTimestamp();
		$end = $start + ( $duration * 60 );
		foreach ( $appointments as $other_id ) {
			if ( (int) $post_id === (int) $other_id ) {
				continue;
			}
			$other_professional = absint( get_post_meta( $other_id, self::META_PROFESSIONAL, true ) );
			$other_client = absint( get_post_meta( $other_id, self::META_CLIENT, true ) );
			if ( $professional_id !== $other_professional && $client_id !== $other_client ) {
				continue;
			}
			$other_time = get_post_meta( $other_id, self::META_TIME, true );
			$other_duration = absint( get_post_meta( $other_id, self::META_DURATION, true ) );
			if ( ! is_string( $other_time ) || ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $other_time ) || $other_duration < 1 ) {
				continue;
			}
			$other_dt = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . $other_time, wp_timezone() );
			if ( ! $other_dt ) {
				continue;
			}
			$other_start = $other_dt->getTimestamp();
			$other_end = $other_start + ( $other_duration * 60 );
			if ( $start < $other_end && $end > $other_start ) {
				return true;
			}
		}
		return false;
	}

	public function save_appointment( $post_id, $post ) {
		if ( ! $post instanceof WP_Post || self::POST_TYPE !== $post->post_type || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! is_string( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$client_id = isset( $_POST['clinic_appointment_client'] ) ? absint( $_POST['clinic_appointment_client'] ) : 0;
		$professional_id = isset( $_POST['clinic_appointment_professional'] ) ? absint( $_POST['clinic_appointment_professional'] ) : 0;
		$service_id = isset( $_POST['clinic_appointment_service'] ) ? absint( $_POST['clinic_appointment_service'] ) : 0;
		$date = isset( $_POST['clinic_appointment_date'] ) && is_string( $_POST['clinic_appointment_date'] ) ? sanitize_text_field( wp_unslash( $_POST['clinic_appointment_date'] ) ) : '';
		$time = isset( $_POST['clinic_appointment_time'] ) && is_string( $_POST['clinic_appointment_time'] ) ? sanitize_text_field( wp_unslash( $_POST['clinic_appointment_time'] ) ) : '';
		$duration = isset( $_POST['clinic_appointment_duration'] ) ? absint( $_POST['clinic_appointment_duration'] ) : 0;
		$mode_id = isset( $_POST['clinic_appointment_mode'] ) ? absint( $_POST['clinic_appointment_mode'] ) : 0;
		$status = isset( $_POST['clinic_appointment_status'] ) && is_string( $_POST['clinic_appointment_status'] ) ? sanitize_key( wp_unslash( $_POST['clinic_appointment_status'] ) ) : 'pending';

		$client = get_post( $client_id );
		$professional = get_post( $professional_id );
		$service = get_post( $service_id );
		if ( ! $client || Clinic_Platform_Clients::POST_TYPE !== $client->post_type || in_array( get_post_meta( $client_id, Clinic_Platform_Clients::META_STATUS, true ), array( 'inactive', 'archived' ), true ) ) {
			$this->fail_save( $post_id, $this->copy( 'Select a valid, non-archived client.', 'یک مراجع معتبر و بایگانی‌نشده انتخاب کنید.' ) );
			return;
		}
		if ( ! $professional || Clinic_Platform_Professionals::POST_TYPE !== $professional->post_type || 'inactive' === get_post_meta( $professional_id, Clinic_Platform_Professionals::META_STATUS, true ) ) {
			$this->fail_save( $post_id, $this->copy( 'Select an active professional.', 'یک متخصص فعال انتخاب کنید.' ) );
			return;
		}
		if ( ! $service || Clinic_Platform_Service_Catalog::POST_TYPE !== $service->post_type || 'publish' !== $service->post_status ) {
			$this->fail_save( $post_id, $this->copy( 'Select a published service.', 'یک خدمت منتشرشده انتخاب کنید.' ) );
			return;
		}
		if ( ! $this->valid_date_time( $date, $time ) || ! in_array( $duration, array( 15, 30, 45, 60, 75, 90, 105, 120, 150, 180, 210, 240 ), true ) ) {
			$this->fail_save( $post_id, $this->copy( 'Enter a valid date, time, and duration.', 'تاریخ، ساعت و مدت معتبر وارد کنید.' ) );
			return;
		}
		$start_for_day = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . $time, wp_timezone() );
		if ( ! $start_for_day || $start_for_day->modify( '+' . $duration . ' minutes' )->format( 'Y-m-d' ) !== $date ) {
			$this->fail_save( $post_id, $this->copy( 'The appointment must end before midnight. Split overnight work into separate appointments.', 'نوبت باید پیش از نیمه‌شب پایان یابد؛ فعالیت شبانه را به نوبت‌های جدا تقسیم کنید.' ) );
			return;
		}

		$allowed_statuses = array( 'pending', 'confirmed', 'completed', 'cancelled', 'no_show' );
		if ( ! in_array( $status, $allowed_statuses, true ) ) {
			$status = 'pending';
		}

		if ( in_array( $status, array( 'pending', 'confirmed' ), true ) && $this->is_unavailable_date( $professional_id, $date ) ) {
			$this->fail_save( $post_id, $this->copy( 'The professional is marked unavailable on this date.', 'این متخصص در تاریخ انتخاب‌شده در دسترس نیست.' ) );
			return;
		}
		if ( in_array( $status, array( 'pending', 'confirmed' ), true ) && $this->overlaps_unavailable_slot( $professional_id, $date, $time, $duration ) ) {
			$this->fail_save( $post_id, $this->copy( 'The appointment overlaps a date-specific unavailable time interval for this professional.', 'زمان نوبت با بازه عدم دسترسی ثبت‌شده برای این متخصص هم‌پوشانی دارد.' ) );
			return;
		}
		if ( in_array( $status, array( 'pending', 'confirmed' ), true ) && ! $this->fits_working_hours( $professional_id, $start_for_day, $duration ) ) {
			$this->fail_save( $post_id, $this->copy( 'The appointment falls outside this professional\'s configured working hours.', 'زمان نوبت خارج از ساعات کاری ثبت‌شده این متخصص است.' ) );
			return;
		}
		$service_specialties = wp_get_object_terms( $service_id, Clinic_Platform_Service_Catalog::SPECIALTY_TAXONOMY, array( 'fields' => 'ids' ) );
		$professional_specialties = wp_get_object_terms( $professional_id, Clinic_Platform_Service_Catalog::SPECIALTY_TAXONOMY, array( 'fields' => 'ids' ) );
		if ( is_wp_error( $service_specialties ) || is_wp_error( $professional_specialties ) ) {
			$this->fail_save( $post_id, $this->copy( 'Professional/service classifications could not be verified. Please try again.', 'دسته‌بندی تخصصی خدمت یا متخصص قابل بررسی نیست؛ لطفاً دوباره تلاش کنید.' ) );
			return;
		}
		$service_specialties = array_map( 'absint', $service_specialties );
		$professional_specialties = array_map( 'absint', $professional_specialties );
		if ( ! empty( $service_specialties ) && ( empty( $professional_specialties ) || empty( array_intersect( $service_specialties, $professional_specialties ) ) ) ) {
			$this->fail_save( $post_id, $this->copy( 'The selected professional is not assigned to a specialty required by this service.', 'تخصص ثبت‌شده متخصص با تخصص موردنیاز این خدمت هم‌خوانی ندارد.' ) );
			return;
		}

		$service_modes = wp_get_object_terms( $service_id, Clinic_Platform_Service_Catalog::MODE_TAXONOMY, array( 'fields' => 'ids' ) );
		$professional_modes = wp_get_object_terms( $professional_id, Clinic_Platform_Service_Catalog::MODE_TAXONOMY, array( 'fields' => 'ids' ) );
		if ( is_wp_error( $service_modes ) || is_wp_error( $professional_modes ) ) {
			$this->fail_save( $post_id, $this->copy( 'Delivery-mode compatibility could not be verified. Please try again.', 'سازگاری شیوه ارائه قابل بررسی نیست؛ لطفاً دوباره تلاش کنید.' ) );
			return;
		}
		$service_modes = array_map( 'absint', $service_modes );
		$professional_modes = array_map( 'absint', $professional_modes );
		if ( ! in_array( $mode_id, $service_modes, true ) || ( ! empty( $professional_modes ) && ! in_array( $mode_id, $professional_modes, true ) ) ) {
			$this->fail_save( $post_id, $this->copy( 'Choose a delivery mode assigned to the service and compatible with the professional.', 'شیوه‌ای انتخاب کنید که به خدمت و در صورت تعریف به متخصص متصل باشد.' ) );
			return;
		}
		$lock_name = $this->acquire_schedule_lock();
		if ( false === $lock_name ) {
			$this->fail_save( $post_id, $this->copy( 'The scheduling system could not obtain a safe save lock. No changes were made; please retry.', 'قفل ایمن زمان‌بندی در دسترس نیست. تغییری ذخیره نشد؛ لطفاً دوباره تلاش کنید.' ) );
			return;
		}

		try {
			if ( in_array( $status, array( 'pending', 'confirmed' ), true ) && $this->has_conflict( $post_id, $professional_id, $client_id, $date, $time, $duration ) ) {
				$this->fail_save( $post_id, $this->copy( 'Time conflict: this professional or client already has an overlapping pending/confirmed appointment.', 'تداخل زمانی: برای این متخصص یا مراجع در این بازه نوبت در انتظار یا تأییدشده دیگری ثبت شده است.' ) );
				return;
			}

			$values = array(
				self::META_CLIENT => $client_id,
				self::META_PROFESSIONAL => $professional_id,
				self::META_SERVICE => $service_id,
				self::META_DATE => $date,
				self::META_TIME => $time,
				self::META_DURATION => $duration,
				self::META_MODE => $mode_id,
				self::META_STATUS => $status,
			);
			foreach ( $values as $key => $value ) {
				update_post_meta( $post_id, $key, $value );
			}
			$reference = get_post_meta( $post_id, self::META_REFERENCE, true );
			if ( ! is_string( $reference ) || '' === $reference ) {
				update_post_meta( $post_id, self::META_REFERENCE, 'AP-' . gmdate( 'Y' ) . '-' . str_pad( (string) $post_id, 6, '0', STR_PAD_LEFT ) );
			}
			delete_transient( 'cp_appt_error_' . get_current_user_id() );
		} finally {
			$this->release_schedule_lock( $lock_name );
		}
	}

	public function columns( $columns ) {
		$updated = array();
		foreach ( $columns as $key => $label ) {
			if ( 'cb' === $key ) {
				$updated[ $key ] = $label;
				$updated['appt_date'] = $this->copy( 'Date / Time', 'تاریخ / ساعت' );
				continue;
			}
			$updated[ $key ] = $label;
			if ( 'title' === $key ) {
				$updated['appt_client'] = $this->copy( 'Client', 'مراجع' );
				$updated['appt_professional'] = $this->copy( 'Professional', 'متخصص' );
				$updated['appt_service'] = $this->copy( 'Service', 'خدمت' );
				$updated['appt_status'] = $this->copy( 'Status', 'وضعیت' );
			}
		}
		return $updated;
	}

	public function column_content( $column, $post_id ) {
		if ( 'appt_date' === $column ) {
			$date = get_post_meta( $post_id, self::META_DATE, true );
			$time = get_post_meta( $post_id, self::META_TIME, true );
			$display = is_string( $date ) && '' !== $date ? $date : '';
			if ( is_string( $time ) && '' !== $time ) {
				$display = '' !== $display ? $display . ' · ' . $time : $time;
			}
			echo esc_html( '' !== $display ? $display : '—' );
		} elseif ( 'appt_client' === $column ) {
			echo esc_html( get_the_title( absint( get_post_meta( $post_id, self::META_CLIENT, true ) ) ) );
		} elseif ( 'appt_professional' === $column ) {
			echo esc_html( get_the_title( absint( get_post_meta( $post_id, self::META_PROFESSIONAL, true ) ) ) );
		} elseif ( 'appt_service' === $column ) {
			echo esc_html( get_the_title( absint( get_post_meta( $post_id, self::META_SERVICE, true ) ) ) );
		} elseif ( 'appt_status' === $column ) {
			$status = get_post_meta( $post_id, self::META_STATUS, true );
			$labels = array(
				'pending' => $this->copy( 'Pending', 'در انتظار' ),
				'confirmed' => $this->copy( 'Confirmed', 'تأییدشده' ),
				'completed' => $this->copy( 'Completed', 'انجام‌شده' ),
				'cancelled' => $this->copy( 'Cancelled', 'لغوشده' ),
				'no_show' => $this->copy( 'No-show', 'عدم حضور' ),
			);
			$classes = array( 'pending' => 'is-pending', 'confirmed' => 'is-confirmed', 'completed' => 'is-completed', 'cancelled' => 'is-cancelled', 'no_show' => 'is-noshow' );
			$key = isset( $labels[ $status ] ) ? $status : 'pending';
			echo '<span class="cp-appointment-status ' . esc_attr( $classes[ $key ] ) . '">' . esc_html( $labels[ $key ] ) . '</span>';
		}
	}

	public function sortable_columns( $columns ) {
		$columns['appt_date'] = 'appt_date';
		$columns['appt_status'] = 'appt_status';
		return $columns;
	}

	public function list_filters( $post_type ) {
		if ( self::POST_TYPE !== $post_type ) {
			return;
		}
		$current = isset( $_GET['appt_status'] ) && is_string( $_GET['appt_status'] ) ? sanitize_key( wp_unslash( $_GET['appt_status'] ) ) : '';
		$labels = array(
			'' => $this->copy( 'All statuses', 'همه وضعیت‌ها' ),
			'pending' => $this->copy( 'Pending', 'در انتظار' ),
			'confirmed' => $this->copy( 'Confirmed', 'تأییدشده' ),
			'completed' => $this->copy( 'Completed', 'انجام‌شده' ),
			'cancelled' => $this->copy( 'Cancelled', 'لغوشده' ),
			'no_show' => $this->copy( 'No-show', 'عدم حضور' ),
		);
		echo '<select name="appt_status" id="appt-status-filter">';
		foreach ( $labels as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '" ' . selected( $current, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		$date = isset( $_GET['appt_date'] ) && is_string( $_GET['appt_date'] ) ? sanitize_text_field( wp_unslash( $_GET['appt_date'] ) ) : '';
		echo '<label class="screen-reader-text" for="appt-date-filter">' . esc_html( $this->copy( 'Filter by date', 'فیلتر بر اساس تاریخ' ) ) . '</label>';
		echo '<input type="date" id="appt-date-filter" name="appt_date" value="' . esc_attr( $date ) . '" />';
	}

	public function filter_query( $query ) {
		if ( ! is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() || self::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}

		$meta_query = array( 'relation' => 'AND' );
		$existing_meta_query = $query->get( 'meta_query' );
		if ( is_array( $existing_meta_query ) && ! empty( $existing_meta_query ) ) {
			$meta_query[] = $existing_meta_query;
		}

		if ( isset( $_GET['appt_status'] ) && is_string( $_GET['appt_status'] ) ) {
			$status = sanitize_key( wp_unslash( $_GET['appt_status'] ) );
			if ( in_array( $status, array( 'pending', 'confirmed', 'completed', 'cancelled', 'no_show' ), true ) ) {
				$meta_query['appt_status_filter'] = array(
					'key'   => self::META_STATUS,
					'value' => $status,
				);
			}
		}

		if ( isset( $_GET['appt_date'] ) && is_string( $_GET['appt_date'] ) ) {
			$date = sanitize_text_field( wp_unslash( $_GET['appt_date'] ) );
			if ( preg_match( '/^\\d{4}-\\d{2}-\\d{2}$/', $date ) ) {
				$meta_query['appt_date_filter'] = array(
					'key'   => self::META_DATE,
					'value' => $date,
				);
			}
		}

		$orderby = $query->get( 'orderby' );
		$order = strtoupper( (string) $query->get( 'order' ) );
		$order = in_array( $order, array( 'ASC', 'DESC' ), true ) ? $order : 'ASC';

		if ( 'appt_date' === $orderby ) {
			// Sort by both date and time; otherwise same-day appointments appear
			// in title order, which is misleading in a scheduling workspace.
			$meta_query['appt_date_sort'] = array(
				'key'     => self::META_DATE,
				'compare' => 'EXISTS',
				'type'    => 'CHAR',
			);
			$meta_query['appt_time_sort'] = array(
				'key'     => self::META_TIME,
				'compare' => 'EXISTS',
				'type'    => 'CHAR',
			);
			$query->set(
				'orderby',
				array(
					'appt_date_sort' => $order,
					'appt_time_sort' => $order,
					'title'          => 'ASC',
				)
			);
		} elseif ( 'appt_status' === $orderby ) {
			$meta_query['appt_status_sort'] = array(
				'key'     => self::META_STATUS,
				'compare' => 'EXISTS',
				'type'    => 'CHAR',
			);
			$query->set(
				'orderby',
				array(
					'appt_status_sort' => $order,
					'title'            => 'ASC',
				)
			);
		}

		if ( count( $meta_query ) > 1 ) {
			$query->set( 'meta_query', $meta_query );
		}
	}

	public function admin_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}

		// Give the appointment directory context without repeating the form notice.
		if ( 'edit' === $screen->base ) {
			echo '<div class="notice notice-info cp-appointment-directory-intro"><p><strong>' . esc_html( $this->copy( 'Private appointment schedule', 'برنامه داخلی نوبت‌های کلینیک' ) ) . '</strong> ' . esc_html( $this->copy( 'This workspace is for internal scheduling. Confirm the client, professional, service, and site timezone before saving. It does not send reminders or collect payments.', 'این بخش برای زمان‌بندی داخلی است. پیش از ذخیره، مراجع، متخصص، خدمت و منطقه زمانی سایت را بررسی کنید. این بخش یادآوری ارسال نمی‌کند و پرداخت دریافت نمی‌کند.' ) ) . '</p></div>';
		}

		$message = get_transient( 'cp_appt_error_' . get_current_user_id() );
		if ( is_string( $message ) && '' !== $message ) {
			delete_transient( 'cp_appt_error_' . get_current_user_id() );
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
		}
	}

	public function admin_body_class( $classes ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && self::POST_TYPE === $screen->post_type ) {
			$classes .= ' clinic-appointment-admin';
		}
		return $classes;
	}
}
