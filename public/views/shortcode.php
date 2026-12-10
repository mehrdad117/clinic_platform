<?php
/**
 * Frontend shortcode view.
 *
 * Expected variables are prepared in Clinic_Platform_Shortcode::render().
 *
 * @package ClinicPlatform
 *
 * @var array  $areas
 * @var string $title_id
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! isset( $areas, $title_id ) || ! is_array( $areas ) ) {
	return;
}
?>
<section class="clinic-platform" aria-labelledby="<?php echo esc_attr( $title_id ); ?>">
	<p class="clinic-platform__eyebrow"><?php esc_html_e( 'Clinic Platform', 'clinic-platform' ); ?></p>
	<h2 class="clinic-platform__title" id="<?php echo esc_attr( $title_id ); ?>">
		<?php esc_html_e( 'Welcome', 'clinic-platform' ); ?>
	</h2>
	<p class="clinic-platform__intro">
		<?php esc_html_e( 'This is a placeholder page for a multidisciplinary clinic. Patient information is not collected or shown here.', 'clinic-platform' ); ?>
	</p>

	<?php if ( ! empty( $areas ) ) : ?>
		<ul class="clinic-platform__grid">
			<?php foreach ( $areas as $area ) : ?>
				<?php
				if ( ! is_array( $area ) ) {
					continue;
				}

				$area_label = isset( $area['label'] ) ? (string) $area['label'] : '';
				$area_note  = isset( $area['note'] ) ? (string) $area['note'] : '';

				if ( '' === $area_label ) {
					continue;
				}
				?>
				<li class="clinic-platform__card">
					<h3><?php echo esc_html( $area_label ); ?></h3>
					<?php if ( '' !== $area_note ) : ?>
						<p><?php echo esc_html( $area_note ); ?></p>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
