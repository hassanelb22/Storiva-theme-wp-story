<?php
/** @var array $attributes */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$text = isset( $attributes['text'] ) ? $attributes['text'] : '';
?>
<p <?php echo get_block_wrapper_attributes(); // phpcs:ignore ?>>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?>. <?php echo esc_html( $text ); ?></p>
