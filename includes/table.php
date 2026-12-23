<?php
/**
 * The address table.
 *
 * @package Osoitehaku
 */

defined( 'ABSPATH' ) || exit;

/**
 * Name of the table that the search reads.
 *
 * @return string
 */
function osoitehaku_table() {
	global $wpdb;
	return $wpdb->prefix . 'osoitehaku';
}

/**
 * Name of the table that imports are written to, so the live search keeps working meanwhile.
 *
 * @return string
 */
function osoitehaku_import_table() {
	return osoitehaku_table() . '_import';
}

/**
 * Creates an address table.
 *
 * "search" is the normalized address. As the primary key it keeps rows sorted
 * for prefix lookups and makes duplicate addresses impossible.
 * The binary collation matters: other ones treat ä and a as the same letter.
 *
 * @param string $table Table name, the live table by default.
 * @return bool
 */
function osoitehaku_create_table( $table = '' ) {
	global $wpdb;

	// WordPress passes a boolean here when the plugin is activated.
	$table = is_string( $table ) && $table ? $table : osoitehaku_table();

	return $wpdb->query(
		$wpdb->prepare(
			'CREATE TABLE IF NOT EXISTS %i (
				search VARCHAR(%d) NOT NULL,
				address VARCHAR(%d) NOT NULL,
				PRIMARY KEY (search)
			) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin',
			$table,
			OSOITEHAKU_MAX_LENGTH,
			OSOITEHAKU_MAX_LENGTH
		)
	);
}

/**
 * Turns "Hämeentie 5 A,  00530 Helsinki" into "hämeentie 5 a 00530 helsinki".
 *
 * @param string $text Address or search text.
 * @return string
 */
function osoitehaku_normalize( $text ) {
	$text = mb_strtolower( $text, 'UTF-8' );
	$text = preg_replace( '/[\s,.;]+/u', ' ', $text );
	return mb_substr( trim( (string) $text ), 0, OSOITEHAKU_MAX_LENGTH, 'UTF-8' );
}
