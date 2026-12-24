<?php
/**
 * Demo content: stories with their images, categories, logo, default settings and demo ad units.
 * Everything it creates is recorded so it can be removed again without touching the owner's own content.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function sf_demo_import() {
	if ( ! class_exists( 'AISE_CPT_Story' ) || ! post_type_exists( 'story' ) ) {
		return new WP_Error( 'sf_plugin', 'Activate the Story Engine plugin first.' );
	}
	if ( get_option( 'sf_demo_done' ) ) {
		return new WP_Error( 'sf_done', 'The demo content is already on your site.' );
	}
	$file = get_theme_file_path( 'demo/content.json' );
	$data = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'sf_data', 'The demo file is missing or damaged.' );
	}

	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	// Pages + menus first, so new categories can join the menu.
	if ( ! get_option( 'sf_setup_done' ) ) {
		sf_run_setup();
	}
	if ( class_exists( 'AISE_Settings' ) ) {
		AISE_Settings::seed_defaults();
	}

	$made = array( 'media' => array(), 'posts' => array(), 'terms' => array(), 'options' => array() );

	// 1. images
	$ids = array();
	foreach ( (array) $data['media'] as $key => $m ) {
		$src = get_theme_file_path( 'demo/media/' . $m['file'] );
		if ( ! file_exists( $src ) ) {
			continue;
		}
		$tmp = wp_tempnam( $m['file'] );
		if ( ! $tmp || ! copy( $src, $tmp ) ) {
			continue;
		}
		$att = media_handle_sideload( array( 'name' => $m['file'], 'tmp_name' => $tmp ), 0, $m['title'] );
		if ( is_wp_error( $att ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			continue;
		}
		update_post_meta( $att, '_wp_attachment_image_alt', $m['alt'] );
		update_post_meta( $att, '_sf_demo', 1 );
		$ids[ $key ]      = (int) $att;
		$made['media'][]  = (int) $att;
	}

	// 2. categories
	foreach ( (array) $data['categories'] as $c ) {
		$exists = get_term_by( 'slug', $c['slug'], 'story_category' );
		if ( $exists ) {
			continue;
		}
		$t = wp_insert_term( $c['name'], 'story_category', array( 'slug' => $c['slug'], 'description' => $c['desc'] ) );
		if ( ! is_wp_error( $t ) ) {
			update_term_meta( $t['term_id'], 'aise_color', $c['color'] );
			$made['terms'][] = (int) $t['term_id'];
		}
	}

	// 3. stories
	$count = 0;
	foreach ( (array) $data['stories'] as $s ) {
		if ( get_page_by_path( $s['slug'], OBJECT, 'story' ) ) {
			continue; // never duplicate a story the owner already has
		}
		$when = time() - max( 0, (int) $s['age_days'] ) * DAY_IN_SECONDS;
		$id   = wp_insert_post( array(
			'post_type'     => 'story',
			'post_status'   => 'publish',
			'post_title'    => $s['title'],
			'post_name'     => $s['slug'],
			'post_content'  => $s['content'],
			'post_excerpt'  => $s['excerpt'],
			'post_date_gmt' => gmdate( 'Y-m-d H:i:s', $when ),
			'post_date'     => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $when ) ),
		), true );
		if ( is_wp_error( $id ) ) {
			continue;
		}
		$chapters = array();
		foreach ( $s['chapters'] as $ch ) {
			$k = isset( $ch['image_key'] ) ? $ch['image_key'] : null;
			unset( $ch['image_key'] );
			$ch['image_id'] = $k && isset( $ids[ $k ] ) ? $ids[ $k ] : 0;
			$chapters[]     = $ch;
		}
		update_post_meta( $id, '_aise_chapters', wp_slash( wp_json_encode( $chapters ) ) );
		update_post_meta( $id, '_aise_total', count( $chapters ) );
		update_post_meta( $id, '_aise_status', 'complete' );
		update_post_meta( $id, '_aise_job', wp_slash( wp_json_encode( array( 'steps' => array( 'finalize' ), 'cursor' => 1, 'retries' => 0, 'error' => '' ) ) ) );
		foreach ( (array) $s['meta'] as $mk => $mv ) {
			update_post_meta( $id, $mk, wp_slash( $mv ) );
		}
		if ( ! empty( $s['cover_key'] ) && isset( $ids[ $s['cover_key'] ] ) ) {
			update_post_meta( $id, '_aise_cover_id', $ids[ $s['cover_key'] ] );
			set_post_thumbnail( $id, $ids[ $s['cover_key'] ] );
		}
		wp_set_object_terms( $id, (array) $s['cats'], 'story_category' );
		update_post_meta( $id, '_sf_demo', 1 );
		$made['posts'][] = (int) $id;
		$count++;
	}

	// 4. logo + header/footer size options (only if the owner has not set a logo yet)
	$opt = get_option( 'sf_options', array() );
	$opt = is_array( $opt ) ? $opt : array();
	if ( empty( $opt['logo'] ) && isset( $ids[ $data['logo']['light'] ] ) ) {
		$new = (array) $data['theme_options'];
		$new['logo']      = $ids[ $data['logo']['light'] ];
		$new['dark_logo'] = isset( $ids[ $data['logo']['dark'] ] ) ? $ids[ $data['logo']['dark'] ] : 0;
		update_option( 'sf_options', array_merge( $opt, $new ) );
		$made['options'][] = 'logo';
	}

	update_option( 'sf_demo_ids', $made, false );
	update_option( 'sf_demo_done', 1, false );
	delete_option( 'aise_rewrite_v' ); // make the plugin refresh its permalinks
	flush_rewrite_rules( false );
	wp_cache_flush();
	return sprintf( 'Imported %d stories, %d images and %d categories.', $count, count( $made['media'] ), count( $made['terms'] ) );
}

function sf_demo_remove() {
	$made = get_option( 'sf_demo_ids', array() );
	$n    = 0;
	foreach ( (array) ( isset( $made['posts'] ) ? $made['posts'] : array() ) as $id ) {
		if ( get_post( $id ) && wp_delete_post( $id, true ) ) {
			$n++;
		}
	}
	$logo_ids = array();
	foreach ( (array) ( isset( $made['media'] ) ? $made['media'] : array() ) as $id ) {
		wp_delete_attachment( $id, true );
		$logo_ids[] = (int) $id;
	}
	foreach ( (array) ( isset( $made['terms'] ) ? $made['terms'] : array() ) as $tid ) {
		wp_delete_term( $tid, 'story_category' );
	}
	$opt = get_option( 'sf_options', array() );
	if ( is_array( $opt ) ) {
		foreach ( array( 'logo', 'dark_logo', 'footer_logo', 'footer_logo_dark' ) as $k ) {
			if ( ! empty( $opt[ $k ] ) && in_array( (int) $opt[ $k ], $logo_ids, true ) ) {
				$opt[ $k ] = 0;
			}
		}
		update_option( 'sf_options', $opt );
	}
	delete_option( 'sf_demo_ids' );
	delete_option( 'sf_demo_done' );
	wp_cache_flush();
	return sprintf( 'Removed %d demo stories with their images and categories.', $n );
}
