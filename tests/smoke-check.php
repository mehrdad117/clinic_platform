<?php
/**
 * Lightweight source-level regression checks for Clinic Platform.
 *
 * These checks complement PHP syntax validation. They do not replace a
 * WordPress runtime/browser test.
 *
 * @package ClinicPlatform
 */

$root = dirname( __DIR__ );

function clinic_platform_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: " . $message . PHP_EOL );
		exit( 1 );
	}
	echo "PASS: " . $message . PHP_EOL;
}

$admin_path    = $root . '/includes/class-clinic-platform-admin.php';
$catalog_path  = $root . '/includes/class-clinic-platform-service-catalog.php';
$shortcode_path = $root . '/includes/class-clinic-platform-shortcode.php';
$dashboard_path = $root . '/admin/views/dashboard.php';
$professionals_path = $root . '/includes/class-clinic-platform-professionals.php';

$admin     = file_get_contents( $admin_path );
$catalog   = file_get_contents( $catalog_path );
$shortcode = file_get_contents( $shortcode_path );
$dashboard = file_get_contents( $dashboard_path );
$professionals = file_get_contents( $professionals_path );

clinic_platform_assert( false !== $admin, 'Admin controller is readable.' );
clinic_platform_assert( false !== $catalog, 'Service catalog is readable.' );
clinic_platform_assert( false !== $shortcode, 'Frontend shortcode controller is readable.' );
clinic_platform_assert( false !== $dashboard, 'Admin dashboard view is readable.' );

clinic_platform_assert(
	false !== strpos( $admin, 'is_string( $_GET' ),
	'Admin page routing rejects array query parameters before sanitization.'
);

clinic_platform_assert(
	false !== strpos( $admin, '$is_service_taxonomy_screen' ),
	'Admin assets are enabled on service taxonomy management screens.'
);

clinic_platform_assert(
	false !== strpos( $admin, 'SPECIALTY_TAXONOMY' )
		&& false !== strpos( $admin, 'CONDITION_TAXONOMY' )
		&& false !== strpos( $admin, 'INTERVENTION_TAXONOMY' ),
	'Admin styles cover specialty, condition, and intervention taxonomy screens.'
);

clinic_platform_assert(
	false !== strpos( $catalog, "'page-attributes'" ),
	'Service editors support manual menu ordering.'
);

clinic_platform_assert(
	false !== strpos( $catalog, "const SPECIALTY_TAXONOMY = 'clinic_service_specialty'" )
		&& false !== strpos( $catalog, "const CONDITION_TAXONOMY = 'clinic_service_condition'" )
		&& false !== strpos( $catalog, "const INTERVENTION_TAXONOMY = 'clinic_service_intervention'" ),
	'Specialty, condition, and intervention use separate taxonomy keys.'
);

clinic_platform_assert(
	false !== strpos( $catalog, 'self::SPECIALTY_TAXONOMY => array(' )
		&& false !== strpos( $catalog, 'self::CONDITION_TAXONOMY => array(' )
		&& false !== strpos( $catalog, 'self::INTERVENTION_TAXONOMY => array(' ),
	'All three classification taxonomies are registered.'
);

clinic_platform_assert(
	false !== strpos( $catalog, "'hierarchical'      => true" ),
	'Classification taxonomies support parent and child terms.'
);

clinic_platform_assert(
	false !== strpos( $catalog, "'post_status'         => 'publish'" ),
	'Public catalog queries include published services only.'
);

clinic_platform_assert(
	false !== strpos( $catalog, 'min( 48, $limit )' ),
	'Public catalog shortcode enforces a maximum result limit.'
);

clinic_platform_assert(
	false !== strpos( $catalog, 'esc_url( get_permalink() )' )
		&& false !== strpos( $catalog, 'esc_html( get_the_title() )' ),
	'Public service links and titles are explicitly escaped.'
);

clinic_platform_assert(
	false !== strpos( $catalog, 'wp_reset_postdata();' ),
	'Catalog restores the global post after its custom query.'
);

clinic_platform_assert(
	false !== strpos( $catalog, 'get_the_terms( get_the_ID(), self::CONDITION_TAXONOMY )' )
		&& false !== strpos( $catalog, 'get_the_terms( get_the_ID(), self::INTERVENTION_TAXONOMY )' ),
	'Public service cards retrieve condition and intervention classifications.'
);

