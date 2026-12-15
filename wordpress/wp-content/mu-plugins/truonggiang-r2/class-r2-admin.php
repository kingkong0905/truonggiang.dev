<?php
/**
 * Settings > Cloudflare R2: settings page, test connection and resync.
 *
 * Adapted from the gocnhakim-instagram-sync plugin. It sits under Settings, not WooCommerce.
 *
 * @package truonggiang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TRUONGGIANG_R2_Admin {

	const PAGE = 'truonggiang-r2';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_notices', array( __CLASS__, 'show_notice' ) );
		add_action( 'admin_post_truonggiang_r2_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_truonggiang_r2_test', array( __CLASS__, 'handle_test' ) );
		add_action( 'admin_post_truonggiang_r2_resync', array( __CLASS__, 'handle_resync' ) );
	}

	public static function add_menu() {
		add_options_page(
			__( 'Cloudflare R2', 'truonggiang' ),
			__( 'Cloudflare R2', 'truonggiang' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'truonggiang' ) );
		}

		$settings = TRUONGGIANG_R2::settings();
		$uploaded = count(
			get_posts(
				array(
					'post_type'      => 'attachment',
					'post_status'    => 'any',
					'meta_key'       => TRUONGGIANG_R2::UPLOADED_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin page only.
					'fields'         => 'ids',
					'posts_per_page' => -1,
					'no_found_rows'  => true,
				)
			)
		);
		$status     = TRUONGGIANG_R2::status();
		$has_key    = '' !== $settings['r2_secret_access_key'];
		$busy       = $status['waiting'] > 0;
		$last_error = TRUONGGIANG_R2::last_error();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Cloudflare R2', 'truonggiang' ); ?></h1>
			<p><?php esc_html_e( 'When this is on, every image added to the media library is uploaded to an R2 bucket when it is added, including images added in the editor. The featured photo of each project and blog post, and the Site Icon, are also uploaded when they are saved. The site serves uploaded photos from the bucket\'s public domain. Photos that are not uploaded yet keep showing from this site.', 'truonggiang' ); ?></p>
			<p><?php esc_html_e( 'You need an R2 bucket with a public custom domain, and an R2 API token with Object Read & Write permission for that bucket.', 'truonggiang' ); ?></p>

			<table class="widefat striped" style="max-width: 820px; margin-bottom: 24px;">
				<tbody>
					<tr>
						<th scope="row"><?php esc_html_e( 'Photos on R2', 'truonggiang' ); ?></th>
						<td><?php echo esc_html( (string) $uploaded ); ?></td>
					</tr>
					<?php if ( $status['total'] > 0 ) : ?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Resync', 'truonggiang' ); ?></th>
							<td>
								<?php
								printf(
									/* translators: 1: photos done, 2: photos in the resync, 3: photos waiting, 4: photos failed */
									esc_html__( '%1$d of %2$d done, %3$d waiting, %4$d failed.', 'truonggiang' ),
									(int) $status['done'],
									(int) $status['total'],
									(int) $status['waiting'],
									(int) $status['failed']
								);
								if ( $busy ) {
									echo ' ' . esc_html__( 'Background uploads run 10 photos at a time. Refresh this page to see progress.', 'truonggiang' );
								}
								if ( ! empty( $status['errors'] ) ) {
									echo '<ul style="margin: 8px 0 0 16px; list-style: disc;">';
									foreach ( $status['errors'] as $error ) {
										echo '<li>' . esc_html( $error ) . '</li>';
									}
									echo '</ul>';
								}
								?>
							</td>
						</tr>
					<?php endif; ?>
					<?php if ( ! empty( $last_error['message'] ) ) : ?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Last upload error', 'truonggiang' ); ?></th>
							<td style="color: #b32d2e;"><?php echo esc_html( $last_error['message'] ); ?></td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width: 820px;">
				<input type="hidden" name="action" value="truonggiang_r2_save">
				<?php wp_nonce_field( 'truonggiang_r2_save' ); ?>
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><?php esc_html_e( 'Cloudflare R2', 'truonggiang' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="r2_enabled" value="1" <?php checked( (int) $settings['r2_enabled'], 1 ); ?>>
									<?php esc_html_e( 'Upload project and post photos and the Site Icon to R2 when they are saved, and serve them from there', 'truonggiang' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="r2_account_id"><?php esc_html_e( 'Account ID', 'truonggiang' ); ?></label></th>
							<td>
								<input type="text" id="r2_account_id" name="r2_account_id" class="regular-text" value="<?php echo esc_attr( $settings['r2_account_id'] ); ?>" autocomplete="off">
								<p class="description"><?php esc_html_e( 'Shown on the right side of the Cloudflare dashboard home page.', 'truonggiang' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="r2_bucket"><?php esc_html_e( 'Bucket name', 'truonggiang' ); ?></label></th>
							<td>
								<input type="text" id="r2_bucket" name="r2_bucket" class="regular-text" value="<?php echo esc_attr( $settings['r2_bucket'] ); ?>" autocomplete="off">
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="r2_public_url"><?php esc_html_e( 'Public URL', 'truonggiang' ); ?></label></th>
							<td>
								<input type="url" id="r2_public_url" name="r2_public_url" class="regular-text" value="<?php echo esc_attr( $settings['r2_public_url'] ); ?>" placeholder="https://images.example.com">
								<p class="description"><?php esc_html_e( 'The custom domain connected to the bucket (R2 > bucket > Settings > Public access). No slash at the end.', 'truonggiang' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="r2_access_key_id"><?php esc_html_e( 'Access key ID', 'truonggiang' ); ?></label></th>
							<td>
								<input type="text" id="r2_access_key_id" name="r2_access_key_id" class="regular-text" value="<?php echo esc_attr( $settings['r2_access_key_id'] ); ?>" autocomplete="off">
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="r2_secret_access_key"><?php esc_html_e( 'Secret access key', 'truonggiang' ); ?></label></th>
							<td>
								<input type="password" id="r2_secret_access_key" name="r2_secret_access_key" class="regular-text" autocomplete="off" placeholder="<?php echo esc_attr( $has_key ? __( 'Leave empty to keep the saved key', 'truonggiang' ) : '' ); ?>">
								<p class="description"><?php esc_html_e( 'Shown once when the R2 API token is created. Saved in the database and never shown again.', 'truonggiang' ); ?></p>
							</td>
						</tr>
					</tbody>
				</table>
				<?php submit_button( __( 'Save settings', 'truonggiang' ) ); ?>
			</form>

			<div style="display: flex; gap: 8px; max-width: 820px;">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="truonggiang_r2_test">
					<?php wp_nonce_field( 'truonggiang_r2_test' ); ?>
					<?php submit_button( __( 'Test connection', 'truonggiang' ), 'secondary', 'submit', false ); ?>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Upload every project and post photo to R2 again? Photos are replaced in the bucket.', 'truonggiang' ) ); ?>');">
					<input type="hidden" name="action" value="truonggiang_r2_resync">
					<?php wp_nonce_field( 'truonggiang_r2_resync' ); ?>
					<?php submit_button( __( 'Resync all project and post photos and the Site Icon', 'truonggiang' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	public static function handle_save() {
		self::guard( 'truonggiang_r2_save' );

		$settings                     = TRUONGGIANG_R2::settings();
		$settings['r2_enabled']       = isset( $_POST['r2_enabled'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		$settings['r2_account_id']    = self::post_text( 'r2_account_id' );
		$settings['r2_bucket']        = self::post_text( 'r2_bucket' );
		$settings['r2_access_key_id'] = self::post_text( 'r2_access_key_id' );
		$settings['r2_public_url']    = untrailingslashit( esc_url_raw( self::post_text( 'r2_public_url' ) ) );

		$secret = self::post_text( 'r2_secret_access_key' );
		if ( '' !== $secret ) {
			$settings['r2_secret_access_key'] = $secret;
		}

		TRUONGGIANG_R2::update_settings( $settings );
		self::back( 'success', __( 'Cloudflare R2 settings saved.', 'truonggiang' ) );
	}

	public static function handle_test() {
		self::guard( 'truonggiang_r2_test' );

		$settings = TRUONGGIANG_R2::settings();
		if ( '' === $settings['r2_account_id'] || '' === $settings['r2_access_key_id'] || '' === $settings['r2_secret_access_key'] || '' === $settings['r2_bucket'] ) {
			self::back( 'error', __( 'Save the account ID, bucket, access key and secret first.', 'truonggiang' ) );
		}

		$result = TRUONGGIANG_R2::check( $settings );
		if ( is_wp_error( $result ) ) {
			self::back( 'error', $result->get_error_message() );
		}

		self::back( 'success', __( 'Connected to the R2 bucket.', 'truonggiang' ) );
	}

	public static function handle_resync() {
		self::guard( 'truonggiang_r2_resync' );

		$settings = TRUONGGIANG_R2::settings();
		if ( ! TRUONGGIANG_R2::enabled( $settings ) ) {
			self::back( 'error', __( 'Turn on R2 and save the settings first.', 'truonggiang' ) );
		}

		$queued = TRUONGGIANG_R2::start_resync();
		/* translators: %d: number of photos queued */
		self::back( 'success', sprintf( __( 'Queued %d photos. They upload in the background, 10 at a time.', 'truonggiang' ), $queued ) );
	}

	/**
	 * Shows the result of the last action on the next page view.
	 */
	public static function show_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$key    = self::notice_key();
		$notice = get_transient( $key );
		if ( ! is_array( $notice ) ) {
			return;
		}
		delete_transient( $key );

		$class = 'error' === $notice['type'] ? 'notice-error' : 'notice-success';
		printf(
			'<div class="notice %1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $class ),
			esc_html( (string) $notice['text'] )
		);
	}

	/**
	 * @param string $nonce_action Nonce action name.
	 */
	private static function guard( $nonce_action ) {
		check_admin_referer( $nonce_action );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'truonggiang' ) );
		}
	}

	/**
	 * @param string $type success or error.
	 * @param string $text Message.
	 */
	private static function back( $type, $text ) {
		set_transient(
			self::notice_key(),
			array(
				'type' => $type,
				'text' => $text,
			),
			MINUTE_IN_SECONDS
		);
		wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * @return string
	 */
	private static function notice_key() {
		return 'truonggiang_r2_notice_' . get_current_user_id();
	}

	/**
	 * @param string $key POST field name.
	 * @return string
	 */
	private static function post_text( $key ) {
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
	}
}
