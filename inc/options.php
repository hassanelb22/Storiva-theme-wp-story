<?php
/**
 * Appearance → Story Theme: the few options that do not belong in the Site Editor.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function sf_opt( $key, $default = '' ) {
	$o = get_option( 'sf_options', array() );
	return isset( $o[ $key ] ) ? $o[ $key ] : $default;
}

add_action( 'admin_menu', function () {
	add_theme_page( 'Story Theme', 'Story Theme', 'edit_theme_options', 'sf-options', 'sf_options_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'sf_options_group', 'sf_options', array(
		'sanitize_callback' => function ( $in ) {
			$in = is_array( $in ) ? $in : array();
			$w   = function ( $k, $d ) use ( $in ) {
				return isset( $in[ $k ] ) && $in[ $k ] !== '' ? max( 20, min( 600, (int) $in[ $k ] ) ) : $d;
			};
			$ids = function ( $k ) use ( $in ) {
				return isset( $in[ $k ] ) ? (int) $in[ $k ] : 0;
			};
			return array(
				'logo'             => $ids( 'logo' ),
				'dark_logo'        => $ids( 'dark_logo' ),
				'w_desktop'        => $w( 'w_desktop', 160 ),
				'w_tablet'         => $w( 'w_tablet', 140 ),
				'w_mobile'         => $w( 'w_mobile', 110 ),
				'show_text'        => empty( $in['show_text'] ) ? 0 : 1,
				'footer_logo'      => $ids( 'footer_logo' ),
				'footer_logo_dark' => $ids( 'footer_logo_dark' ),
				'footer_w_desktop' => $w( 'footer_w_desktop', 140 ),
				'footer_w_tablet'  => $w( 'footer_w_tablet', 130 ),
				'footer_w_mobile'  => $w( 'footer_w_mobile', 120 ),
				'footer_show_text' => empty( $in['footer_show_text'] ) ? 0 : 1,
				'mode'             => isset( $in['mode'] ) && in_array( $in['mode'], array( 'system', 'light', 'dark' ), true ) ? $in['mode'] : 'system',
				'sticky'           => empty( $in['sticky'] ) ? 0 : 1,
				'auto_cat'         => empty( $in['auto_cat'] ) ? 0 : 1,
			);
		},
	) );
} );

add_action( 'admin_post_sf_setup', function () {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'sf_setup' );
	sf_run_setup();
	wp_safe_redirect( admin_url( 'themes.php?page=sf-options&setup=1' ) );
	exit;
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( $hook === 'appearance_page_sf-options' ) {
		wp_enqueue_media();
	}
} );

function sf_media_row( $key, $label, $desc, $bg ) {
	$id = (int) sf_opt( $key, 0 );
	?>
	<tr>
		<th scope="row"><?php echo esc_html( $label ); ?></th>
		<td class="sf-media">
			<input type="hidden" name="sf_options[<?php echo esc_attr( $key ); ?>]" id="sf_<?php echo esc_attr( $key ); ?>" value="<?php echo (int) $id; ?>">
			<div class="sf-prev" style="background:<?php echo esc_attr( $bg ); ?>;border:1px solid #dcdcde;padding:12px;display:inline-block;border-radius:8px;min-width:120px;min-height:44px"><?php echo $id ? wp_get_attachment_image( $id, 'medium', false, array( 'style' => 'max-height:70px;max-width:260px;width:auto' ) ) : ''; // phpcs:ignore ?></div><br>
			<button type="button" class="button sf-pick">Choose image</button>
			<button type="button" class="button-link-delete sf-clear">Remove</button>
			<?php if ( $desc ) : ?><p class="description"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
		</td>
	</tr>
	<?php
}

function sf_size_row( $pre, $label, $d, $t, $m ) {
	$f = function ( $k, $def, $title ) use ( $pre ) {
		printf( '<label style="margin-right:16px">%s <input type="number" min="20" max="600" step="1" style="width:80px" name="sf_options[%s]" value="%d"> px</label>', esc_html( $title ), esc_attr( $pre . $k ), (int) sf_opt( $pre . $k, $def ) );
	};
	echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>';
	$f( 'w_desktop', $d, 'Desktop' );
	$f( 'w_tablet', $t, 'Tablet' );
	$f( 'w_mobile', $m, 'Phone' );
	echo '<p class="description">Width in pixels; the height follows automatically. Desktop above 1024px, tablet up to 1024px, phone up to 640px.</p></td></tr>';
}

function sf_options_page() {
	$mode = sf_opt( 'mode', 'system' );
	?>
	<div class="wrap">
		<h1>Story Theme</h1>
		<?php if ( isset( $_GET['setup'] ) ) : // phpcs:ignore ?>
			<div class="notice notice-success is-dismissible"><p>Starter pages and menus are ready. Edit them in Appearance → Editor → Navigation, and Pages.</p></div>
		<?php endif; ?>
		<p>Header, footer and the home page are edited visually in <a href="<?php echo esc_url( admin_url( 'site-editor.php' ) ); ?>">Appearance → Editor</a>. Colours and fonts are in <em>Editor → Styles</em>.</p>

		<form method="post" action="options.php">
			<?php settings_fields( 'sf_options_group' ); ?>
			<table class="form-table" role="presentation">
				<tr><th colspan="2"><h2 style="margin:0">Header logo</h2></th></tr>
				<?php sf_media_row( 'logo', 'Logo (light mode)', 'PNG with a transparent background works best. Shown in light mode.', '#ffffff' ); ?>
				<?php sf_media_row( 'dark_logo', 'Logo (dark mode)', 'Optional. A light-coloured version, shown in dark mode. If empty, the normal logo is used.', '#0b1120' ); ?>
				<?php sf_size_row( '', 'Logo width', 160, 140, 110 ); ?>
				<tr>
					<th scope="row">Site name</th>
					<td><label><input type="checkbox" name="sf_options[show_text]" value="1" <?php checked( sf_opt( 'show_text', 0 ) ); ?>> Also show the site name text next to the logo</label>
					<p class="description">Off by default. If no logo image is set, the site name is always shown so the header is never empty.</p></td>
				</tr>
				<tr><th colspan="2"><h2 style="margin:1rem 0 0">Footer logo</h2><p class="description" style="font-weight:400">Leave the images empty to reuse the header logo.</p></th></tr>
				<?php sf_media_row( 'footer_logo', 'Footer logo (light mode)', '', '#ffffff' ); ?>
				<?php sf_media_row( 'footer_logo_dark', 'Footer logo (dark mode)', '', '#0b1120' ); ?>
				<?php sf_size_row( 'footer_', 'Footer logo width', 140, 130, 120 ); ?>
				<tr>
					<th scope="row">Site name</th>
					<td><label><input type="checkbox" name="sf_options[footer_show_text]" value="1" <?php checked( sf_opt( 'footer_show_text', 0 ) ); ?>> Also show the site name text next to the footer logo</label></td>
				</tr>
				<tr><th colspan="2"><h2 style="margin:1rem 0 0">General</h2></th></tr>
				<tr>
					<th scope="row">Default colour mode</th>
					<td>
						<select name="sf_options[mode]">
							<option value="system" <?php selected( $mode, 'system' ); ?>>Follow the visitor's device</option>
							<option value="light" <?php selected( $mode, 'light' ); ?>>Light</option>
							<option value="dark" <?php selected( $mode, 'dark' ); ?>>Dark</option>
						</select>
						<p class="description">Visitors can still switch with the header button; their choice is remembered.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Header</th>
					<td><label><input type="checkbox" name="sf_options[sticky]" value="1" <?php checked( sf_opt( 'sticky', 1 ) ); ?>> Keep the header visible while scrolling</label></td>
				</tr>
				<tr>
					<th scope="row">Menu</th>
					<td><label><input type="checkbox" name="sf_options[auto_cat]" value="1" <?php checked( sf_opt( 'auto_cat', 1 ) ); ?>> Add every new story category to the main menu automatically</label></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<hr>
		<h2>Starter pages & menus</h2>
		<p>Creates (only if missing) the About, Contact, Privacy Policy, Terms of Service and DMCA pages, plus a Main menu and a Footer menu. Existing pages and menus are never overwritten. The page texts are generic starters: replace the placeholders and have them reviewed for your country and ad networks.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="sf_setup">
			<?php wp_nonce_field( 'sf_setup' ); submit_button( 'Create starter pages & menus', 'secondary' ); ?>
		</form>
	</div>
	<script>
	(function(){
		var frames={};
		document.querySelectorAll('.sf-pick').forEach(function(btn){
			var box=btn.closest('.sf-media'),input=box.querySelector('input[type=hidden]'),prev=box.querySelector('.sf-prev');
			btn.addEventListener('click',function(){
				var k=input.id;
				frames[k]=frames[k]||wp.media({title:'Choose logo',multiple:false,library:{type:'image'}});
				frames[k].off('select').on('select',function(){var a=frames[k].state().get('selection').first().toJSON();input.value=a.id;prev.innerHTML='<img src="'+a.url+'" style="max-height:70px;max-width:260px;width:auto">';});
				frames[k].open();
			});
			box.querySelector('.sf-clear').addEventListener('click',function(){input.value=0;prev.innerHTML='';});
		});
	}());
	</script>
	<?php
}

/* ---------- front-end effects of the options ---------- */

