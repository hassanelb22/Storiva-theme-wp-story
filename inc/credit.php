<?php
/**
 * Dashboard footer credit (theme + plugin share one filter, added only once).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! function_exists( 'storiva_admin_footer_credit' ) ) {
	function storiva_admin_footer_credit( $text ) {
		return 'Storiva theme &amp; Story Engine plugin are made with love by Hassan El Ballary. ' . $text;
	}
	add_filter( 'admin_footer_text', 'storiva_admin_footer_credit', 20 );
}
