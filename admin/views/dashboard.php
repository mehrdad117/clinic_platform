<?php
/**
 * Admin dashboard view.
 *
 * @package ClinicPlatform
 *
 * @var string $page_title
 * @var string $intro
 * @var bool   $is_overview
 * @var array  $sections
 * @var string $dashboard_url
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! isset( $page_title, $intro, $is_overview, $sections, $dashboard_url ) || ! is_array( $sections ) ) {
	return;
}

// UI language is a presentation preference only; it does not change site settings.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Presentation preference only; no data is saved.
$ui_lang = ( isset( $_GET['clinic_lang'] ) && is_string( $_GET['clinic_lang'] ) )
	? sanitize_key( wp_unslash( $_GET['clinic_lang'] ) )
	: ( is_rtl() ? 'fa' : 'en' );
if ( ! in_array( $ui_lang, array( 'fa', 'en' ), true ) ) {
	$ui_lang = 'en';
}
$is_fa = ( 'fa' === $ui_lang );
$copy  = $is_fa
	? array(
		'eyebrow' => 'مدیریت یکپارچه کلینیک', 'welcome' => 'نمای کلی کلینیک', 'subtitle' => 'نمایی سریع از وضعیت عملیاتی کلینیک و دسترسی به بخش‌های اصلی.',
		'demo' => 'اطلاعات نمایشی', 'patients' => 'مراجعان', 'appointments' => 'نوبت‌های امروز', 'therapists' => 'متخصصان فعال', 'revenue' => 'درآمد ماه جاری',
		'areas' => 'بخش‌های پلتفرم', 'upcoming' => 'نوبت‌های پیش‌رو', 'activity' => 'فعالیت‌های اخیر', 'quick' => 'دسترسی سریع',
		'patient_note' => 'مدیریت پرونده و اطلاعات مراجعان', 'therapist_note' => 'اطلاعات و تخصص‌های اعضای تیم', 'appointment_note' => 'تقویم و پیگیری نوبت‌ها',
		'service_note' => 'تعریف خدمات و شیوه ارائه', 'open' => 'ورود به بخش', 'soon' => 'در حال آماده‌سازی',
		'time' => 'زمان', 'client' => 'مراجع نمونه', 'service' => 'خدمت', 'mode' => 'شیوه', 'status' => 'وضعیت', 'online' => 'آنلاین', 'inperson' => 'حضوری',
		'confirmed' => 'تأییدشده', 'pending' => 'در انتظار', 'sample_activity' => 'این قسمت پس از اتصال ماژول‌ها، فعالیت‌های واقعی را نمایش می‌دهد.',
		'view_patients' => 'مشاهده مراجعان', 'view_therapists' => 'مشاهده متخصصان', 'view_appointments' => 'مشاهده نوبت‌ها', 'view_services' => 'مشاهده خدمات',
		'no_data' => 'هنوز داده‌ای ثبت نشده است.', 'overview' => 'نمای کلی', 'language' => 'زبان',
	)
	: array(
		'eyebrow' => 'CLINIC OPERATIONS', 'welcome' => 'Clinic overview', 'subtitle' => 'A clear snapshot of clinic operations and quick access to the main workspaces.',
		'demo' => 'DEMO DATA', 'patients' => 'Patients', 'appointments' => "Today's appointments", 'therapists' => 'Active professionals', 'revenue' => 'Revenue this month',
		'areas' => 'Platform workspaces', 'upcoming' => 'Upcoming appointments', 'activity' => 'Recent activity', 'quick' => 'Quick actions',
		'patient_note' => 'Patient records and information', 'therapist_note' => 'Professional profiles, qualifications, and specialties', 'appointment_note' => 'Calendar and appointment tracking',
		'service_note' => 'Define services and delivery modes', 'open' => 'Open workspace', 'soon' => 'Coming soon',
		'time' => 'Time', 'client' => 'Sample patient', 'service' => 'Service', 'mode' => 'Mode', 'status' => 'Status', 'online' => 'Online', 'inperson' => 'In person',
		'confirmed' => 'Confirmed', 'pending' => 'Pending', 'sample_activity' => 'Real activity will appear here when the modules are connected.',
		'view_patients' => 'View patients', 'view_therapists' => 'View professionals', 'view_appointments' => 'View appointments', 'view_services' => 'View services',
		'no_data' => 'No data has been recorded yet.', 'overview' => 'Overview', 'language' => 'Language',
	);

$module_notes = array(
	'patients' => $copy['patient_note'],
	'therapists' => $copy['therapist_note'],
	'appointments' => $copy['appointment_note'],
	'services' => $copy['service_note'],
);
$language_url = add_query_arg( array( 'page' => $page_slug, 'clinic_lang' => ( $is_fa ? 'en' : 'fa' ) ), admin_url( 'admin.php' ) );
$demo_appointments = array(
	array( '09:00', $is_fa ? 'مراجع نمونه ۱' : 'Sample patient 01', $is_fa ? 'مشاوره اولیه' : 'Initial consultation', $copy['online'], $copy['confirmed'] ),
	array( '11:30', $is_fa ? 'مراجع نمونه ۲' : 'Sample patient 02', $is_fa ? 'توان‌بخشی شناختی' : 'Cognitive rehabilitation', $copy['inperson'], $copy['pending'] ),
	array( '15:00', $is_fa ? 'مراجع نمونه ۳' : 'Sample patient 03', $is_fa ? 'نوروتراپی' : 'Neurotherapy', $copy['online'], $copy['confirmed'] ),
);
?>
<div class="wrap clinic-platform-wrap <?php echo esc_attr( $is_fa ? 'is-fa' : 'is-en' ); ?>" dir="<?php echo esc_attr( $is_fa ? 'rtl' : 'ltr' ); ?>">
	<header class="cp-topbar">
		<div><span class="cp-eyebrow"><?php echo esc_html( $copy['eyebrow'] ); ?></span><h1><?php echo esc_html( $copy['welcome'] ); ?></h1><p><?php echo esc_html( $copy['subtitle'] ); ?></p></div>
		<div class="cp-top-actions"><span class="cp-demo"><?php echo esc_html( $copy['demo'] ); ?></span><a class="cp-language" href="<?php echo esc_url( $language_url ); ?>"><?php echo esc_html( $copy['language'] . ': ' . ( $is_fa ? 'English' : 'فارسی' ) ); ?></a></div>
	</header>

	<?php if ( $is_overview ) : ?>
		<section class="cp-metrics" aria-label="<?php echo esc_attr( $copy['overview'] ); ?>">
			<?php
			$metrics = array(
				array( 'users', $copy['patients'], '128', '+12%', 'cp-tone-teal' ),
				array( 'calendar', $copy['appointments'], '08', '3 ' . ( $is_fa ? 'در انتظار' : 'pending' ), 'cp-tone-blue' ),
				array( 'team', $copy['therapists'], '12', '+2', 'cp-tone-violet' ),
				array( 'revenue', $copy['revenue'], $is_fa ? '—' : '—', $is_fa ? 'پس از اتصال مالی' : 'Connect finance module', 'cp-tone-amber' ),
			);
			foreach ( $metrics as $metric ) :
				?>
				<article class="cp-metric <?php echo esc_attr( $metric[4] ); ?>"><span class="cp-metric-icon" aria-hidden="true"><?php echo esc_html( strtoupper( substr( $metric[0], 0, 1 ) ) ); ?></span><span class="cp-metric-label"><?php echo esc_html( $metric[1] ); ?></span><strong><?php echo esc_html( $metric[2] ); ?></strong><small><?php echo esc_html( $metric[3] ); ?></small></article>
			<?php endforeach; ?>
		</section>

		<div class="cp-main-grid">
			<section class="cp-panel cp-appointments">
				<div class="cp-panel-heading"><div><span class="cp-eyebrow"><?php echo esc_html( $copy['eyebrow'] ); ?></span><h2><?php echo esc_html( $copy['upcoming'] ); ?></h2></div><span class="cp-count"><?php echo esc_html( '03' ); ?></span></div>
				<div class="cp-table-wrap"><table class="cp-table"><thead><tr><th><?php echo esc_html( $copy['time'] ); ?></th><th><?php echo esc_html( $copy['client'] ); ?></th><th><?php echo esc_html( $copy['service'] ); ?></th><th><?php echo esc_html( $copy['mode'] ); ?></th><th><?php echo esc_html( $copy['status'] ); ?></th></tr></thead><tbody>
				<?php foreach ( $demo_appointments as $appointment ) : ?><tr><td class="cp-time"><?php echo esc_html( $appointment[0] ); ?></td><td><?php echo esc_html( $appointment[1] ); ?></td><td><?php echo esc_html( $appointment[2] ); ?></td><td><span class="cp-mode"><?php echo esc_html( $appointment[3] ); ?></span></td><td><span class="cp-status <?php echo ( $copy['pending'] === $appointment[4] ) ? 'is-pending' : 'is-confirmed'; ?>"><?php echo esc_html( $appointment[4] ); ?></span></td></tr><?php endforeach; ?>
				</tbody></table></div>
				<p class="cp-demo-caption"><?php echo esc_html( $copy['demo'] ); ?> · <?php echo esc_html( $is_fa ? 'این ردیف‌ها واقعی نیستند.' : 'These rows are illustrative, not real records.' ); ?></p>
			</section>
			<section class="cp-panel cp-activity"><div class="cp-panel-heading"><div><span class="cp-eyebrow"><?php echo esc_html( $copy['eyebrow'] ); ?></span><h2><?php echo esc_html( $copy['activity'] ); ?></h2></div></div><div class="cp-empty"><span class="cp-empty-mark">↗</span><p><?php echo esc_html( $copy['sample_activity'] ); ?></p></div></section>
		</div>

		<section class="cp-section"><div class="cp-section-heading"><h2><?php echo esc_html( $copy['areas'] ); ?></h2><span><?php echo esc_html( $is_fa ? 'فضاهای کاری کلینیک' : 'Clinic workspaces' ); ?></span></div><div class="cp-workspaces">
		<?php foreach ( $sections as $section ) : if ( ! is_array( $section ) || empty( $section['label'] ) ) { continue; } $id = isset( $section['id'] ) ? sanitize_key( $section['id'] ) : ''; $url = isset( $section['url'] ) ? $section['url'] : ''; ?>
			<a class="cp-workspace" href="<?php echo esc_url( $url ); ?>"><span class="cp-workspace-icon" aria-hidden="true"><?php echo esc_html( strtoupper( substr( $id, 0, 1 ) ) ); ?></span><span class="cp-workspace-copy"><strong><?php echo esc_html( $is_fa ? ( array( 'patients' => 'مراجعان', 'therapists' => 'متخصصان', 'appointments' => 'نوبت‌ها', 'services' => 'خدمات', 'settings' => 'تنظیمات' )[ $id ] ?? $section['label'] ) : $section['label'] ); ?></strong><small><?php echo esc_html( isset( $module_notes[ $id ] ) ? $module_notes[ $id ] : $copy['soon'] ); ?></small></span><span class="cp-arrow" aria-hidden="true">↗</span></a>
		<?php endforeach; ?>
		</div></section>

		<?php
		$quick_labels = array(
			'patients'     => $copy['view_patients'],
			'therapists'   => $copy['view_therapists'],
			'appointments' => $copy['view_appointments'],
			'services'     => $copy['view_services'],
		);
		?>
		<section class="cp-section cp-quick"><div class="cp-section-heading"><h2><?php echo esc_html( $copy['quick'] ); ?></h2></div><div class="cp-quick-actions">
		<?php foreach ( $sections as $section ) : if ( ! is_array( $section ) || empty( $section['url'] ) || empty( $section['id'] ) || ! isset( $quick_labels[ $section['id'] ] ) ) { continue; } ?>
			<a class="cp-quick-action" href="<?php echo esc_url( $section['url'] ); ?>"><span aria-hidden="true">↗</span><?php echo esc_html( $quick_labels[ $section['id'] ] ); ?></a>
		<?php endforeach; ?>
		</div></section>
	<?php else : ?>
		<section class="cp-panel cp-placeholder"><span class="cp-demo"><?php echo esc_html( $copy['soon'] ); ?></span><h2><?php echo esc_html( $page_title ); ?></h2><p><?php echo esc_html( $intro ); ?></p><a class="button button-primary" href="<?php echo esc_url( $dashboard_url ); ?>"><?php echo esc_html( $copy['overview'] ); ?></a></section>
	<?php endif; ?>
</div>
