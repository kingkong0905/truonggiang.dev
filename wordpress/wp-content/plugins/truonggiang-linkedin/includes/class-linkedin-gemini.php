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

		return self::post_text( $body );
	}

	/**
	 * The post text in Gemini's reply. The reply should be JSON with a text key. Plain text, JSON with another key name
	 * and a list of paragraphs are also accepted. When there is no text, the error says why: the block or finish reason
	 * from Google, and the start of the reply.
	 *
	 * @param array $body Decoded generateContent response.
	 * @return string|WP_Error
	 */
	private static function post_text( array $body ) {
		$raw = trim( self::reply_text( $body ) );
		// A model can wrap JSON in a code fence even when JSON is requested.
		$raw = trim( (string) preg_replace( '/^```(?:json)?\s*|\s*```$/i', '', $raw ) );

		$decoded = json_decode( $raw, true );
		if ( is_array( $decoded ) ) {
			$text = self::text_in( $decoded );
		} elseif ( is_string( $decoded ) ) {
			$text = trim( $decoded );
		} elseif ( '' !== $raw && ! in_array( $raw[0], array( '{', '[' ), true ) ) {
			$text = $raw;
		} else {
			$text = '';
		}

		if ( '' === $text ) {
			return new WP_Error( 'gemini_empty', self::empty_message( $body, $raw ) );
		}
		return $text;
	}

	/**
	 * The text in a decoded JSON reply: the text key, a list of paragraphs under it, or else the first string value.
	 *
	 * @param array $decoded Decoded JSON reply.
	 * @return string Empty when the reply holds no text.
	 */
	private static function text_in( array $decoded ) {
		$value = $decoded['text'] ?? null;
		if ( is_array( $value ) ) {
			$value = implode( "\n\n", array_filter( array_map( 'trim', array_filter( $value, 'is_string' ) ) ) );
		}
		if ( is_string( $value ) && '' !== trim( $value ) ) {
			return trim( $value );
		}
		foreach ( $decoded as $item ) {
			if ( is_string( $item ) && '' !== trim( $item ) ) {
				return trim( $item );
			}
		}
		return '';
	}

	/**
	 * The error when Gemini wrote no text: Google's block or finish reason, and the start of the reply.
	 *
	 * @param array  $body Decoded generateContent response.
	 * @param string $raw  The reply text, trimmed.
	 * @return string
	 */
	private static function empty_message( array $body, $raw ) {
		$block  = (string) ( $body['promptFeedback']['blockReason'] ?? '' );
		$finish = (string) ( $body['candidates'][0]['finishReason'] ?? '' );
		if ( '' !== $block ) {
			/* translators: %s: Google's block reason */
			$reason = sprintf( __( 'Google blocked the request: %s', 'truonggiang-linkedin' ), $block );
		} elseif ( '' !== $finish ) {
			/* translators: %s: Google's finish reason */
			$reason = sprintf( __( 'finish reason %s', 'truonggiang-linkedin' ), $finish );
		} elseif ( '' !== $raw ) {
			$reason = __( 'the reply had no usable text', 'truonggiang-linkedin' );
		} else {
			$reason = __( 'the reply was empty', 'truonggiang-linkedin' );
		}

		/* translators: %s: reason Gemini wrote no text */
		$message = sprintf( __( 'Gemini did not write any post text (%s).', 'truonggiang-linkedin' ), $reason );
		if ( '' !== $raw ) {
			/* translators: %s: start of Gemini's reply */
			$message .= ' ' . sprintf( __( 'The reply began: "%s"', 'truonggiang-linkedin' ), mb_substr( (string) preg_replace( '/\s+/', ' ', $raw ), 0, 120 ) );
		}
		return $message;
	}

	/**
	 * The text parts of the first candidate, joined. Thinking parts (thought: true) are not part of the answer.
	 *
	 * @param array $body Decoded generateContent response.
	 * @return string
	 */
	private static function reply_text( array $body ) {
		$text = '';
		foreach ( (array) ( $body['candidates'][0]['content']['parts'] ?? array() ) as $part ) {
			if ( ! empty( $part['thought'] ) ) {
				continue;
			}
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
