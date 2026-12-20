<?php
/**
 * [smile_gallery]                                  Featured Cases, with the treatment menu
 * [smile_gallery treatment="single-tooth-implants"] opens on one treatment
 * [smile_gallery menu="no"]                         hides the menu
 *
 * The menu and View More move between views with ?lsg=<treatment slug> on the same page, so every
 * view is a real address that search engines and visitors can open directly.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'smile_gallery', 'lsg_shortcode' );
add_action( 'wp_enqueue_scripts', 'lsg_register_assets' );

function lsg_register_assets() {
	wp_register_style( 'lsg-gallery', LSG_URL . 'assets/gallery.css', array(), LSG_VERSION );
	wp_register_script( 'lsg-gallery', LSG_URL . 'assets/gallery.js', array(), LSG_VERSION, true );
}

function lsg_arrow() {
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
}

function lsg_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'treatment' => '',
			'menu'      => 'yes',
		),
		$atts,
		'smile_gallery'
	);
	wp_enqueue_style( 'lsg-gallery' );
	wp_enqueue_script( 'lsg-gallery' );

	// Treatments that have at least one published case, in menu order
	$cases_by_slug = array();
	$all_posts     = get_posts(
		array(
			'post_type'      => 'lsg_case',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
		)
	);
	foreach ( $all_posts as $p ) {
		$terms = get_the_terms( $p, 'lsg_treatment' );
		if ( $terms && ! is_wp_error( $terms ) ) {
			$cases_by_slug[ $terms[0]->slug ][] = $p;
		}
	}
	$treatments = array_values(
		array_filter(
			lsg_treatments(),
			function ( $t ) use ( $cases_by_slug ) {
				return ! empty( $cases_by_slug[ $t->slug ] );
			}
		)
	);
	$names = array();
	foreach ( $treatments as $t ) {
		$names[ $t->slug ] = $t->name;
	}

	// Which view: ?lsg= wins, then the shortcode's treatment, else Featured Cases
	$default   = sanitize_title( $atts['treatment'] );
	$requested = isset( $_GET['lsg'] ) ? sanitize_title( wp_unslash( $_GET['lsg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$view      = '' !== $requested ? $requested : $default;
	if ( ! isset( $names[ $view ] ) ) {
		$view = '';
	}
	$featured_url = '' === $default ? remove_query_arg( 'lsg' ) : add_query_arg( 'lsg', 'featured' );
	$view_url     = function ( $slug ) use ( $default ) {
		return $slug === $default ? remove_query_arg( 'lsg' ) : add_query_arg( 'lsg', $slug );
	};

	// The cases to show
	if ( '' === $view ) {
		$shown = array_values(
			array_filter(
				$all_posts,
				function ( $p ) {
					return (int) get_post_meta( $p->ID, '_lsg_featured', true ) > 0;
				}
			)
		);
		usort(
			$shown,
			function ( $a, $b ) {
				return (int) get_post_meta( $a->ID, '_lsg_featured', true ) - (int) get_post_meta( $b->ID, '_lsg_featured', true );
			}
		);
	} else {
		$shown = $cases_by_slug[ $view ];
	}

	$data = array();
	foreach ( $shown as $p ) {
		$data[ $p->ID ] = lsg_case_data( $p );
	}

	ob_start();
	?>
	<div class="lsg">
		<div class="lsg-layout<?php echo 'no' === $atts['menu'] ? ' lsg-no-menu' : ''; ?>">
			<?php if ( 'no' !== $atts['menu'] ) : ?>
				<?php $menu_id = 'lsg-menu-' . wp_unique_id(); ?>
				<div class="lsg-menu">
					<label for="<?php echo esc_attr( $menu_id ); ?>">Select Treatment to View</label>
					<select id="<?php echo esc_attr( $menu_id ); ?>" class="lsg-select">
						<option value="<?php echo esc_url( $featured_url ); ?>" <?php selected( '', $view ); ?>>Featured Cases</option>
						<?php foreach ( $treatments as $t ) : ?>
							<option value="<?php echo esc_url( $view_url( $t->slug ) ); ?>" <?php selected( $t->slug, $view ); ?>><?php echo esc_html( $t->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>
			<div class="lsg-main<?php echo '' === $view ? ' lsg-view-featured' : ' lsg-view-list'; ?>">
				<?php if ( ! $shown ) : ?>
					<p class="lsg-empty">No cases yet. An administrator can add them under Smile Gallery &rarr; Import Cases.</p>
				<?php elseif ( '' === $view ) : ?>
					<?php foreach ( $shown as $p ) : ?>
						<?php $c = $data[ $p->ID ]; ?>
						<section class="lsg-block">
							<?php lsg_block_head( $c['treatment'] ); ?>
							<?php lsg_row( $c, count( $cases_by_slug[ $c['slug'] ] ) > 1 ? $view_url( $c['slug'] ) : '' ); ?>
						</section>
					<?php endforeach; ?>
				<?php else : ?>
					<section class="lsg-block">
						<?php lsg_block_head( $names[ $view ] ); ?>
						<?php
						foreach ( $shown as $p ) {
							lsg_row( $data[ $p->ID ], '' );
						}
						?>
					</section>
				<?php endif; ?>
			</div>
		</div>
		<div class="lsg-note">
			<p><strong>About the stories.</strong> "What it's often like" describes how problems like these typically affect people. These are not the patients' own words.</p>
		</div>
		<script type="application/json" class="lsg-data"><?php echo wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>
	</div>
	<?php
	return ob_get_clean();
}

function lsg_block_head( $label ) {
	?>
	<div class="lsg-block-head">
		<h2><?php echo esc_html( $label ); ?></h2>
		<span class="lsg-dots" aria-hidden="true">.......</span>
	</div>
	<?php
}

/** One case: photos side by side, Before/After buttons, title, and the two action buttons. */
function lsg_row( $c, $more_url ) {
	$has_steps = ! empty( $c['steps'] );
	$sides     = array();
	if ( $c['beforeId'] ) {
		$sides['before'] = array( $c['beforeId'], 'Before' );
	}
	if ( $c['afterId'] ) {
		$sides['after'] = array( $c['afterId'], 'After' );
	}
	?>
	<article class="lsg-row">
		<div class="lsg-pair<?php echo count( $sides ) < 2 ? ' lsg-single' : ''; ?>">
			<?php foreach ( $sides as $side => $info ) : ?>
				<div class="lsg-side">
					<button type="button" class="lsg-photo" data-lsg-case="<?php echo (int) $c['id']; ?>" data-lsg-side="<?php echo esc_attr( $side ); ?>" aria-label="<?php echo esc_attr( $info[1] . ' photo: ' . $c['title'] ); ?>">
						<?php echo wp_get_attachment_image( $info[0], 'large', false, array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
					</button>
					<button type="button" class="lsg-btn" data-lsg-case="<?php echo (int) $c['id']; ?>" data-lsg-side="<?php echo esc_attr( $side ); ?>"><?php echo esc_html( $info[1] ); ?></button>
				</div>
			<?php endforeach; ?>
		</div>
		<p class="lsg-line"><?php echo esc_html( $c['title'] ); ?></p>
		<?php if ( $has_steps || $more_url ) : ?>
			<div class="lsg-actions">
				<?php if ( $has_steps ) : ?>
					<button type="button" class="lsg-act lsg-act-steps" data-lsg-case="<?php echo (int) $c['id']; ?>">Click for Step by Step Process <?php echo lsg_arrow(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<?php endif; ?>
				<?php if ( $more_url ) : ?>
					<a class="lsg-act lsg-act-more" href="<?php echo esc_url( $more_url ); ?>" aria-label="<?php echo esc_attr( 'View more ' . $c['treatment'] ); ?>">View More <?php echo lsg_arrow(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</article>
	<?php
}
