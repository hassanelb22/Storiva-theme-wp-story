<?php
/** @var array $attributes */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$footer = isset( $attributes['place'] ) && $attributes['place'] === 'footer';
$pre    = $footer ? 'footer_' : '';

$light = (int) sf_opt( $footer ? 'footer_logo' : 'logo', 0 );
$dark  = (int) sf_opt( $footer ? 'footer_logo_dark' : 'dark_logo', 0 );
if ( $footer && ! $light ) { // footer logos fall back to the header ones
	$light = (int) sf_opt( 'logo', 0 );
	$dark  = $dark ? $dark : (int) sf_opt( 'dark_logo', 0 );
}
if ( ! $light ) {
	$light = (int) get_theme_mod( 'custom_logo' );
}
$w = array(
	'd' => max( 20, (int) sf_opt( $pre . 'w_desktop', $footer ? 140 : 160 ) ),
	't' => max( 20, (int) sf_opt( $pre . 'w_tablet', $footer ? 130 : 140 ) ),
	'm' => max( 20, (int) sf_opt( $pre . 'w_mobile', $footer ? 120 : 110 ) ),
);
$show_text = ! $light || sf_opt( $pre . 'show_text', 0 );
$name      = get_bloginfo( 'name' );

$imgs = '';
if ( $light ) {
	$attr  = array( 'class' => 'sf-lg-light', 'alt' => $name, 'loading' => $footer ? 'lazy' : 'eager', 'decoding' => 'async' );
	$imgs .= wp_get_attachment_image( $light, 'full', false, $attr );
	if ( $dark ) {
		$imgs .= wp_get_attachment_image( $dark, 'full', false, array( 'class' => 'sf-lg-dark', 'alt' => '', 'aria-hidden' => 'true', 'loading' => $footer ? 'lazy' : 'eager', 'decoding' => 'async' ) );
	}
}
$cls = 'sf-logo' . ( $dark && $light ? ' has-dark' : '' ) . ( $footer ? ' is-footer' : '' );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => $cls, 'style' => sprintf( '--sf-w-d:%dpx;--sf-w-t:%dpx;--sf-w-m:%dpx', $w['d'], $w['t'], $w['m'] ) ) ); // phpcs:ignore ?>>
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="sf-logo-link" rel="home"<?php echo $light && ! $show_text ? ' aria-label="' . esc_attr( $name ) . '"' : ''; ?>>
		<?php echo $imgs; // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup ?>
		<?php if ( $show_text ) : ?><span class="sf-logo-text"><?php echo esc_html( $name ); ?></span><?php endif; ?>
	</a>
</div>
