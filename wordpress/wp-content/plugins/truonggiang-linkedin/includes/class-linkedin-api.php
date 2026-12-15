<?php
/**
 * LinkedIn HTTP calls: the OAuth code exchange, the member lookup and creating a post.
 *
 * Follows LinkedIn's 3-legged OAuth guide and the Posts API (POST /rest/posts).
 *
 * @package truonggiang_linkedin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TRUONGGIANG_LinkedIn_Api {

	const AUTH_URL     = 'https://www.linkedin.com/oauth/v2/authorization';
	const TOKEN_URL    = 'https://www.linkedin.com/oauth/v2/accessToken';
	const USERINFO_URL = 'https://api.linkedin.com/v2/userinfo';
	const POSTS_URL    = 'https://api.linkedin.com/rest/posts';

	/**
	 * w_member_social lets the app post for the member (the "Share on LinkedIn" product). openid and profile
	 * identify the member (the "Sign In with LinkedIn using OpenID Connect" product).
	 */
	const SCOPES = 'openid profile w_member_social';

	/**
	 * Marketing API version in YYYYMM. Every Posts API call must send it. LinkedIn retires versions about a year
	 * after release, so bump this when the version stops working.
	 */
	const API_VERSION = '202611';

	/**
	 * URL the member is sent to in order to approve the app.
	 *
	 * @param string $client_id    App Client ID.
	 * @param string $redirect_uri Must match the Redirect URL registered on the app.
	 * @param string $state        Random value checked when LinkedIn sends the member back.
	 * @return string
	 */
	public static function authorize_url( $client_id, $redirect_uri, $state ) {
		return add_query_arg(
			array(
				'response_type' => 'code',
				'client_id'     => $client_id,
				'redirect_uri'  => $redirect_uri,
				'state'         => $state,
				'scope'         => self::SCOPES,
			),
			self::AUTH_URL
		);
	}

	/**
	 * Swap the authorization code for an access token. Tokens last 60 days and no refresh token is issued
	 * to apps like this one, so the member has to connect again when it expires.
	 *
	 * @return array{access_token: string, expires_in: int}|WP_Error
	 */
	public static function exchange_code( $code, $client_id, $client_secret, $redirect_uri ) {
		$response = wp_remote_post(
			self::TOKEN_URL,
			array(
				'timeout' => 15,
				'headers' => array( 'Content-Type' => 'application/x-www-form-urlencoded' ),
				'body'    => array(
					'grant_type'    => 'authorization_code',
					'code'          => $code,
					'client_id'     => $client_id,
					'client_secret' => $client_secret,
					'redirect_uri'  => $redirect_uri,
				),
			)
		);

		$data = self::decode( $response, 200 );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( empty( $data['access_token'] ) ) {
			return new WP_Error( 'linkedin_no_token', __( 'LinkedIn did not return an access token.', 'truonggiang-linkedin' ) );
		}

		return array(
			'access_token' => (string) $data['access_token'],
			'expires_in'   => (int) ( $data['expires_in'] ?? 0 ),
		);
	}

	/**
	 * Look up the signed-in member. The sub claim is the ID used in the author URN urn:li:person:{sub}.
	 *
	 * @return array{sub: string, name: string}|WP_Error
	 */
	public static function fetch_member( $access_token ) {
		$response = wp_remote_get(
			self::USERINFO_URL,
			array(
				'timeout' => 15,
				'headers' => array( 'Authorization' => 'Bearer ' . $access_token ),
			)
		);

		$data = self::decode( $response, 200 );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( empty( $data['sub'] ) ) {
			return new WP_Error( 'linkedin_no_sub', __( 'LinkedIn did not return a member ID.', 'truonggiang-linkedin' ) );
		}

		return array(
			'sub'  => (string) $data['sub'],
			'name' => (string) ( $data['name'] ?? '' ),
		);
	}

	/**
	 * Publish a text post to the member's feed.
	 *
	 * @param string $access_token Bearer token.
	 * @param string $author_urn   urn:li:person:{id}.
	 * @param string $commentary   Post text.
	 * @return string|WP_Error The new post's URN (x-restli-id).
	 */
	public static function create_post( $access_token, $author_urn, $commentary ) {
		$body = array(
			'author'                    => $author_urn,
			'commentary'                => $commentary,
			'visibility'                => 'PUBLIC',
			'distribution'              => array(
				'feedDistribution'               => 'MAIN_FEED',
				'targetEntities'                 => array(),
				'thirdPartyDistributionChannels' => array(),
			),
			'lifecycleState'            => 'PUBLISHED',
			'isReshareDisabledByAuthor' => false,
		);

		$response = wp_remote_post(
			self::POSTS_URL,
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization'             => 'Bearer ' . $access_token,
					'Content-Type'              => 'application/json',
					'LinkedIn-Version'          => self::API_VERSION,
					'X-Restli-Protocol-Version' => '2.0.0',
				),
				'body'    => wp_json_encode( $body ),
			)
		);

		$data = self::decode( $response, 201 );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$urn = wp_remote_retrieve_header( $response, 'x-restli-id' );
		if ( is_array( $urn ) ) {
			$urn = reset( $urn );
		}
		$urn = (string) $urn;

		if ( '' === $urn ) {
			return new WP_Error( 'linkedin_no_urn', __( 'LinkedIn accepted the post but did not return its ID.', 'truonggiang-linkedin' ) );
		}

		return $urn;
	}

	/**
	 * Turn an HTTP response into an array, or a WP_Error with LinkedIn's message.
	 *
	 * @param array|WP_Error $response Response from wp_remote_*.
	 * @param int            $expected Status code that means success.
	 * @return array|WP_Error
	 */
	private static function decode( $response, $expected ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$data = is_array( $data ) ? $data : array();

		if ( $code !== $expected ) {
			$message = $data['error_description'] ?? $data['message'] ?? $data['error'] ?? '';
			if ( ! is_string( $message ) || '' === $message ) {
				$message = 'HTTP ' . $code;
			}
			return new WP_Error( 'linkedin_http', $message, array( 'status' => $code ) );
		}

		return $data;
	}
}
