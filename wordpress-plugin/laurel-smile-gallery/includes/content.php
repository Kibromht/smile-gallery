<?php
/**
 * Where the gallery's content lives in WordPress.
 *
 * Each case is a "Smile Gallery" entry (post type lsg_case). Its treatment is a term in the
 * "Treatments" taxonomy (lsg_treatment), whose "Menu order" sets the order of the drop-down.
 * The rest is post meta:
 *   _lsg_featured   position on the Featured Cases view (0 = not featured)
 *   _lsg_teeth      teeth, one per line, e.g. "#9 upper left front tooth"
 *   _lsg_before     attachment ID of the before photo
 *   _lsg_after      attachment ID of the after photo
 *   _lsg_story      array: before, feeling, treatment, after
 *   _lsg_steps      array of [ 'id' => attachment ID, 'caption' => text ], in order
 *   _lsg_source_id  the case's ID in the bundled data (used so an import never duplicates)
 * The case's order within its treatment is the entry's "Order" field (menu_order).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lsg_register_content' );

function lsg_register_content() {
	register_post_type(
		'lsg_case',
		array(
			'labels'        => array(
				'name'               => 'Smile Gallery',
				'singular_name'      => 'Case',
				'menu_name'          => 'Smile Gallery',
				'all_items'          => 'All Cases',
				'add_new'            => 'Add New Case',
				'add_new_item'       => 'Add New Case',
				'edit_item'          => 'Edit Case',
				'new_item'           => 'New Case',
				'search_items'       => 'Search Cases',
				'not_found'          => 'No cases found',
				'not_found_in_trash' => 'No cases in the Bin',
			),
			'public'        => false,
			'show_ui'       => true,
			'show_in_menu'  => true,
			'menu_position' => 20,
			'menu_icon'     => 'dashicons-format-gallery',
			'supports'      => array( 'title', 'page-attributes' ),
		)
	);

	register_taxonomy(
		'lsg_treatment',
		'lsg_case',
		array(
			'labels'            => array(
				'name'          => 'Treatments',
				'singular_name' => 'Treatment',
				'menu_name'     => 'Treatments',
				'add_new_item'  => 'Add New Treatment',
				'edit_item'     => 'Edit Treatment',
				'all_items'     => 'All Treatments',
			),
			'public'            => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'hierarchical'      => true,
			'rewrite'           => false,
		)
	);
}

/** Treatments in drop-down order (term meta lsg_order, then name). */
function lsg_treatments() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'lsg_treatment',
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	usort(
		$terms,
		function ( $a, $b ) {
			$oa = (int) get_term_meta( $a->term_id, 'lsg_order', true );
			$ob = (int) get_term_meta( $b->term_id, 'lsg_order', true );
			return $oa === $ob ? strcmp( $a->name, $b->name ) : $oa - $ob;
		}
	);
	return $terms;
}

/** Everything the page needs about one case, with photo addresses resolved. */
function lsg_case_data( $post ) {
	$terms     = get_the_terms( $post, 'lsg_treatment' );
	$treatment = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
	$story     = get_post_meta( $post->ID, '_lsg_story', true );
	$steps     = get_post_meta( $post->ID, '_lsg_steps', true );
	$teeth     = (string) get_post_meta( $post->ID, '_lsg_teeth', true );

	$photo = function ( $id, $size ) {
		$url = $id ? wp_get_attachment_image_url( $id, $size ) : '';
		return $url ? $url : '';
	};

	$step_list = array();
	foreach ( is_array( $steps ) ? $steps : array() as $st ) {
		$id = isset( $st['id'] ) ? (int) $st['id'] : 0;
		if ( ! $id ) {
			continue;
		}
		$step_list[] = array(
			'id'      => $id,
			'thumb'   => $photo( $id, 'medium_large' ),
			'full'    => $photo( $id, 'full' ),
			'caption' => isset( $st['caption'] ) ? (string) $st['caption'] : '',
		);
	}

	$before = (int) get_post_meta( $post->ID, '_lsg_before', true );
	$after  = (int) get_post_meta( $post->ID, '_lsg_after', true );

	return array(
		'id'        => $post->ID,
		'title'     => get_the_title( $post ),
		'treatment' => $treatment ? $treatment->name : '',
		'slug'      => $treatment ? $treatment->slug : '',
		'teeth'     => array_values( array_filter( array_map( 'trim', explode( "\n", $teeth ) ) ) ),
		'story'     => array(
			'before'    => is_array( $story ) && isset( $story['before'] ) ? $story['before'] : '',
			'feeling'   => is_array( $story ) && isset( $story['feeling'] ) ? $story['feeling'] : '',
			'treatment' => is_array( $story ) && isset( $story['treatment'] ) ? $story['treatment'] : '',
			'after'     => is_array( $story ) && isset( $story['after'] ) ? $story['after'] : '',
		),
		'beforeId'  => $before,
		'afterId'   => $after,
		'before'    => array(
			'large' => $photo( $before, 'large' ),
			'full'  => $photo( $before, 'full' ),
		),
		'after'     => array(
			'large' => $photo( $after, 'large' ),
			'full'  => $photo( $after, 'full' ),
		),
		'steps'     => $step_list,
	);
}
