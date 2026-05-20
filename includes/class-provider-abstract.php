<?php
/**
 * Abstract base class for AI image providers.
 *
 * @package FIAI
 * @license GPL-2.0-or-later
 */

namespace FIAI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All concrete providers must extend this class.
 */
abstract class Provider_Abstract {

	/**
	 * Generate an image from a prompt.
	 *
	 * @param string $prompt  The image generation prompt.
	 * @param array  $options Provider-specific options (style, size, …).
	 * @return array {
	 *     @type bool   $success    Whether generation succeeded.
	 *     @type string $image_url  URL of the generated image (Ideogram).
	 *     @type string $image_data Base64-encoded image data (OpenAI gpt-image-1).
	 *     @type string $image_ext  File extension for base64 data (e.g. 'png').
	 *     @type string $error      Human-readable error message (on failure).
	 * }
	 */
	abstract public function generate( string $prompt, array $options ): array;

	/**
	 * Return the provider identifier (e.g. "ideogram").
	 *
	 * @return string
	 */
	abstract public function get_id(): string;
}
