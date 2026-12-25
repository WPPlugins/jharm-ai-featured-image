<?php
/**
 * OpenAI GPT Image provider implementation.
 *
 * @package FIAI
 * @license GPL-2.0-or-later
 */

namespace FIAI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Calls the OpenAI Images API (GPT Image) to generate images.
 *
 * API reference: https://platform.openai.com/docs/api-reference/images/create
 * OpenAI returns the image as base64-encoded PNG data.
 */
class Openai_Provider extends Provider_Abstract {

	public const MODEL = 'gpt-image-2.6-sunburst';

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
	 * Generate an image via GPT Image.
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
			'model'  => self::MODEL,
			'prompt' => $prompt,
			'n'      => 1,
			'size'   => $openai_size,
		);

		$response = wp_remote_post(
			self::API_ENDPOINT,
			array(
				'redirection' => 0,
				'timeout'     => 120,
				'headers'     => array(
					'Authorization' => 'Bearer ' . $this->api_key,
					'Content-Type'  => 'application/json',
				),
				'body'        => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'error'   => __( 'The image service could not be reached. Please try again later.', 'jharm-ai-featured-image' ),
			);
		}

		$code = wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( 200 !== $code ) {
			return array(
				'success' => false,
				'error'   => $this->parse_error( $code ),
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
	 * Map plugin size string to GPT Image size parameter.
	 *
	 * @param string $size Plugin size string.
	 * @return string
	 */
	private function map_size( string $size ): string {
		// Keep the stored landscape preference compatible with the Image API.
		// Map legacy 1792x1024 to the closest supported landscape size.
		if ( '1792x1024' === $size ) {
			return '1536x1024';
		}
		return '1024x1024';
	}

	/**
	 * Build a user-friendly error message from the HTTP status.
	 *
	 * @param int $code HTTP status code.
	 * @return string
	 */
	private function parse_error( int $code ): string {
		switch ( $code ) {
			case 401:
				return __( 'Invalid OpenAI API key. Please check your settings.', 'jharm-ai-featured-image' );
			case 403:
			case 404:
				return __( 'This API key cannot access the selected OpenAI model. Check model availability and permissions.', 'jharm-ai-featured-image' );
			case 429:
				return __( 'OpenAI rate limit or quota reached. Please try again later.', 'jharm-ai-featured-image' );
			case 400:
				return __( 'Content policy violation or bad request.', 'jharm-ai-featured-image' );
			case 500:
			case 503:
				return __( 'OpenAI server error. Please try again later.', 'jharm-ai-featured-image' );
			default:
				/* translators: %d: HTTP status code */
				return sprintf( __( 'Unexpected error (HTTP %d).', 'jharm-ai-featured-image' ), $code );
		}
	}
}
