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

$admin_path   = $root . '/includes/class-clinic-platform-admin.php';
$catalog_path = $root . '/includes/class-clinic-platform-service-catalog.php';

$admin   = file_get_contents( $admin_path );
$catalog = file_get_contents( $catalog_path );

clinic_platform_assert( false !== $admin, 'Admin controller is readable.' );
clinic_platform_assert( false !== $catalog, 'Service catalog is readable.' );

clinic_platform_assert(
	false !== strpos( $admin, "! is_string( $_GET['page'] )" ),
	'Admin page routing rejects array query parameters before sanitization.'
);

clinic_platform_assert(
	false !== strpos( $admin, '$is_service_taxonomy_screen' ),
	'Admin assets are enabled on service taxonomy management screens.'
);

clinic_platform_assert(
	false !== strpos( $catalog, "'page-attributes'" ),
	'Service editors support manual menu ordering.'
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
	false !== strpos( $catalog, "add_shortcode( self::SHORTCODE" ),
	'Public service shortcode is registered.'
);

echo 'Clinic Platform source checks completed.' . PHP_EOL;