// Default colour mode used when the visitor has not chosen one (replaces the plain system check in the head script).
add_filter( 'sf_default_mode', function () {
	return sf_opt( 'mode', 'system' );
} );

add_filter( 'body_class', function ( $c ) {
	if ( ! sf_opt( 'sticky', 1 ) ) {
		$c[] = 'sf-static-header';
	}
	return $c;
} );

// Dark-mode logo: add a second <img> to the Site Logo block; CSS swaps them.
add_filter( 'render_block_core/site-logo', function ( $html ) {
	$id = (int) sf_opt( 'dark_logo', 0 );
	if ( ! $id || strpos( $html, '<img' ) === false ) {
		return $html;
	}
	$src = wp_get_attachment_image_url( $id, 'full' );
	if ( ! $src ) {
		return $html;
	}
	if ( ! preg_match( '/<img[^>]*>/i', $html, $m ) ) {
		return $html;
	}
	$dark = preg_replace( '/\s(srcset|sizes)="[^"]*"/i', '', $m[0] );
	$dark = preg_replace( '/src="[^"]*"/i', 'src="' . esc_url( $src ) . '"', $dark );
	$dark = preg_replace( '/class="([^"]*)"/i', 'class="$1 sf-logo-dark"', $dark );
	$html = str_replace( $m[0], $m[0] . $dark, $html );
	return preg_replace( '/class="wp-block-site-logo/', 'class="has-dark-logo wp-block-site-logo', $html, 1 );
} );
