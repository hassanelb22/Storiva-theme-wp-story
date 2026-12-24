<?php
/**
 * Storiva setup: installs the bundled Story Engine plugin (one click), imports the demo content on request,
 * and guides the owner through it with a popup and a Setup page (Appearance → Storiva Setup).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SF_PLUGIN_FILE    = 'ai-story-engine/ai-story-engine.php';
const SF_PLUGIN_VERSION = '1.2.3'; // version of the plugin zip shipped in /bundled
const SF_PLUGIN_ZIP     = 'bundled/storiva-story-engine.zip';

function sf_plugin_state() {
	if ( ! file_exists( WP_PLUGIN_DIR . '/' . SF_PLUGIN_FILE ) ) {
		return 'missing';
	}
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	return is_plugin_active( SF_PLUGIN_FILE ) ? 'active' : 'inactive';
}

function sf_plugin_installed_version() {
	if ( ! function_exists( 'get_plugin_data' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$f = WP_PLUGIN_DIR . '/' . SF_PLUGIN_FILE;
	if ( ! file_exists( $f ) ) {
		return '';
	}
	$d = get_plugin_data( $f, false, false );
	return isset( $d['Version'] ) ? $d['Version'] : '';
}

function sf_plugin_update_available() {
	$v = sf_plugin_installed_version();
	return $v !== '' && version_compare( $v, SF_PLUGIN_VERSION, '<' );
}

function sf_needs_setup() {
	return sf_plugin_state() !== 'active' || ! get_option( 'sf_setup_done' );
}

/* ------------------------------------------------------------------ after activation: go to the setup page */

add_action( 'after_switch_theme', function () {
	set_transient( 'sf_setup_redirect', 1, 60 );
} );

