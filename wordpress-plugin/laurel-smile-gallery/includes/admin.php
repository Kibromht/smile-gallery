<?php
/**
 * Dashboard screens: the one-click import, the case editor, and the treatment order field.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'lsg_admin_menu' );
add_action( 'admin_notices', 'lsg_import_notice' );
add_action( 'admin_enqueue_scripts', 'lsg_admin_assets' );
add_action( 'add_meta_boxes_lsg_case', 'lsg_add_meta_box' );
add_action( 'save_post_lsg_case', 'lsg_save_case', 10, 2 );
add_filter( 'manage_lsg_case_posts_columns', 'lsg_columns' );
add_action( 'manage_lsg_case_posts_custom_column', 'lsg_column_value', 10, 2 );
add_action( 'lsg_treatment_add_form_fields', 'lsg_term_order_add' );
add_action( 'lsg_treatment_edit_form_fields', 'lsg_term_order_edit' );
add_action( 'created_lsg_treatment', 'lsg_term_order_save' );
add_action( 'edited_lsg_treatment', 'lsg_term_order_save' );

/* ---------- Import ---------- */

function lsg_admin_menu() {
	add_submenu_page( 'edit.php?post_type=lsg_case', 'Import Cases', 'Import Cases', 'manage_options', 'lsg-import', 'lsg_import_page' );
	add_submenu_page( 'edit.php?post_type=lsg_case', 'How to Use', 'How to Use', 'edit_posts', 'lsg-help', 'lsg_help_page' );
}

function lsg_import_notice() {
	if ( ! current_user_can( 'manage_options' ) || ! get_option( 'lsg_show_import_notice' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( $screen && 'lsg_case_page_lsg-import' === $screen->id ) {
		return;
	}
	$bundle = lsg_bundle();
	if ( ! $bundle || lsg_imported_count() >= count( $bundle['cases'] ) ) {
		delete_option( 'lsg_show_import_notice' );
		return;
	}
	$url = admin_url( 'edit.php?post_type=lsg_case&page=lsg-import' );
	printf(
		'<div class="notice notice-info"><p><strong>Laurel Smile Gallery:</strong> the photos and cases are ready to add to this site. <a class="button button-primary" href="%s">Import the cases</a></p></div>',
		esc_url( $url )
	);
}

function lsg_import_page() {
	$bundle = lsg_bundle();
	$total  = $bundle ? count( $bundle['cases'] ) : 0;
	$done   = lsg_imported_count();
	$photos = 0;
	if ( $bundle ) {
		$files = array();
		foreach ( $bundle['cases'] as $c ) {
			foreach ( $c['steps'] as $st ) {
				$files[ $st['image'] ] = 1;
			}
			if ( $c['before'] ) {
				$files[ $c['before'] ] = 1;
			}
			if ( $c['after'] ) {
				$files[ $c['after'] ] = 1;
			}
		}
		$photos = count( $files );
	}
	$ids = $bundle ? wp_list_pluck( $bundle['cases'], 'id' ) : array();
	?>
	<div class="wrap">
		<h1>Import Cases</h1>
		<?php if ( ! $bundle ) : ?>
			<p>The plugin's case data is missing. Re-install the plugin from its zip file.</p>
		<?php else : ?>
			<p>This plugin comes with <strong><?php echo (int) $total; ?> cases</strong> and <strong><?php echo (int) $photos; ?> photos</strong>. Importing adds the photos to the Media Library and each case to <em>Smile Gallery &rarr; All Cases</em>, where they can be edited like any other entry.</p>
			<p>Already on this site: <strong id="lsg-done" data-start="<?php echo (int) $done; ?>"><?php echo (int) $done; ?></strong> of <?php echo (int) $total; ?>. Running the import again only adds what is missing.</p>
			<p><button type="button" class="button button-primary button-hero" id="lsg-import" data-cases="<?php echo esc_attr( wp_json_encode( $ids ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'lsg_import' ) ); ?>">Import all cases</button></p>
			<p id="lsg-progress" aria-live="polite"></p>
			<p>Then put <code>[smile_gallery]</code> on a page. See <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=lsg_case&page=lsg-help' ) ); ?>">How to Use</a>.</p>
		<?php endif; ?>
	</div>
	<?php
}

function lsg_help_page() {
	?>
	<div class="wrap lsg-help">
		<h1>Smile Gallery: How to Use</h1>
		<h2>Show the gallery</h2>
		<p>Put this on any page (in a Shortcode block, or straight into the text):</p>
		<p><code>[smile_gallery]</code></p>
		<p>It opens on <strong>Featured Cases</strong>. Visitors pick a treatment from the <strong>Select Treatment to View</strong> menu, or press <strong>View More</strong> under a featured case, to see every case of that treatment. <strong>Click for Step by Step Process</strong> opens the case's pop-up with its story and every numbered step.</p>
		<h2>A page for one treatment</h2>
		<p><code>[smile_gallery treatment="single-tooth-implants"]</code> opens on that treatment. The slugs are listed under <em>Smile Gallery &rarr; Treatments</em>. Add <code>menu="no"</code> to hide the menu on that page.</p>
		<h2>Edit or add a case</h2>
		<p><em>Smile Gallery &rarr; All Cases</em>. Each case has its title, treatment, before and after photos, the four parts of its story and its steps (photo and caption, in order). <strong>Featured position</strong> puts it on Featured Cases (1 = first; leave at 0 to keep it off). <strong>Order</strong> (under Case Attributes) sets its place within its treatment.</p>
		<h2>Treatment order</h2>
		<p><em>Smile Gallery &rarr; Treatments</em>: each treatment's <strong>Menu order</strong> sets its place in the menu.</p>
		<h2>Look</h2>
		<p>The gallery uses the theme's fonts. Its two colours are CSS variables that can be set in the theme: <code>--lsg-accent</code> (buttons, default #F46456) and <code>--lsg-dark</code> (pop-up header and View More, default #454545). Every class starts with <code>lsg-</code>.</p>
		<h2>Privacy</h2>
		<p>Every photo that shows a face has the eyes and nose blacked out, and every photo carries the &copy; Laurel Smile Dentistry mark. Keep both on any photo added later.</p>
	</div>
	<?php
}

/* ---------- Case editor ---------- */

function lsg_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'lsg_case' !== $screen->post_type ) {
		return;
	}
	if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		wp_enqueue_media();
	}
	wp_enqueue_style( 'lsg-admin', LSG_URL . 'assets/admin.css', array(), LSG_VERSION );
	wp_enqueue_script( 'lsg-admin', LSG_URL . 'assets/admin.js', array( 'jquery' ), LSG_VERSION, true );
}