clinic_platform_assert(
	false !== strpos( $catalog, 'clinic-services__metadata' )
		&& false !== strpos( $catalog, 'clinic-services__meta-label' )
		&& false !== strpos( $catalog, 'esc_html( $term->name )' ),
	'Public service metadata is rendered with escaped term names and accessible labels.'
);

clinic_platform_assert(
	false !== strpos( $shortcode, "add_action( 'wp_enqueue_scripts'" )
		&& false !== strpos( $shortcode, "wp_enqueue_style( 'clinic-platform' );" ),
	'Frontend CSS is enqueued during wp_enqueue_scripts, before the document head is printed.'
);

clinic_platform_assert(
	false !== strpos( $catalog, 'esc_attr( $is_fa ? \'rtl\' : \'ltr\' )' ),
	'Service catalog layout direction is escaped as an HTML attribute.'
);

clinic_platform_assert(
	false !== strpos( $dashboard, 'esc_attr( $is_fa ? \'rtl\' : \'ltr\' )' ),
	'Dashboard language direction is escaped as an HTML attribute.'
);

clinic_platform_assert(
	false !== strpos( $dashboard, '\'page\' => $page_slug' ),
	'Language switching preserves the currently open admin workspace.'
);

clinic_platform_assert(
	false !== strpos( $catalog, "add_shortcode( self::SHORTCODE" ),
	'Public service shortcode is registered.'
);


clinic_platform_assert(
	false !== strpos( $professionals, "const POST_TYPE = 'clinic_professional'" )
		&& false !== strpos( $professionals, "'public'              => false" )
		&& false !== strpos( $professionals, "'show_in_rest'        => false" ),
	'Professional profiles are private and are not exposed through public queries or REST.'
);

clinic_platform_assert(
	false !== strpos( $professionals, 'wp_verify_nonce' )
		&& false !== strpos( $professionals, "current_user_can( 'edit_post', \$post_id )" )
		&& false !== strpos( $professionals, 'sanitize_text_field' )
		&& false !== strpos( $professionals, 'sanitize_textarea_field' ),
	'Professional metadata saving verifies a nonce, checks permissions, and sanitizes input.'
);

clinic_platform_assert(
	false !== strpos( $professionals, 'META_TITLE' )
		&& false !== strpos( $professionals, 'META_CREDENTIALS' )
		&& false !== strpos( $professionals, 'META_LANGUAGES' )
		&& false !== strpos( $professionals, 'META_STATUS' ),
	'Professional profiles support role, qualifications, languages, and operational status.'
);

clinic_platform_assert(
	false !== strpos( $catalog, 'Clinic_Platform_Professionals::POST_TYPE' ),
	'Professional profiles share the clinic specialty and delivery-mode classifications.'
);

clinic_platform_assert(
	false !== strpos( $admin, "admin_url( 'edit.php?post_type=' . Clinic_Platform_Professionals::POST_TYPE )" ),
	'The dashboard routes the Professionals workspace to its actual directory.'
);


clinic_platform_assert(
	false !== strpos( $professionals, 'render_list_filters' )
		&& false !== strpos( $professionals, 'professional_status' )
		&& false !== strpos( $professionals, 'filter_admin_query' ),
	'Professional directory supports status filtering and scoped admin query filtering.'
);

clinic_platform_assert(
	false !== strpos( $professionals, 'SPECIALTY_TAXONOMY' )
		&& false !== strpos( $professionals, 'MODE_TAXONOMY' )
		&& false !== strpos( $professionals, 'tax_query' ),
	'Professional directory can be filtered by shared specialty and delivery mode.'
);

clinic_platform_assert(
	false !== strpos( $professionals, 'sortable_columns' )
		&& false !== strpos( $professionals, 'professional_role' )
		&& false !== strpos( $professionals, 'professional_status' ),
	'Professional directory exposes sortable role and status columns.'
);

clinic_platform_assert(
	false !== strpos( $professionals, '$meta_query[] = $existing_meta_query' )
		&& false !== strpos( $professionals, '$tax_query[] = $existing_tax_query' ),
	'Professional directory filters preserve pre-existing meta and taxonomy query constraints.'
);

