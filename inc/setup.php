<?php
/**
 * Starter pages + menus, and the glue that connects the header/footer Navigation blocks to those menus.
 * Everything is created only if missing and never overwritten; all of it stays editable in WordPress.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* The template parts ship without a menu id. Blocks with class sf-nav-main / sf-nav-footer use the menus below
   until someone chooses a different menu for them in the Site Editor. */
add_filter( 'render_block_data', function ( $block ) {
	if ( $block['blockName'] === 'core/navigation' && empty( $block['attrs']['ref'] ) ) {
		$cls = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
		$key = strpos( $cls, 'sf-nav-main' ) !== false ? 'sf_nav_main' : ( strpos( $cls, 'sf-nav-footer' ) !== false ? 'sf_nav_footer' : ( strpos( $cls, 'sf-nav-company' ) !== false ? 'sf_nav_company' : '' ) );
		$id  = $key ? (int) get_option( $key ) : 0;
		if ( $id && get_post_status( $id ) === 'publish' ) {
			$block['attrs']['ref'] = $id;
		}
	}
	return $block;
} );

add_action( 'after_switch_theme', function () {
	if ( ! get_option( 'sf_setup_done' ) ) {
		sf_run_setup();
	}
} );

function sf_link_block( $label, $url, $extra = array() ) {
	$attrs = array_merge( array( 'label' => $label, 'type' => 'custom', 'url' => $url, 'kind' => 'custom', 'isTopLevelLink' => true ), $extra );
	return '<!-- wp:navigation-link ' . wp_json_encode( $attrs, JSON_UNESCAPED_SLASHES ) . ' /-->';
}

function sf_page( $slug, $title, $content ) {
	$existing = get_page_by_path( $slug );
	if ( $existing ) {
		return (int) $existing->ID;
	}
	return (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content ) );
}

function sf_p( $t ) {
	return "<!-- wp:paragraph -->\n<p>" . $t . "</p>\n<!-- /wp:paragraph -->\n\n";
}
function sf_h( $t ) {
	return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . $t . "</h2>\n<!-- /wp:heading -->\n\n";
}

function sf_page_link( $id, $label ) {
	return '<!-- wp:navigation-link ' . wp_json_encode( array( 'label' => $label, 'type' => 'page', 'id' => $id, 'url' => get_permalink( $id ), 'kind' => 'post-type', 'isTopLevelLink' => true ), JSON_UNESCAPED_SLASHES ) . ' /-->';
}

function sf_run_setup() {
	$site = get_bloginfo( 'name' );
	$note = sf_p( '<em>Starter text — replace the [placeholders] and have this page reviewed for your country and your ad networks before relying on it.</em>' );

	$about   = sf_page( 'about', 'About', sf_p( 'Welcome to ' . esc_html( $site ) . '. We publish serialized stories, one chapter at a time. Some chapters are free; others unlock after a short ad.' ) . sf_p( 'Tell readers who you are and what kind of stories they will find here.' ) );
	$contact = sf_page( 'contact', 'Contact', sf_p( 'Questions, takedown requests or feedback? Write to us at [your contact email].' ) );
	$privacy = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( ! $privacy || get_post_status( $privacy ) !== 'publish' ) {
		$privacy = sf_page( 'privacy-policy', 'Privacy Policy', $note
			. sf_h( 'What we collect' )
			. sf_p( 'To let you like, save and resume stories without an account, we store a random device identifier in your browser (a cookie / local storage). It contains no personal information. We also keep simple statistics (page views, likes, saves, chapter unlocks).' )
			. sf_h( 'Advertising' )
			. sf_p( 'This site shows ads from third-party networks, which may use cookies to show relevant ads and measure performance. [Name your ad networks and link to their privacy policies and opt-out pages.]' )
			. sf_h( 'Your choices' )
			. sf_p( 'You can clear cookies and site data in your browser at any time, which removes your device identifier. Contact: [your contact email].' ) );
		update_option( 'wp_page_for_privacy_policy', $privacy );
	}
	$terms = sf_page( 'terms-of-service', 'Terms of Service', $note . sf_h( 'Using the site' ) . sf_p( 'Stories on this site are provided for personal reading. You may not copy, republish or scrape them without permission.' ) . sf_h( 'Unlocking chapters' ) . sf_p( 'Some chapters unlock after viewing an advertisement. Unlock access is stored on your device and may expire.' ) . sf_h( 'Changes' ) . sf_p( 'We may update these terms from time to time.' ) );
	$library = sf_page( 'my-library', 'My Library', "<!-- wp:aise/library {\"align\":\"wide\"} /-->" );
	$dmca  = sf_page( 'dmca', 'DMCA', $note . sf_p( 'If you believe content on this site infringes your copyright, send a notice to [your contact email] with: the work you claim is infringed, the URL of the material, your contact details, and a statement made in good faith that the use is not authorised.' ) );

	// Menus (published wp_navigation posts).
	$home = home_url( '/' );
	if ( ! get_option( 'sf_nav_main' ) || get_post_status( (int) get_option( 'sf_nav_main' ) ) !== 'publish' ) {
		$items = array( sf_link_block( 'Home', $home ), sf_link_block( 'Stories', get_post_type_archive_link( 'story' ) ? get_post_type_archive_link( 'story' ) : home_url( '/stories/' ) ) );
		if ( taxonomy_exists( 'story_category' ) ) {
			foreach ( get_terms( array( 'taxonomy' => 'story_category', 'hide_empty' => false ) ) as $t ) {
				$items[] = sf_term_link( $t );
			}
		}
		$items[] = sf_page_link( $library, 'My Library' );
		$items[] = sf_page_link( $about, 'About' );
		$id      = wp_insert_post( array( 'post_type' => 'wp_navigation', 'post_status' => 'publish', 'post_title' => 'Main menu', 'post_content' => implode( "\n", $items ) ) );
		update_option( 'sf_nav_main', (int) $id );
	}
	if ( ! get_option( 'sf_nav_footer' ) || get_post_status( (int) get_option( 'sf_nav_footer' ) ) !== 'publish' ) {
		$items = array( sf_page_link( $privacy, 'Privacy Policy' ), sf_page_link( $terms, 'Terms of Service' ), sf_page_link( $dmca, 'DMCA' ) );
		$id    = wp_insert_post( array( 'post_type' => 'wp_navigation', 'post_status' => 'publish', 'post_title' => 'Footer menu', 'post_content' => implode( "\n", $items ) ) );
		update_option( 'sf_nav_footer', (int) $id );
	}
	if ( ! get_option( 'sf_nav_company' ) || get_post_status( (int) get_option( 'sf_nav_company' ) ) !== 'publish' ) {
		$items = array( sf_page_link( $about, 'About' ), sf_page_link( $contact, 'Contact' ), sf_page_link( $library, 'My Library' ) );
		$id    = wp_insert_post( array( 'post_type' => 'wp_navigation', 'post_status' => 'publish', 'post_title' => 'Company menu', 'post_content' => implode( "\n", $items ) ) );
		update_option( 'sf_nav_company', (int) $id );
	}
	update_option( 'sf_setup_done', 1 );
}

