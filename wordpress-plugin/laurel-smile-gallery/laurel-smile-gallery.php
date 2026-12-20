<?php
/**
 * Plugin Name:       Laurel Smile Gallery
 * Description:       Before-and-after Smile Gallery: featured cases, a step-by-step pop-up for each case, and a list per treatment. Place it on a page with [smile_gallery].
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Laurel Smile Dentistry
 * License:           GPL-2.0-or-later
 * Text Domain:       laurel-smile-gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LSG_VERSION', '1.0.0' );
define( 'LSG_DIR', plugin_dir_path( __FILE__ ) );
define( 'LSG_URL', plugin_dir_url( __FILE__ ) );

require_once LSG_DIR . 'includes/content.php';
require_once LSG_DIR . 'includes/import.php';
require_once LSG_DIR . 'includes/admin.php';
require_once LSG_DIR . 'includes/shortcode.php';

register_activation_hook( __FILE__, 'lsg_activate' );

/** On activation: register the case type and point the admin to the one-click import. */
function lsg_activate() {
	lsg_register_content();
	update_option( 'lsg_show_import_notice', 1 );
}

// Deleting the plugin deliberately leaves the cases and photos on the site (there is no uninstall.php),
// so nothing is lost by accident. They can be removed by hand under Smile Gallery and Media.