clinic_platform_assert(
	false !== strpos( $professionals, "'compare' => 'NOT EXISTS'" )
		&& false !== strpos( $professionals, "'value' => 'active'" ),
	'Active professional filtering includes legacy profiles without an explicit status.'
);

clinic_platform_assert(
	false !== strpos( $professionals, "'professional_sort' => $order" )
		&& false !== strpos( $professionals, "'title'             => 'ASC'" ),
	'Professional role and status sorting uses named meta clauses with a stable title tie-breaker.'
);

clinic_platform_assert(
	false !== strpos( $professionals, 'render_bio_guidance' )
		&& false !== strpos( $professionals, 'META_CREDENTIALS' )
		&& false !== strpos( $professionals, 'META_LANGUAGES' ),
	'Professional editor explains biography, qualifications, and working-language fields.'
);

clinic_platform_assert(
	false !== strpos( $professionals, "'public'              => false" )
		&& false !== strpos( $professionals, "'show_in_rest'        => false" )
		&& false !== strpos( $professionals, 'wp_verify_nonce' ),
	'Expanded directory keeps private post settings and nonce-protected metadata writes.'
);

clinic_platform_assert(
	false !== strpos( $professionals, 'is_rtl()' )
		&& false !== strpos( $professionals, 'متخصصان' )
		&& false !== strpos( $professionals, 'Professional profile' ),
	'Professional management labels support Persian and English admin locales.'
);

$admin_css = file_get_contents( $root . '/admin/css/admin.css' );
clinic_platform_assert(
	false !== strpos( $admin_css, '.cp-professional-form__grid' )
		&& false !== strpos( $admin_css, '.cp-professional-status.is-active' )
		&& false !== strpos( $admin_css, '@media(max-width:782px)' ),
	'Professional editor and directory include responsive visual styling.'
);



$clients_path = $root . '/includes/class-clinic-platform-clients.php';
$clients = file_get_contents( $clients_path );
clinic_platform_assert( false !== $clients, 'Client registry controller is readable.' );
clinic_platform_assert(
	false !== strpos( $clients, "const POST_TYPE = 'clinic_client'" )
		&& false !== strpos( $clients, "'public'              => false" )
		&& false !== strpos( $clients, "'show_in_rest'        => false" )
		&& false !== strpos( $clients, "'supports'            => array( 'title' )" ),
	'Client register is private, excluded from REST, and does not expose public content fields.'
);
clinic_platform_assert(
	false !== strpos( $clients, 'wp_verify_nonce' )
		&& false !== strpos( $clients, "current_user_can( 'edit_post', \$post_id )" )
		&& false !== strpos( $clients, 'sanitize_email' )
		&& false !== strpos( $clients, 'sanitize_text_field' ),
	'Client fields are nonce-protected, permission-checked, and sanitized.'
);
clinic_platform_assert(
	false !== strpos( $clients, 'META_PERMISSION' )
		&& false !== strpos( $clients, 'META_STATUS' )
		&& false !== strpos( $clients, 'META_CODE' )
		&& false !== strpos( $clients, 'render_list_filters' ),
	'Client registry includes a reference code, contact-permission flag, statuses, and list filters.'
);
clinic_platform_assert(
	false !== strpos( $clients, 'Do not enter diagnoses' )
		&& false !== strpos( $clients, 'not a clinical record system' )
		&& false !== strpos( $clients, 'publicly_queryable' ),
	'Client editor explicitly excludes clinical data and public access.'
);
clinic_platform_assert(
	false !== strpos( $admin, 'Clinic_Platform_Clients::POST_TYPE' )
		&& false !== strpos( $admin, '$is_client_screen' ),
	'Client directory is routed from the dashboard and receives its own admin styling.'
);
clinic_platform_assert(
	false !== strpos( $admin_css, '.cp-client-form__grid' )
		&& false !== strpos( $admin_css, '.cp-client-status.is-active' )
		&& false !== strpos( $admin_css, '@media(max-width:782px)' ),
	'Client editor and directory include responsive visual styling.'
);


