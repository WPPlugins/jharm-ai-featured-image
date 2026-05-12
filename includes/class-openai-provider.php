<?php
/**
 * OpenAI DALL-E 3 provider implementation.
 *
 * @package FIAI
 * @license GPL-2.0-or-later
 */

namespace FIAI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Calls the OpenAI Images API (DALL-E 3) to generate images.
 *
 * API reference: https://platform.openai.com/docs/api-reference/images/create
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
	 * Generate an image via DALL-E 3.
	 *
	 * @param string $prompt  Generation prompt.
	 * @param array  $options Keys: style (realistic|illustration|minimal), size (1024x1024|1792x1024).
	 * @return array{success: bool, image_url?: string, error?: string}
	 */
	public function generate( string $prompt, array $options ): array {
		if ( '' === $this->api_key ) {
			return array(
				'success' => false,
				'error'   => __( 'No API key configured.', 'jharm-ai-featured-image' ),
			);
		}

		$style        = isset( $options['style'] ) ? $options['style'] : 'realistic';
		$size         = isset( $options['size'] ) ? $options['size'] : '1024x1024';
		$openai_style = $this->map_style( $style );
		$openai_size  = $this->map_size( $size );

		$body = array(
			'model'   => 'dall-e-3',
			'prompt'  => $prompt,
			'n'       => 1,
			'size'    => $openai_size,
			'style'   => $openai_style,
			'quality' => 'standard',
		);

		$response = wp_remote_post(
			self::API_ENDPOINT,
			array(
				'timeout' => 60,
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

		$image_url = isset( $data['data'][0]['url'] ) ? $data['data'][0]['url'] : '';
		if ( '' === $image_url ) {
			return array(
				'success' => false,
				'error'   => __( 'No image URL in provider response.', 'jharm-ai-featured-image' ),
			);
		}

		return array(
			'success'   => true,
			'image_url' => $image_url,
		);
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Map plugin style to OpenAI style parameter ('vivid' or 'natural').
	 *
	 * @param string $style Plugin style identifier.
	 * @return string
	 */
	private function map_style( string $style ): string {
		// 'illustration' → vivid (more dramatic/artistic), rest → natural.
		return 'illustration' === $style ? 'vivid' : 'natural';
	}

	/**
	 * Map plugin size string to OpenAI size parameter.
	 *
	 * @param string $size Plugin size string.
	 * @return string
	 */
	private function map_size( string $size ): string {
		$map = array(
			'1024x1024' => '1024x1024',
			'1792x1024' => '1792x1024',
		);
		return isset( $map[ $size ] ) ? $map[ $size ] : '1024x1024';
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
