<?php
/**
 * Settings > LinkedIn Share: credentials, connect and disconnect, and connection status.
 *
 * @package truonggiang_linkedin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TRUONGGIANG_LinkedIn_Settings {

	const PAGE         = 'truonggiang-linkedin';
	const OPTION       = 'truonggiang_linkedin';
	const FLASH_PREFIX = 'truonggiang_linkedin_flash_';
	const STATE_PREFIX = 'truonggiang_linkedin_state_';

	/** Used when LinkedIn does not say how long the token lasts. Their tokens last 60 days. */
	const DEFAULT_TTL = 5184000;

	/** Warn this many seconds before the token expires (seven days). */
	const WARN_WITHIN = 604800;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_handle_callback' ) );
		add_action( 'admin_post_truonggiang_linkedin_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_truonggiang_linkedin_connect', array( __CLASS__, 'handle_connect' ) );
		add_action( 'admin_post_truonggiang_linkedin_disconnect', array( __CLASS__, 'handle_disconnect' ) );
		add_action( 'admin_notices', array( __CLASS__, 'show_notices' ) );
	}

	public static function add_menu() {
		add_options_page(
			__( 'LinkedIn Share', 'truonggiang-linkedin' ),
			__( 'LinkedIn Share', 'truonggiang-linkedin' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Saved settings with defaults. The access token is kept here too, so it is never autoloaded.
	 *
	 * @return array
	 */
	public static function settings() {
		return wp_parse_args(
			get_option( self::OPTION, array() ),
			array(
				'client_id'     => '',
				'client_secret' => '',
				'auto_share'    => true,
				'post_prompt'   => '',
				'access_token'  => '',
				'expires_at'    => 0,
				'person_urn'    => '',
				'name'          => '',
			)
		);
	}

	/**
	 * The prompt Gemini follows when it writes the post. The saved prompt, or the default when none is saved.
	 *
	 * @return string
	 */
	public static function post_prompt() {
		$prompt = trim( (string) self::settings()['post_prompt'] );
		return '' !== $prompt ? $prompt : self::default_post_prompt();
	}

	/**
	 * The built-in prompt. {title} is replaced by the post title, {article} by the article text and {max_chars} by the
	 * length limit. The placeholders are filled in when Gemini is called.
	 *
	 * @return string
	 */
	public static function default_post_prompt() {
		return implode(
			"\n",
			array(
				'You write the LinkedIn post that shares a blog article on the author\'s LinkedIn profile. People read the post on LinkedIn, so it must give the main points of the article on its own.',
				'',
				'Rules:',
				'- Write in the same language as the article.',
				'- Plain text only: no markdown, no headings, no bold, no links, no hashtags, no emoji.',
				'- Start with a hook. Then give the key points, or what the reader will learn.',
				'- Use short paragraphs with a blank line between them. A list item starts with "- ".',
				'- Do not repeat the title. Do not write a link; one is added after your text.',
				'- At most {max_chars} characters, spaces included.',
				'',
				'Reply with the post text only: no title, no preface, and no quotation marks around it.',
				'',
				'Title: {title}',
				'',
				'Article:',
				'{article}',
			)
		);
	}

	/**
	 * The client secret from wp-config.php if defined there, otherwise from the settings page.
	 *
	 * @return string
	 */
	public static function client_secret() {
		if ( self::secret_in_config() ) {
			return (string) TRUONGGIANG_LINKEDIN_CLIENT_SECRET;
		}
		return (string) self::settings()['client_secret'];
	}

	public static function secret_in_config() {
		return defined( 'TRUONGGIANG_LINKEDIN_CLIENT_SECRET' ) && '' !== (string) TRUONGGIANG_LINKEDIN_CLIENT_SECRET;
	}

	/**
	 * The callback URL. It must match the Redirect URL registered on the LinkedIn app exactly.
	 *
	 * LinkedIn ignores query parameters on registered redirect URLs, so this is the bare path with none.
	 * The return is recognised by the state saved when the flow started.
	 *
	 * @return string
	 */
	public static function redirect_uri() {
		return admin_url( 'options-general.php' );
	}

	/**
	 * The stored connection, or the reason there is none.
	 *
	 * @param int $now Timestamp to check expiry against. Zero means now.
	 * @return array{access_token: string, person_urn: string}|WP_Error
	 */
	public static function connection( $now = 0 ) {
		$now      = $now ? (int) $now : time();
		$settings = self::settings();

		if ( '' === $settings['access_token'] || '' === $settings['person_urn'] ) {
			return new WP_Error( 'not_connected', __( 'LinkedIn is not connected yet.', 'truonggiang-linkedin' ) );
		}
		if ( (int) $settings['expires_at'] <= $now ) {
			return new WP_Error( 'token_expired', __( 'The LinkedIn connection has expired. Connect again on the LinkedIn Share settings page.', 'truonggiang-linkedin' ) );
		}

		return array(
			'access_token' => (string) $settings['access_token'],
			'person_urn'   => (string) $settings['person_urn'],
		);
	}

	/**
	 * True when the Client ID and Secret are filled in and the member is connected with a token that has not expired.
	 *
	 * @return bool
	 */
	public static function is_ready() {
		$settings = self::settings();
		if ( '' === $settings['client_id'] || '' === self::client_secret() ) {
			return false;
		}
		return ! is_wp_error( self::connection() );
	}

	/**
	 * Finish the OAuth flow: check the state, exchange the code, look up the member and store the connection.
	 *
	 * @param string $code           Authorization code from LinkedIn.
	 * @param string $given_state    State LinkedIn sent back.
	 * @param string $expected_state State saved when the flow started.
	 * @return string|WP_Error Name of the connected member on success.
	 */
	public static function complete_connection( $code, $given_state, $expected_state ) {
		if ( '' === (string) $expected_state || ! hash_equals( (string) $expected_state, (string) $given_state ) ) {
			return new WP_Error( 'bad_state', __( 'The LinkedIn sign-in could not be verified. Please try again.', 'truonggiang-linkedin' ) );
		}
		if ( '' === (string) $code ) {
			return new WP_Error( 'no_code', __( 'LinkedIn did not return an authorization code.', 'truonggiang-linkedin' ) );
		}

		$settings = self::settings();
		$secret   = self::client_secret();
		if ( '' === $settings['client_id'] || '' === $secret ) {
			return new WP_Error( 'no_credentials', __( 'Save the Client ID and Client Secret first.', 'truonggiang-linkedin' ) );
		}

		$token = TRUONGGIANG_LinkedIn_Api::exchange_code( (string) $code, $settings['client_id'], $secret, self::redirect_uri() );
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$member = TRUONGGIANG_LinkedIn_Api::fetch_member( $token['access_token'] );
		if ( is_wp_error( $member ) ) {
			return $member;
		}

		$ttl                      = ! empty( $token['expires_in'] ) ? (int) $token['expires_in'] : self::DEFAULT_TTL;
		$settings['access_token'] = $token['access_token'];
		$settings['expires_at']   = time() + $ttl;
		$settings['person_urn']   = 'urn:li:person:' . $member['sub'];
		$settings['name']         = $member['name'];
		update_option( self::OPTION, $settings, false );

		return '' !== $member['name'] ? $member['name'] : __( 'your account', 'truonggiang-linkedin' );
	}

	/**
	 * LinkedIn sends the member back to the options page with code (or error) and state. The return only counts
	 * when a sign-in is pending for this user, so ordinary admin visits are left alone.
	 */
	public static function maybe_handle_callback() {
		$returned = '' !== self::param( 'state' ) && ( '' !== self::param( 'code' ) || '' !== self::param( 'error' ) );
		if ( ! $returned || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$user_id  = get_current_user_id();
		$expected = (string) get_transient( self::STATE_PREFIX . $user_id );
		if ( '' === $expected ) {
			return;
		}
		delete_transient( self::STATE_PREFIX . $user_id );

		if ( '' !== self::param( 'error' ) ) {
			$reason = '' !== self::param( 'error_description' ) ? self::param( 'error_description' ) : self::param( 'error' );
			self::flash( 'error', sprintf( /* translators: %s: reason LinkedIn gave */ __( 'LinkedIn sign-in was not completed: %s', 'truonggiang-linkedin' ), $reason ) );
		} else {
			$result = self::complete_connection( self::param( 'code' ), self::param( 'state' ), $expected );
			if ( is_wp_error( $result ) ) {
				self::flash( 'error', $result->get_error_message() );
			} else {
				self::flash( 'success', sprintf( /* translators: %s: member name */ __( 'Connected to LinkedIn as %s.', 'truonggiang-linkedin' ), $result ) );
			}
		}

		self::back();
	}

	public static function handle_connect() {
		self::guard( 'truonggiang_linkedin_connect' );

		$settings = self::settings();
		if ( '' === $settings['client_id'] || '' === self::client_secret() ) {
			self::flash( 'error', __( 'Save the Client ID and Client Secret before connecting.', 'truonggiang-linkedin' ) );
			self::back();
		}

		$state = wp_generate_password( 40, false );
		set_transient( self::STATE_PREFIX . get_current_user_id(), $state, 10 * MINUTE_IN_SECONDS );

		wp_redirect( TRUONGGIANG_LinkedIn_Api::authorize_url( $settings['client_id'], self::redirect_uri(), $state ) );
		exit;
	}

	public static function handle_save() {
		self::guard( 'truonggiang_linkedin_save' );

		$settings              = self::settings();
		$settings['client_id'] = sanitize_text_field( wp_unslash( $_POST['client_id'] ?? '' ) );

		$secret = isset( $_POST['client_secret'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['client_secret'] ) ) ) : '';
		if ( '' !== $secret && ! self::secret_in_config() ) {
			$settings['client_secret'] = $secret;
		}

		$settings['auto_share'] = ! empty( $_POST['auto_share'] );

		// The prompt is saved only when it differs from the default, so later changes to the default still apply.
		$prompt                  = trim( str_replace( "\r\n", "\n", sanitize_textarea_field( wp_unslash( $_POST['post_prompt'] ?? '' ) ) ) );
		$settings['post_prompt'] = $prompt === self::default_post_prompt() ? '' : $prompt;
		update_option( self::OPTION, $settings, false );

		self::flash( 'success', __( 'LinkedIn settings saved.', 'truonggiang-linkedin' ) );
		self::back();
	}

	public static function handle_disconnect() {
		self::guard( 'truonggiang_linkedin_disconnect' );

		$settings                 = self::settings();
		$settings['access_token'] = '';
		$settings['expires_at']   = 0;
		$settings['person_urn']   = '';
		$settings['name']         = '';
		update_option( self::OPTION, $settings, false );

		self::flash( 'success', __( 'Disconnected from LinkedIn.', 'truonggiang-linkedin' ) );
		self::back();
	}

	public static function flash( $type, $message ) {
		set_transient(
			self::FLASH_PREFIX . get_current_user_id(),
			array(
				'type'    => $type,
				'message' => (string) $message,
			),
			5 * MINUTE_IN_SECONDS
		);
	}

	public static function show_notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$flash = self::pop_flash();
		if ( $flash ) {
			printf(
				'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
				'success' === $flash['type'] ? 'success' : 'error',
				esc_html( $flash['message'] )
			);
		}

		$settings = self::settings();
		if ( $settings['auto_share'] && '' !== $settings['access_token'] ) {
			$left = (int) $settings['expires_at'] - time();
			if ( $left <= self::WARN_WITHIN ) {
				$message = $left <= 0
					? __( 'The LinkedIn connection has expired, so new posts are not being shared. Connect LinkedIn again.', 'truonggiang-linkedin' )
					: sprintf(
						/* translators: %s: date */
						__( 'The LinkedIn connection expires on %s. Connect LinkedIn again before then so new posts keep sharing.', 'truonggiang-linkedin' ),
						date_i18n( get_option( 'date_format' ), (int) $settings['expires_at'] )
					);
				printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html( $message ) );
			}
		}

		$last = TRUONGGIANG_LinkedIn_Share::last_result();
		if ( ! empty( $last ) && empty( $last['ok'] ) ) {
			printf(
				'<div class="notice notice-warning"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: 1: post title, 2: error message */
						__( 'The last LinkedIn share failed for "%1$s": %2$s', 'truonggiang-linkedin' ),
						(string) ( $last['title'] ?? '' ),
						(string) ( $last['message'] ?? '' )
					)
				)
			);
		}
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'truonggiang-linkedin' ) );
		}

		$settings      = self::settings();
		$connected     = ! is_wp_error( self::connection() );
		$last          = TRUONGGIANG_LinkedIn_Share::last_result();
		$action_url    = admin_url( 'admin-post.php' );
		$connect_url   = wp_nonce_url( admin_url( 'admin-post.php?action=truonggiang_linkedin_connect' ), 'truonggiang_linkedin_connect' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'LinkedIn Share', 'truonggiang-linkedin' ); ?></h1>
			<p><?php esc_html_e( 'When a blog post is published, it is posted to your LinkedIn profile with its text, its featured image when it has one, and a link back to the post.', 'truonggiang-linkedin' ); ?></p>

			<h2><?php esc_html_e( 'Setup', 'truonggiang-linkedin' ); ?></h2>
			<ol>
				<li><?php esc_html_e( 'In the LinkedIn developer portal, create an app and link it to a LinkedIn Company Page.', 'truonggiang-linkedin' ); ?></li>
				<li><?php esc_html_e( 'On the Products tab, request "Share on LinkedIn" and "Sign In with LinkedIn using OpenID Connect".', 'truonggiang-linkedin' ); ?></li>
				<li><?php esc_html_e( 'On the Auth tab, add the Redirect URL shown below. Copy the Client ID and Client Secret into this page.', 'truonggiang-linkedin' ); ?></li>
				<li><?php esc_html_e( 'Save, then click Connect LinkedIn and approve access.', 'truonggiang-linkedin' ); ?></li>
			</ol>

			<h2><?php esc_html_e( 'Credentials', 'truonggiang-linkedin' ); ?></h2>
			<form method="post" action="<?php echo esc_url( $action_url ); ?>">
				<?php wp_nonce_field( 'truonggiang_linkedin_save' ); ?>
				<input type="hidden" name="action" value="truonggiang_linkedin_save">
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="truonggiang_linkedin_client_id"><?php esc_html_e( 'Client ID', 'truonggiang-linkedin' ); ?></label></th>
						<td><input type="text" class="regular-text" id="truonggiang_linkedin_client_id" name="client_id" value="<?php echo esc_attr( $settings['client_id'] ); ?>" autocomplete="off"></td>
					</tr>
					<tr>
						<th scope="row"><label for="truonggiang_linkedin_client_secret"><?php esc_html_e( 'Client Secret', 'truonggiang-linkedin' ); ?></label></th>
						<td>
							<?php if ( self::secret_in_config() ) : ?>
								<p class="description"><?php esc_html_e( 'Set in wp-config.php.', 'truonggiang-linkedin' ); ?></p>
							<?php else : ?>
								<input type="password" class="regular-text" id="truonggiang_linkedin_client_secret" name="client_secret" value="" autocomplete="new-password" placeholder="<?php echo esc_attr( '' !== $settings['client_secret'] ? __( 'Saved. Leave blank to keep it.', 'truonggiang-linkedin' ) : '' ); ?>">
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Redirect URL', 'truonggiang-linkedin' ); ?></th>
						<td>
							<input type="text" class="large-text code" readonly value="<?php echo esc_attr( self::redirect_uri() ); ?>">
							<p class="description"><?php esc_html_e( 'Add this exact URL under Auth > Redirect URLs in your LinkedIn app.', 'truonggiang-linkedin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Auto share', 'truonggiang-linkedin' ); ?></th>
						<td>
							<label><input type="checkbox" name="auto_share" value="1" <?php checked( (bool) $settings['auto_share'] ); ?>> <?php esc_html_e( 'Share each post when it is first published', 'truonggiang-linkedin' ); ?></label>
							<p class="description"><?php esc_html_e( 'Posts that were already published are not shared automatically. Use "Share to LinkedIn" in the Posts list for those.', 'truonggiang-linkedin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="truonggiang_linkedin_post_prompt"><?php esc_html_e( 'Post prompt', 'truonggiang-linkedin' ); ?></label></th>
						<td>
							<textarea class="large-text code" rows="16" id="truonggiang_linkedin_post_prompt" name="post_prompt" <?php disabled( ! TRUONGGIANG_Gemini_Settings::is_valid() ); ?>><?php echo esc_textarea( self::post_prompt() ); ?></textarea>
							<?php if ( TRUONGGIANG_Gemini_Settings::is_valid() ) : ?>
								<p class="description"><?php esc_html_e( 'The instructions Gemini follows when it writes the LinkedIn post. {title} is replaced by the post title, {article} by the article text and {max_chars} by the length limit. If there is no {article}, the article is added at the end. Clear the box and save to go back to the default.', 'truonggiang-linkedin' ); ?></p>
							<?php else : ?>
								<p class="description">
									<?php
									printf(
										/* translators: %s: link to the Gemini settings page */
										esc_html__( 'The prompt can be edited once Gemini has an API key and a model. Set them on %s.', 'truonggiang-linkedin' ),
										'<a href="' . esc_url( admin_url( 'options-general.php?page=' . TRUONGGIANG_Gemini_Settings::PAGE ) ) . '">' . esc_html__( 'Settings > Gemini', 'truonggiang-linkedin' ) . '</a>'
									);
									?>
								</p>
							<?php endif; ?>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save settings', 'truonggiang-linkedin' ), 'primary', 'submit', false ); ?>
			</form>

			<h2><?php esc_html_e( 'Connection', 'truonggiang-linkedin' ); ?></h2>
			<?php if ( $connected ) : ?>
				<p>
					<?php
					printf(
						/* translators: 1: member name, 2: expiry date */
						esc_html__( 'Connected as %1$s. The connection expires on %2$s. LinkedIn does not renew it automatically, so connect again before then.', 'truonggiang-linkedin' ),
						esc_html( $settings['name'] ),
						esc_html( date_i18n( get_option( 'date_format' ), (int) $settings['expires_at'] ) )
					);
					?>
				</p>
				<form method="post" action="<?php echo esc_url( $action_url ); ?>">
					<?php wp_nonce_field( 'truonggiang_linkedin_disconnect' ); ?>
					<input type="hidden" name="action" value="truonggiang_linkedin_disconnect">
					<?php submit_button( __( 'Disconnect', 'truonggiang-linkedin' ), 'secondary', 'submit', false ); ?>
				</form>
			<?php else : ?>
				<p><?php esc_html_e( 'Not connected.', 'truonggiang-linkedin' ); ?></p>
				<p><a class="button button-primary" href="<?php echo esc_url( $connect_url ); ?>"><?php esc_html_e( 'Connect LinkedIn', 'truonggiang-linkedin' ); ?></a></p>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Last share', 'truonggiang-linkedin' ); ?></h2>
			<?php if ( empty( $last ) ) : ?>
				<p><?php esc_html_e( 'No posts have been shared yet.', 'truonggiang-linkedin' ); ?></p>
			<?php elseif ( ! empty( $last['ok'] ) ) : ?>
				<p>
					<?php
					printf(
						/* translators: 1: post title, 2: date and time */
						esc_html__( 'Shared "%1$s" on %2$s.', 'truonggiang-linkedin' ),
						esc_html( (string) $last['title'] ),
						esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $last['time'] ) )
					);
					?>
				</p>
				<?php if ( ! empty( $last['note'] ) ) : ?>
					<p class="description"><?php echo esc_html( (string) $last['note'] ); ?></p>
				<?php endif; ?>
			<?php else : ?>
				<p>
					<?php
					printf(
						/* translators: 1: post title, 2: date and time, 3: error message */
						esc_html__( 'Failed for "%1$s" on %2$s: %3$s', 'truonggiang-linkedin' ),
						esc_html( (string) $last['title'] ),
						esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $last['time'] ) ),
						esc_html( (string) $last['message'] )
					);
					?>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Check the nonce and capability for a form or link handler, then return a 403 page if it fails.
	 *
	 * @param string $nonce_action Nonce action name.
	 */
	private static function guard( $nonce_action ) {
		check_admin_referer( $nonce_action );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'truonggiang-linkedin' ) );
		}
	}

	private static function back() {
		wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE ) );
		exit;
	}

	private static function param( $key ) {
		return isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	}

	/**
	 * @return array{type: string, message: string}|null
	 */
	private static function pop_flash() {
		$key   = self::FLASH_PREFIX . get_current_user_id();
		$flash = get_transient( $key );
		delete_transient( $key );
		return is_array( $flash ) ? $flash : null;
	}
}
