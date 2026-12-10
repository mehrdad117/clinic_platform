<?php
/**
 * Admin dashboard view.
 *
 * Expected variables are prepared in Clinic_Platform_Admin::render_page().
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
?>
<div class="wrap clinic-platform-wrap">
	<h1><?php echo esc_html( $page_title ); ?></h1>

	<div class="clinic-platform-welcome">
		<p><?php echo esc_html( $intro ); ?></p>
	</div>

	<?php if ( $is_overview ) : ?>
		<h2 class="clinic-platform-section-title"><?php esc_html_e( 'Platform areas', 'clinic-platform' ); ?></h2>
		<div class="clinic-platform-grid">
			<?php foreach ( $sections as $section ) : ?>
				<?php
				if ( ! is_array( $section ) ) {
					continue;
				}

				$section_id    = isset( $section['id'] ) ? sanitize_html_class( (string) $section['id'] ) : '';
				$section_label = isset( $section['label'] ) ? (string) $section['label'] : '';
				$section_url   = isset( $section['url'] ) ? (string) $section['url'] : '';
				$section_text  = isset( $section['summary'] ) ? (string) $section['summary'] : '';
				$section_note  = isset( $section['admin_note'] ) ? (string) $section['admin_note'] : '';

				if ( '' === $section_label ) {
					continue;
				}
				?>
				<section class="clinic-platform-card" id="clinic-platform-<?php echo esc_attr( $section_id ); ?>">
					<div class="clinic-platform-card__heading">
						<h3><?php echo esc_html( $section_label ); ?></h3>
						<span class="clinic-platform-badge"><?php esc_html_e( 'Coming soon', 'clinic-platform' ); ?></span>
					</div>
					<?php if ( '' !== $section_text ) : ?>
						<p><?php echo esc_html( $section_text ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== $section_note ) : ?>
						<p><?php echo esc_html( $section_note ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== $section_url ) : ?>
						<p class="clinic-platform-card__action">
							<a class="button button-secondary" href="<?php echo esc_url( $section_url ); ?>">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: platform area name. */
										__( 'Open %s', 'clinic-platform' ),
										$section_label
									)
								);
								?>
							</a>
						</p>
					<?php endif; ?>
				</section>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<p>
			<span class="clinic-platform-badge"><?php esc_html_e( 'Coming soon', 'clinic-platform' ); ?></span>
		</p>
		<p class="clinic-platform-back">
			<a class="button" href="<?php echo esc_url( $dashboard_url ); ?>">
				<?php esc_html_e( 'Back to dashboard', 'clinic-platform' ); ?>
			</a>
		</p>
	<?php endif; ?>
</div>
