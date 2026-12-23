<?php
/**
 * The public search: shortcode and REST route.
 *
 * @package Osoitehaku
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'osoitehaku', 'osoitehaku_shortcode' );
add_action( 'rest_api_init', 'osoitehaku_register_search_route' );

/**
 * Registers the search route.
 */
function osoitehaku_register_search_route() {
	register_rest_route(
		'osoitehaku/v1',
		'/search',
		array(
			'methods'             => 'GET',
			'callback'            => 'osoitehaku_search',
			'permission_callback' => '__return_true',
			'args'                => array(
				'q' => array(
					'type'      => 'string',
					'required'  => true,
					'maxLength' => OSOITEHAKU_MAX_LENGTH,
				),
			),
		)
	);
}

/**
 * Returns the first addresses that start with the given text.
 *
 * @param WP_REST_Request $request The request.
 * @return string[]
 */
function osoitehaku_search( WP_REST_Request $request ) {
	global $wpdb;
	$query  = trim( $request->get_param( 'q' ) );
	$search = osoitehaku_normalize( $query );

	if ( '' === $search || mb_strlen( $query, 'UTF-8' ) < OSOITEHAKU_MIN_LETTERS ) {
		return array();
	}

	return $wpdb->get_col(
		$wpdb->prepare(
			'SELECT address FROM %i WHERE search LIKE %s ORDER BY search LIMIT %d',
			osoitehaku_table(),
			$wpdb->esc_like( $search ) . '%',
			OSOITEHAKU_MAX_RESULTS
		)
	);
}

/**
 * Renders [osoitehaku].
 *
 * @return string
 */
function osoitehaku_shortcode() {
	$url = plugins_url( 'assets/', __DIR__ );
	wp_enqueue_style( 'osoitehaku', $url . 'search.css', array(), OSOITEHAKU_VERSION );
	wp_enqueue_script( 'osoitehaku', $url . 'search.js', array(), OSOITEHAKU_VERSION, true );

	$id = wp_unique_id( 'osoitehaku-' );
	ob_start();
	?>
	<div class="osoitehaku"
		data-url="<?php echo esc_url( rest_url( 'osoitehaku/v1/search' ) ); ?>"
		data-min-letters="<?php echo (int) OSOITEHAKU_MIN_LETTERS; ?>"
		data-not-found="<?php esc_attr_e( 'Osoitetta ei löytynyt.', 'osoitehaku' ); ?>"
		data-error="<?php esc_attr_e( 'Haku ei onnistunut. Yritä uudelleen.', 'osoitehaku' ); ?>">
		<label for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Katuosoite', 'osoitehaku' ); ?></label>
		<input id="<?php echo esc_attr( $id ); ?>" type="text" maxlength="<?php echo (int) OSOITEHAKU_MAX_LENGTH; ?>"
			autocomplete="off" autocapitalize="words" spellcheck="false"
			role="combobox" aria-autocomplete="list" aria-expanded="false"
			aria-controls="<?php echo esc_attr( $id ); ?>-list">
		<ul id="<?php echo esc_attr( $id ); ?>-list" role="listbox" aria-label="<?php esc_attr_e( 'Osoite-ehdotukset', 'osoitehaku' ); ?>" hidden></ul>
		<p class="osoitehaku-status" role="status"></p>
		<dialog aria-labelledby="<?php echo esc_attr( $id ); ?>-result">
			<p id="<?php echo esc_attr( $id ); ?>-result">
				<?php
				printf(
					/* translators: 1: the address, 2: start of the link to the form, 3: end of the link. */
					esc_html__( 'Internet-yhteys on saatavilla osoitteeseen %1$s. Pyydä tarjous %2$stästä%3$s.', 'osoitehaku' ),
					'<strong></strong>',
					'<a href="' . esc_url( get_option( 'osoitehaku_form_url', '' ) ) . '">',
					'</a>'
				);
				?>
			</p>
			<button type="button"><?php esc_html_e( 'Sulje', 'osoitehaku' ); ?></button>
		</dialog>
	</div>
	<?php
	// One line, so that wpautop has no line breaks to turn into <br>.
	return preg_replace( '/\s*\n\s*/', ' ', trim( ob_get_clean() ) );
}