function lsg_add_meta_box() {
	add_meta_box( 'lsg_case_details', 'Case details', 'lsg_meta_box', 'lsg_case', 'normal', 'high' );
}

function lsg_photo_field( $name, $label, $id ) {
	$src = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
	?>
	<div class="lsg-photo-field">
		<strong><?php echo esc_html( $label ); ?></strong>
		<img class="lsg-preview" src="<?php echo esc_url( $src ); ?>" alt="" <?php echo $src ? '' : 'hidden'; ?>>
		<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo (int) $id; ?>">
		<button type="button" class="button lsg-choose">Choose photo</button>
		<button type="button" class="button-link lsg-clear">Remove</button>
	</div>
	<?php
}

function lsg_step_row( $id, $caption ) {
	$src = $id ? wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
	?>
	<li class="lsg-step">
		<span class="lsg-num"></span>
		<img src="<?php echo esc_url( $src ); ?>" alt="">
		<input type="hidden" name="lsg_step_id[]" value="<?php echo (int) $id; ?>">
		<input type="text" class="widefat" name="lsg_step_caption[]" value="<?php echo esc_attr( $caption ); ?>" placeholder="What this step shows">
		<span class="lsg-step-buttons">
			<button type="button" class="button lsg-up" aria-label="Move up">&uarr;</button>
			<button type="button" class="button lsg-down" aria-label="Move down">&darr;</button>
			<button type="button" class="button-link lsg-remove">Remove</button>
		</span>
	</li>
	<?php
}

