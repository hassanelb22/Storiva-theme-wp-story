<?php
/**
 * Theme updates for every installed copy of Storiva.
 *
 * Sites see a normal "Update available" notice in Dashboard → Updates (checked about every 12 hours) and update with one
 * click. Nothing is deleted: stories, settings, ads and Site Editor edits live in the database, not in the theme folder.
 * After a theme update the Story Engine plugin that ships inside the theme is updated automatically (inc/plugin-sync.php).
 *
 * Where updates come from (first match wins):
 *   1. wp-config.php:  define( 'STORIVA_UPDATE_SOURCE', 'https://…' );
 *   2. filter:         add_filter( 'sf_update_source', fn() => 'https://…' );
 *   3. the default below.
 * The source is either a public GitHub repository URL (updates = GitHub Releases / tags, e.g. v1.2.0), or the URL of a
 * JSON file on your own server (see tools/release-theme.sh, it writes dist/update.json). A private GitHub repository
 * needs a token: define( 'STORIVA_UPDATE_TOKEN', '…' ) in wp-config.php (never put a token inside the theme).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SF_UPDATE_DEFAULT_SOURCE = 'https://github.com/hassanelb22/Storiva-theme-wp-story/';

function sf_update_source() {
	$src = defined( 'STORIVA_UPDATE_SOURCE' ) ? STORIVA_UPDATE_SOURCE : SF_UPDATE_DEFAULT_SOURCE;
	return (string) apply_filters( 'sf_update_source', $src );
}

/** @return object|null the update checker (null when updates are switched off) */
function sf_update_checker() {
	return isset( $GLOBALS['sf_update_checker'] ) ? $GLOBALS['sf_update_checker'] : null;
}

add_action( 'after_setup_theme', function () {
	$src = sf_update_source();
	if ( $src === '' || ( defined( 'STORIVA_DISABLE_UPDATES' ) && STORIVA_DISABLE_UPDATES ) ) {
		return;
	}
	if ( ! class_exists( '\YahnisElsts\PluginUpdateChecker\v6\PucFactory' ) ) {
		require_once get_theme_file_path( 'inc/vendor/plugin-update-checker/plugin-update-checker.php' );
	}
	try {
		$checker = \YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker( $src, get_theme_file_path( 'functions.php' ), get_template() );
		if ( preg_match( '#^https?://(www\.)?github\.com/#i', $src ) ) {
			$checker->setBranch( 'main' ); // used only when the repository has no release or tag yet
			if ( defined( 'STORIVA_UPDATE_TOKEN' ) && STORIVA_UPDATE_TOKEN ) {
				$checker->setAuthentication( STORIVA_UPDATE_TOKEN );
			}
		}
		$GLOBALS['sf_update_checker'] = $checker;
	} catch ( \Throwable $e ) {
		error_log( 'Storiva updater could not start: ' . $e->getMessage() ); // phpcs:ignore
	}
}, 20 );

/* ------------------------------------------------------------------ "Check for updates now" (setup page) */

add_action( 'admin_post_sf_check_updates', function () {
	if ( ! current_user_can( 'update_themes' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'sf_check_updates' );
	$c      = sf_update_checker();
	$result = 'off';
	if ( $c ) {
		$c->resetUpdateState();
		$u      = $c->checkForUpdates();
		$result = $u ? 'found' : 'none';
		delete_site_transient( 'update_themes' );
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'sf-setup', 'sf_upd' => $result ), admin_url( 'themes.php' ) ) );
	exit;
} );

/** The small "Updates" panel shown on Appearance → Storiva Setup. */
function sf_updates_panel() {
	$theme   = wp_get_theme( get_template() );
	$checker = sf_update_checker();
	$update  = $checker ? $checker->getUpdate() : null;
	$flag    = isset( $_GET['sf_upd'] ) ? sanitize_key( wp_unslash( $_GET['sf_upd'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<div class="sf-next" id="sf-updates">
		<h2>Updates</h2>
		<p>
			Theme version <strong><?php echo esc_html( $theme->get( 'Version' ) ); ?></strong>
			<?php if ( function_exists( 'sf_plugin_installed_version' ) && sf_plugin_installed_version() ) : ?>
				&middot; Story Engine plugin <strong><?php echo esc_html( sf_plugin_installed_version() ); ?></strong>
			<?php endif; ?>
		</p>
		<?php if ( ! $checker ) : ?>
			<p class="description">Automatic theme updates are switched off.</p>
		<?php else : ?>
			<?php if ( $update ) : ?>
				<p><strong>Version <?php echo esc_html( $update->version ); ?> is available.</strong>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>">Update now</a></p>
			<?php elseif ( $flag === 'none' ) : ?>
				<p>✓ You have the latest version.</p>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="sf_check_updates">
				<?php wp_nonce_field( 'sf_check_updates' ); ?>
				<button type="submit" class="button">Check for updates now</button>
				<span class="description">Your stories, settings, ads and edits are never removed by an update.</span>
			</form>
		<?php endif; ?>
	</div>
	<?php
}
