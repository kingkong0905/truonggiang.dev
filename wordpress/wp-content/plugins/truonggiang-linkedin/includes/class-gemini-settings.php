<?php
/**
 * Settings > Gemini: the Google Gemini API key and model. They are kept apart from the LinkedIn settings, in their own
 * option, so the two pages do not share anything.
 *
 * @package truonggiang_linkedin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TRUONGGIANG_Gemini_Settings {

	const PAGE   = 'truonggiang-gemini';
	const OPTION = 'truonggiang_gemini';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_post_truonggiang_gemini_save', array( __CLASS__, 'handle_save' ) );
	}

	public static function add_menu() {
		add_options_page(
			__( 'Gemini', 'truonggiang-linkedin' ),
			__( 'Gemini', 'truonggiang-linkedin' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Saved Gemini settings with defaults. Not autoloaded.
	 *
	 * @return array{api_key: string, model: string}
	 */
	public static function settings() {
		return wp_parse_args(
			get_option( self::OPTION, array() ),
			array(
				'api_key' => '',
				'model'   => '',
			)
		);
	}

	/**
	 * True when the key is defined in wp-config.php. That key is used in preference to the one saved on this page.
	 *
	 * @return bool
	 */
	public static function key_in_config() {
		return defined( 'TRUONGGIANG_GEMINI_API_KEY' ) && '' !== (string) TRUONGGIANG_GEMINI_API_KEY;
	}

	/**
	 * True when Gemini has an API key, in wp-config.php or saved here. A blank model is fine: the default model is used
	 * (TRUONGGIANG_LinkedIn_Gemini::model()), so the key alone is enough for Gemini to write the post.
	 *
	 * @return bool
	 */
	public static function is_valid() {
		$settings = self::settings();
		$key      = self::key_in_config() ? (string) TRUONGGIANG_GEMINI_API_KEY : (string) $settings['api_key'];
		return '' !== trim( $key );
	}

	public static function handle_save() {
		check_admin_referer( 'truonggiang_gemini_save' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'truonggiang-linkedin' ) );
		}

		$settings = self::settings();

		$key = isset( $_POST['api_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) ) : '';
		if ( '' !== $key && ! self::key_in_config() ) {
			$settings['api_key'] = $key;
		}
		$settings['model'] = sanitize_text_field( wp_unslash( $_POST['model'] ?? '' ) );

		update_option( self::OPTION, $settings, false );

		wp_safe_redirect( add_query_arg( 'saved', '1', admin_url( 'options-general.php?page=' . self::PAGE ) ) );
		exit;
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'truonggiang-linkedin' ) );
		}

		$settings = self::settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Gemini', 'truonggiang-linkedin' ); ?></h1>
			<p><?php esc_html_e( 'Google Gemini writes the LinkedIn post text from each blog post. These settings are used only for that. They are separate from the LinkedIn settings.', 'truonggiang-linkedin' ); ?></p>

			<?php if ( isset( $_GET['saved'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Gemini settings saved.', 'truonggiang-linkedin' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'truonggiang_gemini_save' ); ?>
				<input type="hidden" name="action" value="truonggiang_gemini_save">
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="truonggiang_gemini_api_key"><?php esc_html_e( 'API key', 'truonggiang-linkedin' ); ?></label></th>
						<td>
							<?php if ( self::key_in_config() ) : ?>
								<p class="description"><?php esc_html_e( 'Set in wp-config.php.', 'truonggiang-linkedin' ); ?></p>
							<?php else : ?>
								<input type="password" class="regular-text" id="truonggiang_gemini_api_key" name="api_key" value="" autocomplete="new-password" placeholder="<?php echo esc_attr( '' !== $settings['api_key'] ? __( 'Saved. Leave blank to keep it.', 'truonggiang-linkedin' ) : '' ); ?>">
								<p class="description"><?php esc_html_e( 'Create a key in Google AI Studio.', 'truonggiang-linkedin' ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="truonggiang_gemini_model"><?php esc_html_e( 'Model', 'truonggiang-linkedin' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="truonggiang_gemini_model" name="model" value="<?php echo esc_attr( $settings['model'] ); ?>" placeholder="<?php echo esc_attr( TRUONGGIANG_LinkedIn_Gemini::DEFAULT_MODEL ); ?>">
							<p class="description"><?php esc_html_e( 'Leave blank to use the default model.', 'truonggiang-linkedin' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save settings', 'truonggiang-linkedin' ), 'primary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}
}
