<?php
/**
 * Google Gemini: writes the LinkedIn post text for a blog post. Gemini keeps the text short enough for LinkedIn, so
 * the article is not cut in code.
 *
 * The key and model come from Settings > Gemini (TRUONGGIANG_Gemini_Settings). The key in wp-config.php
 * (TRUONGGIANG_GEMINI_API_KEY) is used first when it is defined. Requests go to the generateContent endpoint, with the
 * key in the x-goog-api-key header.
 *
 * @package truonggiang_linkedin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TRUONGGIANG_LinkedIn_Gemini {

	const API = 'https://generativelanguage.googleapis.com/v1beta';

	/** Used when Settings > Gemini has no model. If Google answers 404 for it, the model has been retired: set another. */
	const DEFAULT_MODEL = 'gemini-2.5-flash';

	/** Longest text Gemini is asked to write, in characters. The title, the link and any escapes are added on top. */
	const POST_CHARS = 2000;

	/**
	 * @return string
	 */
	public static function api_key() {
		if ( TRUONGGIANG_Gemini_Settings::key_in_config() ) {
			return (string) TRUONGGIANG_GEMINI_API_KEY;
		}
		return (string) TRUONGGIANG_Gemini_Settings::settings()['api_key'];
	}

	/**
	 * @return string
	 */
	public static function model() {
		$model = trim( (string) TRUONGGIANG_Gemini_Settings::settings()['model'] );
		return '' !== $model ? $model : self::DEFAULT_MODEL;
	}

	public static function is_configured() {
		return '' !== self::api_key();
	}

	/**
	 * Asks Gemini for the post text: a summary of the article that gives its key points, in the article's language.
	 *
	 * @param string $title   Article title.
	 * @param string $article Article text as plain text.
	 * @return string|WP_Error Post text, without the title and the link. The share adds those.
	 */
	public static function write_post( $title, $article ) {
		$key = self::api_key();
		if ( '' === $key ) {
			return new WP_Error( 'gemini_not_configured', __( 'The Gemini API key is not set. Add it on the Settings > Gemini page or in wp-config.php.', 'truonggiang-linkedin' ) );
		}

		$prompt = "You write the LinkedIn post that shares a blog article on the author's LinkedIn profile. People read the post on LinkedIn, so it must give the main points of the article on its own.\n\n"
			. "Rules:\n"
			. "- Write in the same language as the article.\n"
			. "- Plain text only: no markdown, no headings, no bold, no links, no hashtags, no emoji.\n"
			. "- Start with a hook. Then give the key points, or what the reader will learn.\n"
			. "- Use short paragraphs with a blank line between them. A list item starts with \"- \".\n"
			. "- Do not repeat the title. Do not write a link; one is added after your text.\n"
			. '- At most ' . self::POST_CHARS . " characters, spaces included.\n\n"
			. "Reply with JSON only, with one key:\n"
			. "- text: the post text.\n\n"
			. 'Title: ' . $title . "\n\nArticle:\n" . $article;

		$response = wp_remote_post(
			self::API . '/models/' . rawurlencode( self::model() ) . ':generateContent',
			array(
				'timeout' => 60,
				'headers' => array(
					'x-goog-api-key' => $key,
					'Content-Type'   => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'contents'         => array(
							array( 'parts' => array( array( 'text' => $prompt ) ) ),
						),
						'generationConfig' => array(
							'responseMimeType' => 'application/json',
							'temperature'      => 0.5,
						),
					)
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'gemini_http',
				/* translators: %s: reason the connection failed */
				sprintf( __( 'Could not reach Google Gemini: %s', 'truonggiang-linkedin' ), $response->get_error_message() )
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $code ) {
			return new WP_Error( 'gemini_request', self::error_message( $body, $code ) );
		}
		if ( ! is_array( $body ) ) {
			return new WP_Error( 'gemini_reply', __( 'Gemini sent a reply that could not be read.', 'truonggiang-linkedin' ) );
		}

		$decoded = json_decode( self::reply_text( $body ), true );
		$text    = is_array( $decoded ) && isset( $decoded['text'] ) && is_string( $decoded['text'] ) ? trim( $decoded['text'] ) : '';
		if ( '' === $text ) {
			return new WP_Error( 'gemini_empty', __( 'Gemini did not write any post text.', 'truonggiang-linkedin' ) );
		}

		return $text;
	}

	/**
	 * The text parts of the first candidate, joined.
	 *
	 * @param array $body Decoded generateContent response.
	 * @return string
	 */
	private static function reply_text( array $body ) {
		$text = '';
		foreach ( (array) ( $body['candidates'][0]['content']['parts'] ?? array() ) as $part ) {
			if ( isset( $part['text'] ) && is_string( $part['text'] ) ) {
				$text .= $part['text'];
			}
		}
		return $text;
	}

	/**
	 * @param mixed $body Decoded response, or null.
	 * @param int   $code HTTP status code.
	 * @return string
	 */
	private static function error_message( $body, $code ) {
		$message = is_array( $body ) && ! empty( $body['error']['message'] ) ? (string) $body['error']['message'] : '';
		$text    = sprintf(
			/* translators: %d: HTTP status code */
			__( 'Gemini returned HTTP %d.', 'truonggiang-linkedin' ),
			$code
		);
		return '' !== $message ? $text . ' ' . $message : $text;
	}
}