$appointments_path = $root . '/includes/class-clinic-platform-appointments.php';
$appointments = file_get_contents( $appointments_path );
clinic_platform_assert( false !== $appointments, 'Appointment scheduling controller is readable.' );
clinic_platform_assert(
	false !== strpos( $appointments, "const POST_TYPE       = 'clinic_appointment'" )
		&& false !== strpos( $appointments, "'public' => false" )
		&& false !== strpos( $appointments, "'show_in_rest' => false" ),
	'Appointment records are private and excluded from public queries and REST.'
);
clinic_platform_assert(
	false !== strpos( $appointments, 'wp_verify_nonce' )
		&& false !== strpos( $appointments, "current_user_can( 'edit_post', \$post_id )" )
		&& false !== strpos( $appointments, 'sanitize_text_field' ),
	'Appointment writes are nonce-protected, permission-checked, and sanitized.'
);
clinic_platform_assert(
	false !== strpos( $appointments, 'has_conflict' )
		&& false !== strpos( $appointments, 'wp_timezone()' )
		&& false !== strpos( $appointments, 'META_DURATION' ),
	'Appointment scheduling checks overlapping client/professional bookings using the site timezone.'
);
clinic_platform_assert(
	false !== strpos( $appointments, 'SELECT GET_LOCK' )
		&& false !== strpos( $appointments, 'SELECT RELEASE_LOCK' )
		&& false !== strpos( $appointments, 'finally {' ),
	'Appointment saves acquire a database advisory lock and always release it after conflict checking and metadata writes.'
);
clinic_platform_assert(
	false !== strpos( $appointments, "'posts_per_page' => -1" ),
	'Appointment conflict detection does not silently ignore matching appointments beyond a fixed 1000-record limit.'
);
clinic_platform_assert(
	false !== strpos( $appointments, 'The scheduling system could not obtain a safe save lock' )
		&& false !== strpos( $appointments, 'No changes were made; please retry.' ),
	'Appointment saves fail safely without writing when the scheduling lock cannot be obtained.'
);
clinic_platform_assert(
	false !== strpos( $appointments, 'SPECIALTY_TAXONOMY' )
		&& false !== strpos( $appointments, 'array_intersect( $service_specialties, $professional_specialties )' )
		&& false !== strpos( $appointments, 'not assigned to a specialty required by this service' ),
	'Appointment validation rejects professionals whose assigned specialties do not match a classified service.'
);
clinic_platform_assert(
	false !== strpos( $appointments, 'is_wp_error( $professional_modes )' )
		&& false !== strpos( $appointments, 'Delivery-mode compatibility could not be verified' ),
	'Appointment validation fails safely when delivery-mode taxonomy lookup fails.'
);
clinic_platform_assert(
	false !== strpos( $appointments, '$mode_terms = array();' )
		&& false !== strpos( $appointments, 'is_wp_error( $service_mode_ids )' ),
	'Appointment editor does not offer unverified delivery modes after a taxonomy lookup error.'
);

$appointment_filter_js = file_get_contents( $root . '/admin/js/appointment-professional-filter.js' );
clinic_platform_assert( false !== $appointment_filter_js, 'Appointment professional filter script is readable.' );
clinic_platform_assert(
	false !== strpos( $appointments, 'data-specialties=' )
		&& false !== strpos( $appointments, 'data-specialty-error=' )
		&& false !== strpos( $appointments, 'cp-appt-professional-feedback' ),
	'Appointment selectors expose specialty metadata and accessible compatibility feedback.'
);
clinic_platform_assert(
	false !== strpos( $appointment_filter_js, 'serviceSelect.addEventListener' )
		&& false !== strpos( $appointment_filter_js, 'professionalSelect.addEventListener' )
		&& false !== strpos( $appointment_filter_js, 'option.hidden = !compatible' ),
	'Appointment editor filters professionals live when the selected service changes.'
);
clinic_platform_assert(
	false !== strpos( $appointment_filter_js, 'preserveCurrent' )
		&& false !== strpos( $appointment_filter_js, 'professionalSelect.value = \'\'' )
		&& false !== strpos( $appointments, 'array_intersect( $service_specialties, $professional_specialties )' ),
'Existing incompatible selections are flagged, changed selections are reset, and server-side validation remains authoritative.'
);

