<?php
/**
 * Storiva — block theme. Header/footer/home are edited in Appearance → Editor.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SF_VERSION', wp_get_theme( get_template() )->get( 'Version' ) ?: '1.1.0' ); // single source of truth: Version in style.css

require_once get_theme_file_path( 'inc/options.php' );
require_once get_theme_file_path( 'inc/setup.php' );
require_once get_theme_file_path( 'inc/demo-import.php' );
require_once get_theme_file_path( 'inc/setup-wizard.php' );
require_once get_theme_file_path( 'inc/plugin-sync.php' );
require_once get_theme_file_path( 'inc/updater.php' );
require_once get_theme_file_path( 'inc/credit.php' );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'editor-styles' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'custom-logo' );
	add_editor_style( 'style.css' );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'sf-style', get_stylesheet_uri(), array(), SF_VERSION );
	wp_enqueue_script( 'sf-theme', get_theme_file_uri( 'assets/js/theme.js' ), array(), SF_VERSION, true );
} );

/* Apply the saved / system colour mode before the first paint, so there is no flash of the wrong theme. */
add_action( 'wp_head', function () {
	$def = apply_filters( 'sf_default_mode', 'system' );
	echo '<script>(function(){var d=' . wp_json_encode( $def ) . ';document.documentElement.setAttribute("data-sf-default",d);try{var t=localStorage.getItem("sf_theme");if(t!=="light"&&t!=="dark"){t=d==="light"||d==="dark"?d:(window.matchMedia&&matchMedia("(prefers-color-scheme: dark)").matches?"dark":"light")}document.documentElement.setAttribute("data-theme",t)}catch(e){document.documentElement.setAttribute("data-theme",d==="dark"?"dark":"light")}})();</script>' . "\n";
}, 1 );

add_action( 'init', function () {
	register_block_type( get_theme_file_path( 'blocks/dark-toggle' ) );
} );

add_action( 'init', function () {
	register_block_type( get_theme_file_path( 'blocks/copyright' ) );
} );

add_action( 'init', function () {
	register_block_type( get_theme_file_path( 'blocks/logo' ) );
	register_block_type( get_theme_file_path( 'blocks/term-list' ) );
} );

add_action( 'init', function () {
	register_block_pattern_category( 'ai-story-blocks-home', array( 'label' => 'Story home page' ) );
} );


/* The mobile menu panel gets its own search field (the header search icon is hidden on small screens). */
add_filter( 'render_block_core/navigation', function ( $html, $block ) {
	$cls = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
	if ( strpos( $cls, 'sf-nav-main' ) === false ) {
		return $html;
	}
	$form = '<form role="search" method="get" class="sf-nav-search" action="' . esc_url( home_url( '/' ) ) . '">'
		. '<label class="screen-reader-text" for="sf-nav-s">Search stories</label>'
		. '<input id="sf-nav-s" type="search" name="s" placeholder="Search stories…" autocomplete="off">'
		. '<button type="submit" aria-label="Search"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg></button>'
		. '</form>';
	return preg_replace( '/(<div class="wp-block-navigation__responsive-container-content"[^>]*>)/', '$1' . $form, $html, 1 );
}, 10, 2 );