function lsg_meta_box( $post ) {
	wp_nonce_field( 'lsg_save_case', 'lsg_nonce' );
	$featured = (int) get_post_meta( $post->ID, '_lsg_featured', true );
	$teeth    = (string) get_post_meta( $post->ID, '_lsg_teeth', true );
	$story    = get_post_meta( $post->ID, '_lsg_story', true );
	$story    = is_array( $story ) ? $story : array();
	$steps    = get_post_meta( $post->ID, '_lsg_steps', true );
	$beats    = array(
		'before'    => 'Before',
		'feeling'   => "What it's often like",
		'treatment' => 'What we did',
		'after'     => 'After',
	);
	?>
	<p class="description">The title above is the line shown under the photos. Pick the treatment in the Treatments box on the right.</p>
	<p>
		<label for="lsg_featured"><strong>Featured position</strong></label>
		<input type="number" min="0" step="1" id="lsg_featured" name="lsg_featured" value="<?php echo (int) $featured; ?>" class="small-text">
		<span class="description">1 = first on Featured Cases. 0 = not featured.</span>
	</p>
	<div class="lsg-photos">
		<?php lsg_photo_field( 'lsg_before', 'Before photo', (int) get_post_meta( $post->ID, '_lsg_before', true ) ); ?>
		<?php lsg_photo_field( 'lsg_after', 'After photo', (int) get_post_meta( $post->ID, '_lsg_after', true ) ); ?>
	</div>
	<p>
		<label for="lsg_teeth"><strong>Teeth</strong> <span class="description">(one per line, e.g. #9 upper left front tooth; optional)</span></label>
		<textarea id="lsg_teeth" name="lsg_teeth" rows="2" class="widefat"><?php echo esc_textarea( $teeth ); ?></textarea>
	</p>
	<h3>The story <span class="description">(shown in the pop-up; leave all four empty for a before-and-after only case)</span></h3>
	<?php foreach ( $beats as $key => $label ) : ?>
		<p>
			<label for="lsg_story_<?php echo esc_attr( $key ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label>
			<textarea id="lsg_story_<?php echo esc_attr( $key ); ?>" name="lsg_story[<?php echo esc_attr( $key ); ?>]" rows="3" class="widefat"><?php echo esc_textarea( isset( $story[ $key ] ) ? $story[ $key ] : '' ); ?></textarea>
		</p>
	<?php endforeach; ?>
	<h3>Step by step <span class="description">(in order; the pop-up numbers them 1, 2, 3 &hellip;)</span></h3>
	<ol class="lsg-steps">
		<?php
		foreach ( is_array( $steps ) ? $steps : array() as $st ) {
			lsg_step_row( isset( $st['id'] ) ? (int) $st['id'] : 0, isset( $st['caption'] ) ? $st['caption'] : '' );
		}
		?>
	</ol>
	<template id="lsg-step-template"><?php lsg_step_row( 0, '' ); ?></template>
	<p><button type="button" class="button" id="lsg-add-steps">Add step photos</button></p>
	<?php
}

function lsg_save_case( $post_id, $post ) {
	if ( ! isset( $_POST['lsg_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lsg_nonce'] ) ), 'lsg_save_case' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	update_post_meta( $post_id, '_lsg_featured', isset( $_POST['lsg_featured'] ) ? absint( $_POST['lsg_featured'] ) : 0 );
	update_post_meta( $post_id, '_lsg_teeth', isset( $_POST['lsg_teeth'] ) ? sanitize_textarea_field( wp_unslash( $_POST['lsg_teeth'] ) ) : '' );
	update_post_meta( $post_id, '_lsg_before', isset( $_POST['lsg_before'] ) ? absint( $_POST['lsg_before'] ) : 0 );
	update_post_meta( $post_id, '_lsg_after', isset( $_POST['lsg_after'] ) ? absint( $_POST['lsg_after'] ) : 0 );

	$story_in = isset( $_POST['lsg_story'] ) && is_array( $_POST['lsg_story'] ) ? wp_unslash( $_POST['lsg_story'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$story    = array();
	foreach ( array( 'before', 'feeling', 'treatment', 'after' ) as $key ) {
		$story[ $key ] = isset( $story_in[ $key ] ) ? sanitize_textarea_field( $story_in[ $key ] ) : '';
	}
	update_post_meta( $post_id, '_lsg_story', $story );

	$ids      = isset( $_POST['lsg_step_id'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['lsg_step_id'] ) ) : array();
	$captions = isset( $_POST['lsg_step_caption'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['lsg_step_caption'] ) ) : array();
	$steps    = array();
	foreach ( $ids as $i => $id ) {
		if ( $id ) {
			$steps[] = array(
				'id'      => $id,
				'caption' => isset( $captions[ $i ] ) ? $captions[ $i ] : '',
			);
		}
	}
	update_post_meta( $post_id, '_lsg_steps', $steps );
}

function lsg_columns( $cols ) {
	$out = array();
	foreach ( $cols as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'title' === $key ) {
			$out['lsg_photo']    = 'Photo';
			$out['lsg_featured'] = 'Featured';
			$out['lsg_steps']    = 'Steps';
		}
	}
	return $out;
}

function lsg_column_value( $col, $post_id ) {
	if ( 'lsg_photo' === $col ) {
		$id = (int) get_post_meta( $post_id, '_lsg_after', true );
		echo $id ? wp_get_attachment_image( $id, array( 90, 60 ) ) : '&mdash;';
	} elseif ( 'lsg_featured' === $col ) {
		$f = (int) get_post_meta( $post_id, '_lsg_featured', true );
		echo $f ? esc_html( '#' . $f ) : '&mdash;';
	} elseif ( 'lsg_steps' === $col ) {
		$s = get_post_meta( $post_id, '_lsg_steps', true );
		echo esc_html( is_array( $s ) ? count( $s ) : 0 );
	}
}

/* ---------- Treatment order ---------- */

function lsg_term_order_add() {
	?>
	<div class="form-field">
		<label for="lsg_order">Menu order</label>
		<input type="number" name="lsg_order" id="lsg_order" value="0" min="0" step="1">
		<p>Its place in the Select Treatment to View menu (1 = first).</p>
	</div>
	<?php
}

function lsg_term_order_edit( $term ) {
	$order = (int) get_term_meta( $term->term_id, 'lsg_order', true );
	?>
	<tr class="form-field">
		<th scope="row"><label for="lsg_order">Menu order</label></th>
		<td>
			<input type="number" name="lsg_order" id="lsg_order" value="<?php echo (int) $order; ?>" min="0" step="1">
			<p class="description">Its place in the Select Treatment to View menu (1 = first).</p>
		</td>
	</tr>
	<?php
}

function lsg_term_order_save( $term_id ) {
	// WordPress has already checked the term form's own nonce and the user's rights before these hooks run.
	if ( isset( $_POST['lsg_order'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_term_meta( $term_id, 'lsg_order', absint( $_POST['lsg_order'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
}
