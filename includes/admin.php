<?php
/**
 * The settings page.
 *
 * @package Osoitehaku
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'osoitehaku_admin_menu' );
add_action( 'admin_init', 'osoitehaku_register_settings' );
add_action( 'admin_enqueue_scripts', 'osoitehaku_admin_scripts' );

/**
 * Adds the page under Settings.
 */
function osoitehaku_admin_menu() {
	add_options_page( 'Osoitehaku', 'Osoitehaku', 'manage_options', 'osoitehaku', 'osoitehaku_admin_page' );
}

/**
 * Registers the form address setting.
 */
function osoitehaku_register_settings() {
	register_setting(
		'osoitehaku',
		'osoitehaku_form_url',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
}

/**
 * Loads the import script on the settings page only.
 *
 * @param string $page Current admin page.
 */
function osoitehaku_admin_scripts( $page ) {
	if ( 'settings_page_osoitehaku' !== $page ) {
		return;
	}
	wp_enqueue_script( 'osoitehaku-admin', plugins_url( 'assets/admin.js', __DIR__ ), array( 'wp-i18n' ), OSOITEHAKU_VERSION, true );
	wp_set_script_translations( 'osoitehaku-admin', 'osoitehaku' );
	wp_localize_script(
		'osoitehaku-admin',
		'osoitehakuAdmin',
		array(
			'url'        => rest_url( 'osoitehaku/v1/import/' ),
			'nonce'      => wp_create_nonce( 'wp_rest' ),
			'chunkBytes' => OSOITEHAKU_CHUNK_BYTES,
		)
	);
}

/**
 * Renders the settings page.
 */
function osoitehaku_admin_page() {
	$count    = (int) get_option( 'osoitehaku_count', 0 );
	$form_url = get_option( 'osoitehaku_form_url', '' );
	?>
	<div class="wrap">
		<h1>Osoitehaku</h1>
		<p>
			<?php esc_html_e( 'Addresses in the search:', 'osoitehaku' ); ?>
			<strong id="osoitehaku-count"><?php echo esc_html( number_format_i18n( $count ) ); ?></strong>
		</p>
		<p>
			<?php esc_html_e( 'Show the search on a page with this shortcode:', 'osoitehaku' ); ?>
			<code>[osoitehaku]</code>
		</p>

		<h2><?php esc_html_e( 'Quote form', 'osoitehaku' ); ?></h2>
		<?php if ( ! $form_url ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'The link in the popup goes nowhere until you set this.', 'osoitehaku' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'osoitehaku' ); ?>
			<label for="osoitehaku_form_url"><?php esc_html_e( 'Address of the form page', 'osoitehaku' ); ?></label><br>
			<input type="url" class="regular-text" id="osoitehaku_form_url" name="osoitehaku_form_url"
				value="<?php echo esc_attr( $form_url ); ?>" placeholder="https://">
			<?php submit_button( __( 'Save', 'osoitehaku' ), 'secondary', 'submit', false ); ?>
		</form>

		<h2><?php esc_html_e( 'Import addresses', 'osoitehaku' ); ?></h2>
		<p><?php esc_html_e( 'The new file replaces all current addresses. The old ones stay in use until the import is done.', 'osoitehaku' ); ?></p>
		<form id="osoitehaku-import">
			<p><input type="file" id="osoitehaku-file" accept=".csv,.txt,text/csv" aria-label="<?php esc_attr_e( 'CSV file', 'osoitehaku' ); ?>"></p>
			<div id="osoitehaku-options" hidden>
				<p><label><input type="checkbox" id="osoitehaku-header" checked> <?php esc_html_e( 'The first row is column names', 'osoitehaku' ); ?></label></p>
				<table class="widefat striped" style="max-width: 50em">
					<thead><tr><th><?php esc_html_e( 'Column', 'osoitehaku' ); ?></th><th><?php esc_html_e( 'First row', 'osoitehaku' ); ?></th><th><?php esc_html_e( 'Second row', 'osoitehaku' ); ?></th></tr></thead>
					<tbody id="osoitehaku-columns"></tbody>
				</table>
				<p>
					<label for="osoitehaku-format"><?php esc_html_e( 'Build each address from the columns, for example', 'osoitehaku' ); ?> <code>{1} {2}, {3} {4}</code></label><br>
					<input type="text" class="regular-text" id="osoitehaku-format" value="{1}">
				</p>
				<p><?php esc_html_e( 'Result:', 'osoitehaku' ); ?> <strong id="osoitehaku-example"></strong></p>
				<p><button class="button button-primary"><?php esc_html_e( 'Start import', 'osoitehaku' ); ?></button></p>
			</div>
		</form>
		<p><progress id="osoitehaku-progress" max="1" value="0" hidden></progress> <span id="osoitehaku-message" role="status"></span></p>
	</div>
	<?php
}
