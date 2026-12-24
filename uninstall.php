<?php
/**
 * Uninstall: removes the plugin's settings.
 *
 * @package RenameWPAdminLogin
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$rwal_options = array( 'rwal_page', 'rwal_redirect_field', 'rwal_redirect' );

if ( is_multisite() ) {
	$rwal_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $rwal_sites as $rwal_site ) {
		switch_to_blog( $rwal_site );
		array_map( 'delete_option', $rwal_options );
		restore_current_blog();
	}

	delete_site_option( 'rwal_page' );
} else {
	array_map( 'delete_option', $rwal_options );
}
