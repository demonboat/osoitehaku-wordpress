<?php
/**
 * Plugin Name: Osoitehaku
 * Description: Address search for internet availability. Import a CSV, then put [osoitehaku] on any page.
 * Version: 1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: demonboat
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: osoitehaku
 *
 * @package Osoitehaku
 */

defined( 'ABSPATH' ) || exit;

const OSOITEHAKU_VERSION     = '1.0.0';
const OSOITEHAKU_MIN_LETTERS = 7;
const OSOITEHAKU_MAX_RESULTS = 8;
const OSOITEHAKU_MAX_LENGTH  = 190; // Longest value that fits an index on every MySQL version.
const OSOITEHAKU_CHUNK_BYTES = 524288; // Stays below the default upload limits of PHP and nginx.

require __DIR__ . '/includes/table.php';
require __DIR__ . '/includes/import.php';
require __DIR__ . '/includes/search.php';

if ( is_admin() ) {
	require __DIR__ . '/includes/admin.php';
}

register_activation_hook( __FILE__, 'osoitehaku_create_table' );
