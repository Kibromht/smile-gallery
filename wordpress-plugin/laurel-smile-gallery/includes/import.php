<?php
/**
 * One-click import of the bundled cases (data/cases.json + images/).
 *
 * The admin screen calls the lsg_import_case action once per case, so a slow host never times out.
 * Photos go into the Media Library; each case becomes a Smile Gallery entry. Running it again skips
 * cases and photos that are already there.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_ajax_lsg_import_case', 'lsg_ajax_import_case' );

/** The bundled data, or null if the file is missing. */
function lsg_bundle() {
	static $data = null;
	if ( null === $data ) {
		$file = LSG_DIR . 'data/cases.json';
		$data = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array();
	}
	return is_array( $data ) && ! empty( $data['cases'] ) ? $data : null;
}

/** The entry already made from a bundled case, if any. */
function lsg_imported_post_id( $source_id ) {
	$found = get_posts(
		array(
			'post_type'      => 'lsg_case',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_lsg_source_id',
			'meta_value'     => $source_id,
		)
	);
	return $found ? (int) $found[0] : 0;
}

/** How many bundled cases are already on the site. */
function lsg_imported_count() {
	$found = get_posts(
		array(
			'post_type'      => 'lsg_case',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_lsg_source_id',
		)
	);
	return count( $found );
}

/** Make sure every bundled treatment exists, in order. Returns slug => term ID. */
function lsg_ensure_treatments( $bundle ) {
	$ids = array();
	foreach ( $bundle['treatments'] as $t ) {
		$term = get_term_by( 'slug', $t['slug'], 'lsg_treatment' );
		if ( ! $term ) {
			$made = wp_insert_term( $t['name'], 'lsg_treatment', array( 'slug' => $t['slug'] ) );
			if ( is_wp_error( $made ) ) {
				continue;
			}
			$term_id = (int) $made['term_id'];
			update_term_meta( $term_id, 'lsg_order', (int) $t['order'] );
		} else {
			$term_id = (int) $term->term_id;
		}
		$ids[ $t['slug'] ] = $term_id;
	}
	return $ids;
}

/** Put one bundled photo into the Media Library (once) and return its attachment ID. */
function lsg_import_photo( $file, $alt ) {
	$map = get_option( 'lsg_media_map', array() );
	if ( ! empty( $map[ $file ] ) && get_post( (int) $map[ $file ] ) ) {
		return (int) $map[ $file ];
	}
	$src = LSG_DIR . 'images/' . basename( $file );
	if ( ! file_exists( $src ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$tmp = wp_tempnam( basename( $file ) );
	if ( ! $tmp || ! copy( $src, $tmp ) ) {
		return 0;
	}
	$id = media_handle_sideload(
		array(
			'name'     => 'smile-gallery-' . basename( $file ),
			'tmp_name' => $tmp,
		),
		0,
		$alt
	);
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	$map[ $file ] = (int) $id;
	update_option( 'lsg_media_map', $map, false );
	return (int) $id;
}

/** Import one bundled case. Returns a short message. */
function lsg_import_case( $source_id ) {
	$bundle = lsg_bundle();
	if ( ! $bundle ) {
		return new WP_Error( 'lsg_no_data', 'The plugin\'s case data is missing.' );
	}
	$case = null;
	foreach ( $bundle['cases'] as $c ) {
		if ( $c['id'] === $source_id ) {
			$case = $c;
			break;
		}
	}
	if ( ! $case ) {
		return new WP_Error( 'lsg_unknown', 'Unknown case.' );
	}
	if ( lsg_imported_post_id( $source_id ) ) {
		return 'already there';
	}

	$terms = lsg_ensure_treatments( $bundle );

	$steps = array();
	foreach ( $case['steps'] as $i => $st ) {
		$id = lsg_import_photo( $st['image'], $case['title'] . ' - step ' . ( $i + 1 ) . ': ' . $st['caption'] );
		if ( $id ) {
			$steps[] = array(
				'id'      => $id,
				'caption' => $st['caption'],
			);
		}
	}
	$before = $case['before'] ? lsg_import_photo( $case['before'], $case['title'] . ' - before' ) : 0;
	$after  = $case['after'] ? lsg_import_photo( $case['after'], $case['title'] . ' - after' ) : 0;

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'lsg_case',
			'post_status' => 'publish',
			'post_title'  => $case['title'],
			'menu_order'  => (int) $case['order'],
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}
	if ( isset( $terms[ $case['treatment'] ] ) ) {
		wp_set_object_terms( $post_id, array( $terms[ $case['treatment'] ] ), 'lsg_treatment' );
	}
	update_post_meta( $post_id, '_lsg_source_id', $source_id );
	update_post_meta( $post_id, '_lsg_featured', (int) $case['featured'] );
	update_post_meta( $post_id, '_lsg_teeth', implode( "\n", $case['teeth'] ) );
	update_post_meta( $post_id, '_lsg_story', $case['story'] );
	update_post_meta( $post_id, '_lsg_before', $before );
	update_post_meta( $post_id, '_lsg_after', $after );
	update_post_meta( $post_id, '_lsg_steps', $steps );

	return 'added';
}

function lsg_ajax_import_case() {
	check_ajax_referer( 'lsg_import' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'You need to be an administrator to import cases.', 403 );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}
	$source_id = isset( $_POST['case'] ) ? sanitize_key( wp_unslash( $_POST['case'] ) ) : '';
	$result    = lsg_import_case( $source_id );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( $result->get_error_message() );
	}
	wp_send_json_success( $result );
}
