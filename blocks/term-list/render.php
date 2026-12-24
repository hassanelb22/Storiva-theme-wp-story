<?php
/** @var array $attributes */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$terms = get_terms( array(
	'taxonomy'   => 'story_category',
	'hide_empty' => ! empty( $attributes['hideEmpty'] ),
	'number'     => max( 1, (int) ( isset( $attributes['limit'] ) ? $attributes['limit'] : 8 ) ),
	'orderby'    => 'name',
	'order'      => 'ASC',
) );
if ( is_wp_error( $terms ) || ! $terms ) {
	return;
}
?>
<ul <?php echo get_block_wrapper_attributes( array( 'class' => 'sf-term-list' ) ); // phpcs:ignore ?>>
	<?php foreach ( $terms as $t ) : ?>
		<li><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a></li>
	<?php endforeach; ?>
</ul>