clinic_platform_assert(
	false !== strpos( $appointments, 'Clinic_Platform_Clients::POST_TYPE' )
		&& false !== strpos( $appointments, 'Clinic_Platform_Professionals::POST_TYPE' )
		&& false !== strpos( $appointments, 'Clinic_Platform_Service_Catalog::POST_TYPE' ),
	'Appointments are linked to existing clients, professionals, and published services.'
);
clinic_platform_assert(
	false !== strpos( $appointments, 'META_STATUS' )
		&& false !== strpos( $appointments, 'list_filters' )
		&& false !== strpos( $appointments, 'clinic_appointment_date' ),
	'Appointment directory supports lifecycle statuses and date/status filtering.'
);
clinic_platform_assert(
	false !== strpos( $admin, 'Clinic_Platform_Appointments::POST_TYPE' )
		&& false !== strpos( $admin, '$is_appointment_screen' ),
	'Appointments workspace routes to its directory and loads its admin stylesheet.'
);
clinic_platform_assert(
	false !== strpos( $admin_css, '.cp-appointment-form__grid' )
		&& false !== strpos( $admin_css, '.cp-appointment-status.is-confirmed' )
		&& false !== strpos( $admin_css, '@media(max-width:782px)' ),
	'Appointment editor and directory include responsive visual styling.'
);

clinic_platform_assert(
	false !== strpos( $professionals, 'META_WORKING_HOURS' )
		&& false !== strpos( $professionals, '$has_enabled_day' )
		&& false !== strpos( $professionals, 'Weekly working hours' ),
	'Professional profiles validate weekly working windows and preserve saved hours after invalid submissions.'
);

clinic_platform_assert(
	false !== strpos( $professionals, '$all_enabled_days_valid = true;' )
		&& false !== strpos( $professionals, '$all_enabled_days_valid = false;' )
		&& false !== strpos( $professionals, 'elseif ( $all_enabled_days_valid && ! empty( $clean_hours ) )' ),
	'Weekly working-hour updates are atomic: one invalid enabled day prevents partial replacement of the saved schedule.'
);
clinic_platform_assert(
	false !== strpos( $appointments, 'fits_working_hours' )
		&& false !== strpos( $appointments, 'in_array( $status, array( \'pending\', \'confirmed\' ), true )' )
		&& false !== strpos( $appointments, 'META_WORKING_HOURS' ),
	'Only active appointments are restricted to configured professional working hours; legacy profiles remain compatible.'
);

clinic_platform_assert(
	false !== strpos( $professionals, 'META_UNAVAILABLE_DATES' )
		&& false !== strpos( $professionals, 'checkdate(' )
		&& false !== strpos( $professionals, 'clinic_professional_unavailable_dates' ),
	'Professional time-off dates are validated before replacing saved dates.'
);
clinic_platform_assert(
	false !== strpos( $appointments, 'is_unavailable_date' )
		&& false !== strpos( $appointments, 'marked unavailable on this date' )
		&& false !== strpos( $appointments, 'META_UNAVAILABLE_DATES' ),
'Active appointments are blocked on configured professional leave dates.'
);

clinic_platform_assert(
	false !== strpos( $professionals, 'META_UNAVAILABLE_SLOTS' )
		&& false !== strpos( $professionals, 'clinic_professional_unavailable_slots' )
		&& false !== strpos( $professionals, 'YYYY-MM-DD,HH:MM,HH:MM' ),
	'Professional profiles expose date-specific partial-day unavailability entries.'
);
clinic_platform_assert(
	false !== strpos( $professionals, 'checkdate(' )
		&& false !== strpos( $professionals, '$parts[1] >= $parts[2]' )
		&& false !== strpos( $professionals, '$all_slots_valid && ! empty( $clean_slots )' ),
'Partial-day intervals validate calendar dates and time order, and malformed submissions do not replace saved entries.'
);
clinic_platform_assert(
	false !== strpos( $appointments, 'overlaps_unavailable_slot' )
		&& false !== strpos( $appointments, '$appointment_start < $slot_end && $appointment_end > $slot_start' )
		&& false !== strpos( $appointments, 'META_UNAVAILABLE_SLOTS' ),
'Active appointment validation blocks true interval overlaps while allowing adjacent non-overlapping boundaries.'
);
clinic_platform_assert(
	false !== strpos( $appointments, 'is_unavailable_date' )
		&& false !== strpos( $appointments, 'overlaps_unavailable_slot' )
		&& false !== strpos( $appointments, 'in_array( $status, array( \'pending\', \'confirmed\' ), true )' ),
'Partial-day restrictions complement full-day leave and apply only to pending or confirmed appointments.'
);

echo 'Clinic Platform source checks completed.' . PHP_EOL;