add_action( 'admin_init', function () {
	if ( ! get_transient( 'sf_setup_redirect' ) || wp_doing_ajax() || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	delete_transient( 'sf_setup_redirect' );
	if ( sf_plugin_state() !== 'active' || ! get_option( 'sf_demo_done' ) ) {
		wp_safe_redirect( admin_url( 'themes.php?page=sf-setup' ) );
		exit;
	}
} );

add_action( 'admin_menu', function () {
	add_theme_page( 'Storiva Setup', 'Storiva Setup', 'edit_theme_options', 'sf-setup', 'sf_setup_page' );
} );

/* ------------------------------------------------------------------ assets + popup */

function sf_setup_data() {
	return array(
		'ajax'   => admin_url( 'admin-ajax.php' ),
		'nonce'  => wp_create_nonce( 'sf_setup' ),
		'state'  => sf_plugin_state(),
		'update' => sf_plugin_update_available(),
		'demo'   => (bool) get_option( 'sf_demo_done' ),
		'home'   => home_url( '/' ),
		'zip'    => get_theme_file_uri( SF_PLUGIN_ZIP ),
		'engine' => admin_url( 'admin.php?page=aise-settings' ),
		'theme'  => admin_url( 'themes.php?page=sf-options' ),
	);
}

add_action( 'admin_enqueue_scripts', function () {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	wp_enqueue_style( 'sf-setup', get_theme_file_uri( 'assets/css/setup.css' ), array(), SF_VERSION );
	wp_enqueue_script( 'sf-setup', get_theme_file_uri( 'assets/js/setup.js' ), array(), SF_VERSION, true );
	wp_add_inline_script( 'sf-setup', 'window.SF_SETUP=' . wp_json_encode( sf_setup_data() ) . ';', 'before' );
} );

/* The popup: shown on every admin screen until the plugin is active (the owner can postpone it). */
add_action( 'admin_footer', function () {
	if ( ! current_user_can( 'install_plugins' ) || sf_plugin_state() === 'active' ) {
		return;
	}
	$screen = get_current_screen();
	if ( $screen && $screen->id === 'appearance_page_sf-setup' ) {
		return;
	}
	?>
	<div class="sf-modal" id="sf-modal" role="dialog" aria-modal="true" aria-labelledby="sf-modal-t" hidden>
		<div class="sf-modal-card">
			<div class="sf-modal-badge">Storiva</div>
			<h2 id="sf-modal-t">One more step to finish your site</h2>
			<p class="sf-modal-text">Storiva needs its <strong>Story Engine</strong> plugin to create stories, chapters, likes, the reader library and ad placements. It is included with the theme, so installing takes one click.</p>
			<p class="sf-modal-msg" id="sf-modal-msg" aria-live="polite"></p>
			<div class="sf-modal-actions" id="sf-modal-actions">
				<button type="button" class="button button-primary button-hero" data-sf="install">Install &amp; activate Story Engine</button>
				<button type="button" class="button button-link" data-sf="later">Not now</button>
			</div>
		</div>
	</div>
	<?php
} );

/* An owner who looks at the site while the plugin is missing sees why it is empty. */
add_action( 'wp_body_open', function () {
	if ( sf_plugin_state() === 'active' || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	echo '<div style="background:#1e3a8a;color:#fff;padding:12px 16px;text-align:center;font:600 14px/1.4 system-ui,sans-serif">Storiva needs its Story Engine plugin. <a style="color:#fff;text-decoration:underline" href="' . esc_url( admin_url( 'themes.php?page=sf-setup' ) ) . '">Finish setup</a> (only you see this).</div>';
} );

/* ------------------------------------------------------------------ page */

function sf_step_class( $done ) {
	return 'sf-step' . ( $done ? ' is-done' : '' );
}

function sf_setup_page() {
	$state   = sf_plugin_state();
	$active  = $state === 'active';
	$upd     = sf_plugin_update_available();
	$demo    = (bool) get_option( 'sf_demo_done' );
	$pages   = (bool) get_option( 'sf_setup_done' );
	$engine  = $active && class_exists( 'AISE_Settings' );
	?>
	<div class="wrap sf-setup">
		<h1>Storiva Setup</h1>
		<p class="sf-lead">Three quick steps. Everything is optional after the first one, and you can change or delete it all later.</p>

		<div class="<?php echo esc_attr( sf_step_class( $active && ! $upd ) ); ?>" id="sf-step-plugin">
			<span class="sf-num">1</span>
			<div class="sf-body">
				<h2>Story Engine plugin</h2>
				<p>Generates and shows your stories: chapter reader, unlock gate, likes &amp; saves, statistics and ad placements.</p>
				<p class="sf-status">
					<?php
					if ( $state === 'missing' ) {
						echo 'Not installed yet.';
					} elseif ( $state === 'inactive' ) {
						echo 'Installed but not active.';
					} elseif ( $upd ) {
						echo 'Active (version ' . esc_html( sf_plugin_installed_version() ) . '). A newer version ' . esc_html( SF_PLUGIN_VERSION ) . ' is included with this theme.';
					} else {
						echo '✓ Installed and active (version ' . esc_html( sf_plugin_installed_version() ) . ').';
					}
					?>
				</p>
				<p class="sf-msg" data-for="plugin" aria-live="polite"></p>
				<?php if ( $state !== 'active' ) : ?>
					<button type="button" class="button button-primary button-hero" data-sf="install">Install &amp; activate</button>
				<?php elseif ( $upd ) : ?>
					<button type="button" class="button button-primary" data-sf="update">Update plugin</button>
				<?php endif; ?>
			</div>
		</div>

		<div class="<?php echo esc_attr( sf_step_class( $demo ) ); ?><?php echo $active ? '' : ' is-locked'; ?>" id="sf-step-demo">
			<span class="sf-num">2</span>
			<div class="sf-body">
				<h2>Demo content</h2>
				<p>Three finished stories with all their chapter images, four categories, your logo, the default settings and ready-made ad units (clearly named “DEMO”). Great for seeing the theme at its best, and easy to remove.</p>
				<p class="sf-status"><?php echo $demo ? '✓ Demo content is on your site.' : ( $active ? 'Not imported.' : 'Available after step 1.' ); ?></p>
				<p class="sf-msg" data-for="demo" aria-live="polite"></p>
				<?php if ( $active && ! $demo ) : ?>
					<button type="button" class="button button-primary" data-sf="import">Import demo content</button>
				<?php elseif ( $demo ) : ?>
					<button type="button" class="button" data-sf="remove">Remove the demo stories &amp; images</button>
					<p class="description">Removes only the stories, images and categories created by the demo. Your own stories, settings and ad units are never touched. Demo ad units can be edited or deleted in Story Engine → Settings → Ads.</p>
				<?php endif; ?>
			</div>
		</div>

		<div class="<?php echo esc_attr( sf_step_class( $pages ) ); ?>" id="sf-step-pages">
			<span class="sf-num">3</span>
			<div class="sf-body">
				<h2>Pages &amp; menus</h2>
				<p>About, Contact, Privacy Policy, Terms, DMCA and My Library pages, plus the main, legal and company menus. Existing pages and menus are never overwritten.</p>
				<p class="sf-status"><?php echo $pages ? '✓ Starter pages and menus exist.' : 'Not created yet.'; ?></p>
				<p class="sf-msg" data-for="pages" aria-live="polite"></p>
				<button type="button" class="button<?php echo $pages ? '' : ' button-primary'; ?>" data-sf="pages"><?php echo $pages ? 'Run again (adds only what is missing)' : 'Create pages & menus'; ?></button>
			</div>
		</div>

		<?php if ( function_exists( 'sf_updates_panel' ) ) { sf_updates_panel(); } ?>

		<div class="sf-next">
			<h2>Next</h2>
			<p>
				<?php if ( $engine ) : ?><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=aise-settings' ) ); ?>">1. Add your OpenRouter API key</a> <?php endif; ?>
				<a class="button" href="<?php echo esc_url( admin_url( 'themes.php?page=sf-options' ) ); ?>">Logo &amp; colours</a>
				<a class="button" href="<?php echo esc_url( admin_url( 'site-editor.php' ) ); ?>">Edit header, footer &amp; home</a>
				<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>">View your site</a>
			</p>
		</div>
	</div>
	<?php
}

/* ------------------------------------------------------------------ AJAX */

function sf_ajax_guard( $cap ) {
	check_ajax_referer( 'sf_setup', 'nonce' );
	if ( ! current_user_can( $cap ) ) {
		wp_send_json_error( array( 'message' => 'You are not allowed to do this.' ), 403 );
	}
}

add_action( 'wp_ajax_sf_install_plugin', function () {
	sf_ajax_guard( 'install_plugins' );
	$res = sf_install_plugin();
	is_wp_error( $res ) ? wp_send_json_error( array( 'message' => $res->get_error_message() ) ) : wp_send_json_success( array( 'message' => 'Story Engine is installed and active.' ) );
} );

add_action( 'wp_ajax_sf_import_demo', function () {
	sf_ajax_guard( 'manage_options' );
	$res = sf_demo_import();
	is_wp_error( $res ) ? wp_send_json_error( array( 'message' => $res->get_error_message() ) ) : wp_send_json_success( array( 'message' => $res ) );
} );

add_action( 'wp_ajax_sf_remove_demo', function () {
	sf_ajax_guard( 'manage_options' );
	wp_send_json_success( array( 'message' => sf_demo_remove() ) );
} );

add_action( 'wp_ajax_sf_run_setup', function () {
	sf_ajax_guard( 'edit_theme_options' );
	sf_run_setup();
	wp_send_json_success( array( 'message' => 'Pages and menus are ready.' ) );
} );

/** Install (or update) the bundled plugin zip, then activate it. */
function sf_install_plugin() {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

	$zip = get_theme_file_path( SF_PLUGIN_ZIP );
	if ( ! file_exists( $zip ) ) {
		return new WP_Error( 'sf_zip', 'The plugin file is missing from the theme (' . SF_PLUGIN_ZIP . '). Re-download the theme.' );
	}
	$state = sf_plugin_state();
	if ( $state === 'missing' || sf_plugin_update_available() ) {
		if ( get_filesystem_method() !== 'direct' ) {
			return new WP_Error( 'sf_fs', 'WordPress cannot write files on this server automatically. Upload "' . SF_PLUGIN_ZIP . '" in Plugins → Add New → Upload Plugin instead.' );
		}
		$tmp = wp_tempnam( 'storiva-engine.zip' );
		if ( ! $tmp || ! copy( $zip, $tmp ) ) {
			return new WP_Error( 'sf_tmp', 'Could not prepare the plugin file.' );
		}
		$was_active = $state === 'active';
		$upgrader   = new Plugin_Upgrader( new WP_Ajax_Upgrader_Skin() );
		$result     = $upgrader->install( $tmp, array( 'overwrite_package' => true ) );
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( ! $result ) {
			$errs = $upgrader->skin->get_errors();
			return is_wp_error( $errs ) && $errs->has_errors() ? $errs : new WP_Error( 'sf_install', 'The plugin could not be installed.' );
		}
		wp_clean_plugins_cache( true );
		if ( $was_active ) {
			return true;
		}
	}
	if ( ! is_plugin_active( SF_PLUGIN_FILE ) ) {
		$act = activate_plugin( SF_PLUGIN_FILE );
		if ( is_wp_error( $act ) ) {
			return $act;
		}
	}
	return true;
}
