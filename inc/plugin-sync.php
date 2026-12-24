<?php
/**
 * Keeps the Story Engine plugin in step with the theme.
 *
 * The plugin ships inside the theme (bundled/storiva-story-engine.zip). After a theme update brings a newer plugin
 * version, the first administrator who opens wp-admin gets the plugin updated automatically from that zip.
 *
 * Safety rules:
 *  - only when the plugin is installed AND active (a plugin the owner switched off or removed is left alone);
 *  - one attempt per bundled version (a failure never loops; the "Update plugin" button on the setup page stays);
 *  - data is never touched: stories, settings and ads live in the database; the plugin runs its own upgrade routine;
 *  - turn it off with: add_filter( 'sf_auto_update_plugin', '__return_false' );
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! current_user_can( 'update_plugins' ) ) {
		return;
	}
	if ( ! apply_filters( 'sf_auto_update_plugin', true ) ) {
		return;
	}
	if ( sf_plugin_state() !== 'active' || ! sf_plugin_update_available() ) {
		return;
	}
	if ( get_option( 'sf_plugin_sync_tried' ) === SF_PLUGIN_VERSION || get_transient( 'sf_plugin_sync_lock' ) ) {
		return;
	}
	set_transient( 'sf_plugin_sync_lock', 1, 5 * MINUTE_IN_SECONDS );
	update_option( 'sf_plugin_sync_tried', SF_PLUGIN_VERSION, false );

	$from = sf_plugin_installed_version();
	$res  = sf_install_plugin();
	delete_transient( 'sf_plugin_sync_lock' );
	if ( is_wp_error( $res ) ) {
		set_transient( 'sf_plugin_sync_notice', array( 'error', 'Storiva could not update the Story Engine plugin automatically: ' . $res->get_error_message() . ' Open Appearance → Storiva Setup and press "Update plugin".' ), DAY_IN_SECONDS );
		return;
	}
	set_transient( 'sf_plugin_sync_notice', array( 'success', 'Storiva updated the Story Engine plugin from ' . $from . ' to ' . SF_PLUGIN_VERSION . '. Your stories and settings were not changed.' ), DAY_IN_SECONDS );
}, 20 );

add_action( 'admin_notices', function () {
	$n = get_transient( 'sf_plugin_sync_notice' );
	if ( ! $n || ! current_user_can( 'update_plugins' ) ) {
		return;
	}
	delete_transient( 'sf_plugin_sync_notice' );
	printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $n[0] ), esc_html( $n[1] ) );
} );
