<?php
/**
 * OpenAI gpt-image-1 provider implementation.
 *
 * @package FIAI
 * @license GPL-2.0-or-later
 */

namespace FIAI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Calls the OpenAI Images API (gpt-image-1) to generate images.
 *
 * API reference: https://platform.openai.com/docs/api-reference/images/create
 * Note: gpt-image-1 returns base64-encoded image data, not a URL.
 */
class Openai_Provider extends Provider_Abstract {

	const API_ENDPOINT = 'https://api.openai.com/v1/images/generations';

	/**
	 * Decrypted API key.
	 *
	 * @var string
	 */
	private string $api_key;

	/**
	 * Constructor.
	 *
	 * @param string $api_key Plaintext OpenAI API key.
	 */
	public function __construct( string $api_key ) {
		$this->api_key = $api_key;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_id(): string {
		return 'openai';
	}

	/**
	 * Generate an image via gpt-image-1.
	 *
	 * @param string $prompt  Generation prompt.
	 * @param array  $options Keys: size (1024x1024|1536x1024).
	 * @return array{success: bool, image_data?: string, image_ext?: string, error?: string}
	 */
	public function generate( string $prompt, array $options ): array {
		if ( '' === $this->api_key ) {
			return array(
				'success' => false,
				'error'   => __( 'No API key configured.', 'jharm-ai-featured-image' ),
			);
		}

		$size        = isset( $options['size'] ) ? $options['size'] : '1024x1024';
		$openai_size = $this->map_size( $size );

		$body = array(
			'model'  => 'gpt-image-1',
			'prompt' => $prompt,
			'n'      => 1,
			'size'   => $openai_size,
		);

		$response = wp_remote_post(
			self::API_ENDPOINT,
			array(
				'timeout' => 120,
				'headers' => array(
					'Authorization' => 'Bearer ' . $this->api_key,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'error'   => $response->get_error_message(),
			);
		}

		$code = wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( 200 !== $code ) {
			return array(
				'success' => false,
				'error'   => $this->parse_error( $code, $data ),
			);
		}

		$b64 = isset( $data['data'][0]['b64_json'] ) ? $data['data'][0]['b64_json'] : '';
		if ( '' === $b64 ) {
			return array(
				'success' => false,
				'error'   => __( 'No image data in provider response.', 'jharm-ai-featured-image' ),
			);
		}

		return array(
			'success'    => true,
			'image_data' => $b64,
			'image_ext'  => 'png',
		);
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Map plugin size string to gpt-image-1 size parameter.
	 *
	 * @param string $size Plugin size string.
	 * @return string
	 */
	private function map_size( string $size ): string {
		// gpt-image-1 supports 1024x1024, 1536x1024, 1024x1536.
		// Map legacy 1792x1024 to the closest supported landscape size.
		if ( '1792x1024' === $size ) {
			return '1536x1024';
		}
		return '1024x1024';
	}

	/**
	 * Build a user-friendly error message from HTTP code and response body.
	 *
	 * @param int        $code HTTP status code.
	 * @param array|null $data Decoded JSON body.
	 * @return string
	 */
	private function parse_error( int $code, $data ): string {
		$api_message = isset( $data['error']['message'] ) ? $data['error']['message'] : '';

		switch ( $code ) {
			case 401:
				return __( 'Invalid OpenAI API key. Please check your settings.', 'jharm-ai-featured-image' );
			case 429:
				return __( 'OpenAI rate limit or quota reached. Please try again later.', 'jharm-ai-featured-image' );
			case 400:
				if ( $api_message ) {
					/* translators: %s: error message from provider */
					return sprintf( __( 'Request rejected: %s', 'jharm-ai-featured-image' ), $api_message );
				}
				return __( 'Content policy violation or bad request.', 'jharm-ai-featured-image' );
			case 500:
			case 503:
				return __( 'OpenAI server error. Please try again later.', 'jharm-ai-featured-image' );
			default:
				if ( $api_message ) {
					return $api_message;
				}
				/* translators: %d: HTTP status code */
				return sprintf( __( 'Unexpected error (HTTP %d).', 'jharm-ai-featured-image' ), $code );
		}
	}
}
