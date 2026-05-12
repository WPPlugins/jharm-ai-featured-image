<?php
/**
 * Ideogram AI provider implementation.
 *
 * @package FIAI
 * @license GPL-2.0-or-later
 */

namespace FIAI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Calls the Ideogram v2 API to generate images.
 *
 * API reference: https://developer.ideogram.ai/api-reference/api-reference/generate
 */
class Ideogram_Provider extends Provider_Abstract {

	const API_ENDPOINT = 'https://api.ideogram.ai/generate';

	/**
	 * Decrypted API key.
	 *
	 * @var string
	 */
	private string $api_key;

	/**
	 * Constructor.
	 *
	 * @param string $api_key Plaintext Ideogram API key.
	 */
	public function __construct( string $api_key ) {
		$this->api_key = $api_key;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_id(): string {
		return 'ideogram';
	}

	/**
	 * Generate an image via Ideogram v2.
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

		$style          = isset( $options['style'] ) ? $options['style'] : 'realistic';
		$size           = isset( $options['size'] ) ? $options['size'] : '1024x1024';
		$ideogram_style = $this->map_style( $style );
		$dimensions     = $this->map_size( $size );

		$body = array(
			'image_request' => array(
				'prompt'              => $prompt,
				'aspect_ratio'        => $dimensions['aspect_ratio'],
				'model'               => 'V_2',
				'magic_prompt_option' => 'OFF',
				'style_type'          => $ideogram_style,
			),
		);

		$response = wp_remote_post(
			self::API_ENDPOINT,
			array(
				'timeout' => 30,
				'headers' => array(
					'Api-Key'      => $this->api_key,
					'Content-Type' => 'application/json',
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
	 * Map plugin style name to Ideogram style_type parameter.
	 *
	 * @param string $style Plugin style identifier.
	 * @return string
	 */
	private function map_style( string $style ): string {
		$map = array(
			'realistic'    => 'REALISTIC',
			'illustration' => 'ILLUSTRATION',
			'minimal'      => 'DESIGN',
		);
		return isset( $map[ $style ] ) ? $map[ $style ] : 'REALISTIC';
	}

	/**
	 * Map plugin size string to Ideogram aspect_ratio parameter.
	 *
	 * @param string $size Plugin size string (e.g. '1024x1024').
	 * @return array
	 */
	private function map_size( string $size ): array {
		if ( '1792x1024' === $size ) {
			return array( 'aspect_ratio' => 'ASPECT_16_9' );
		}
		return array( 'aspect_ratio' => 'ASPECT_1_1' );
	}

	/**
	 * Build a user-friendly error message from HTTP code and response body.
	 *
	 * @param int        $code HTTP status code.
	 * @param array|null $data Decoded JSON body.
	 * @return string
	 */
	private function parse_error( int $code, $data ): string {
		switch ( $code ) {
			case 401:
				return __( 'Invalid API key. Please check your settings.', 'jharm-ai-featured-image' );
			case 429:
				return __( 'Rate limit reached. Please try again in a moment.', 'jharm-ai-featured-image' );
			case 400:
				$msg = isset( $data['message'] ) ? $data['message'] : '';
				if ( $msg ) {
					/* translators: %s: error message from provider */
					return sprintf( __( 'Request rejected: %s', 'jharm-ai-featured-image' ), $msg );
				}
				return __( 'Content policy violation or bad request.', 'jharm-ai-featured-image' );
			case 500:
			case 503:
				return __( 'Ideogram server error. Please try again later.', 'jharm-ai-featured-image' );
			default:
				/* translators: %d: HTTP status code */
				return sprintf( __( 'Unexpected error (HTTP %d).', 'jharm-ai-featured-image' ), $code );
		}
	}
}
