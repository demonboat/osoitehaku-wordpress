<?php
/**
 * CSV import.
 *
 * The browser cuts the CSV into chunks of whole lines and posts them one by one,
 * so neither upload limits nor PHP time limits depend on the size of the file.
 *
 * @package Osoitehaku
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', 'osoitehaku_register_import_routes' );

/**
 * Registers the import routes, for administrators only.
 */
function osoitehaku_register_import_routes() {
	$routes = array(
		'start'  => 'osoitehaku_import_start',
		'chunk'  => 'osoitehaku_import_chunk',
		'finish' => 'osoitehaku_import_finish',
	);
	foreach ( $routes as $name => $callback ) {
		register_rest_route(
			'osoitehaku/v1',
			'/import/' . $name,
			array(
				'methods'             => 'POST',
				'callback'            => $callback,
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			)
		);
	}
}

/**
 * Describes the last database error.
 *
 * @return WP_Error
 */
function osoitehaku_db_error() {
	global $wpdb;
	return new WP_Error( 'osoitehaku_db', __( 'The database reported an error.', 'osoitehaku' ) . ' ' . $wpdb->last_error, array( 'status' => 500 ) );
}

/**
 * Starts an import with an empty table.
 *
 * @return array|WP_Error
 */
function osoitehaku_import_start() {
	global $wpdb;
	$import = osoitehaku_import_table();

	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $import ) );
	if ( false === osoitehaku_create_table( $import ) ) {
		return osoitehaku_db_error();
	}
	return array( 'ok' => true );
}

/**
 * Imports the lines in the request body.
 *
 * @param WP_REST_Request $request The request.
 * @return array|WP_Error
 */
function osoitehaku_import_chunk( WP_REST_Request $request ) {
	$delimiter = (string) $request->get_param( 'delimiter' );
	$format    = (string) $request->get_param( 'format' );

	if ( ! in_array( $delimiter, array( ',', ';', "\t", '|' ), true ) || ! preg_match( '/\{\d+\}/', $format ) ) {
		return new WP_Error( 'osoitehaku_format', __( 'Invalid delimiter or address format.', 'osoitehaku' ), array( 'status' => 400 ) );
	}

	$rows = array();
	foreach ( preg_split( '/\r\n|\n|\r/', $request->get_body() ) as $line ) {
		$address = osoitehaku_address_from_line( $line, $delimiter, $format );
		$search  = osoitehaku_normalize( $address );
		if ( '' !== $search ) {
			$rows[ $search ] = $address;
		}
	}

	foreach ( array_chunk( $rows, 1000, true ) as $batch ) {
		if ( false === osoitehaku_insert( $batch ) ) {
			return osoitehaku_db_error();
		}
	}
	return array( 'ok' => true );
}

/**
 * Builds an address from one CSV line.
 *
 * @param string $line      The line.
 * @param string $delimiter Column separator.
 * @param string $format    Address format, such as "{1} {2}".
 * @return string
 */
function osoitehaku_address_from_line( $line, $delimiter, $format ) {
	if ( '' === trim( $line ) ) {
		return '';
	}
	// Excel in Finland often saves CSV files as Windows-1252.
	if ( ! mb_check_encoding( $line, 'UTF-8' ) ) {
		$line = mb_convert_encoding( $line, 'UTF-8', 'Windows-1252' );
	}

	$columns = str_getcsv( $line, $delimiter, '"', '' );
	$address = preg_replace_callback(
		'/\{(\d+)\}/',
		function ( $matches ) use ( $columns ) {
			return trim( $columns[ (int) $matches[1] - 1 ] ?? '' );
		},
		$format
	);

	// Empty columns can leave "Katu 1 , Helsinki" or a trailing comma behind.
	$address = preg_replace( array( '/\s+/u', '/ ,/', '/,(?:\s*,)+/' ), array( ' ', ',', ',' ), $address );
	return mb_substr( trim( $address, ' ,' ), 0, OSOITEHAKU_MAX_LENGTH, 'UTF-8' );
}

/**
 * Inserts addresses. IGNORE skips duplicates, which also makes it safe to resend a chunk.
 *
 * @param array $rows Addresses, keyed by their normalized form.
 * @return int|bool
 */
function osoitehaku_insert( array $rows ) {
	global $wpdb;
	$values = array( osoitehaku_import_table() );

	foreach ( $rows as $search => $address ) {
		$values[] = (string) $search;
		$values[] = $address;
	}
	$placeholders = implode( ',', array_fill( 0, count( $rows ), '(%s,%s)' ) );

	// $placeholders holds nothing but "(%s,%s)" pairs.
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
	return $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO %i (search, address) VALUES {$placeholders}", $values ) );
}

/**
 * Swaps the imported table in.
 *
 * @return array|WP_Error
 */
function osoitehaku_import_finish() {
	global $wpdb;
	$live   = osoitehaku_table();
	$import = osoitehaku_import_table();
	$old    = $live . '_old';

	$count = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $import ) );
	if ( ! $count ) {
		return new WP_Error( 'osoitehaku_empty', __( 'No addresses were found in the file.', 'osoitehaku' ), array( 'status' => 400 ) );
	}

	osoitehaku_create_table();
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $old ) );
	if ( false === $wpdb->query( $wpdb->prepare( 'RENAME TABLE %i TO %i, %i TO %i', $live, $old, $import, $live ) ) ) {
		return osoitehaku_db_error();
	}
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $old ) );

	update_option( 'osoitehaku_count', $count, false );
	return array( 'count' => $count );
}