function sf_term_link( $t ) {
	$link = get_term_link( $t );
	return '<!-- wp:navigation-link ' . wp_json_encode( array( 'label' => $t->name, 'type' => 'story_category', 'id' => $t->term_id, 'url' => is_wp_error( $link ) ? '' : $link, 'kind' => 'taxonomy', 'isTopLevelLink' => true ), JSON_UNESCAPED_SLASHES ) . ' /-->';
}

/* A new story category appears in the main menu by itself (can be switched off in Appearance → Story Theme). */
add_action( 'created_story_category', function ( $term_id ) {
	if ( ! sf_opt( 'auto_cat', 1 ) ) {
		return;
	}
	$id = (int) get_option( 'sf_nav_main' );
	$t  = get_term( $term_id, 'story_category' );
	if ( ! $id || ! $t || is_wp_error( $t ) || get_post_status( $id ) !== 'publish' ) {
		return;
	}
	$p = get_post( $id );
	wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( $p->post_content . "\n" . sf_term_link( $t ) ) ) );
} );

/* Category colour for the banner on category pages. */
add_action( 'wp_head', function () {
	if ( is_tax( 'story_category' ) ) {
		$c = get_term_meta( get_queried_object_id(), 'aise_color', true );
		if ( $c ) {
			echo '<style>:root{--sf-cat:' . esc_attr( $c ) . '}</style>' . "\n";
		}
	}
} );

/* Sites that already ran the setup: add the My Library page + menu link once. */
add_action( 'init', function () {
	if ( get_option( 'sf_library_added' ) || ! get_option( 'sf_setup_done' ) || ! function_exists( 'sf_page' ) ) {
		return;
	}
	update_option( 'sf_library_added', 1 );
	$lib = sf_page( 'my-library', 'My Library', "<!-- wp:aise/library {\"align\":\"wide\"} /-->" );
	$id  = (int) get_option( 'sf_nav_main' );
	$p   = $id ? get_post( $id ) : null;
	if ( $p && get_post_status( $id ) === 'publish' && strpos( $p->post_content, 'My Library' ) === false ) {
		wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( $p->post_content . "\n" . sf_page_link( $lib, 'My Library' ) ) ) );
	}
}, 30 );


/* Deleting a story category also removes its link from the main menu. */
add_action( 'delete_story_category', function ( $term_id ) {
	$id   = (int) get_option( 'sf_nav_main' );
	$post = $id ? get_post( $id ) : null;
	if ( ! $post ) {
		return;
	}
	$clean = preg_replace( '/<!-- wp:navigation-link \{[^\n]*"type":"story_category","id":' . (int) $term_id . ',[^\n]*\/-->\n?/', '', $post->post_content );
	if ( $clean !== $post->post_content ) {
		wp_update_post( array( 'ID' => $id, 'post_content' => $clean ) );
	}
} );
