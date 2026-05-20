<?php
/**
 * REST API controller for image generation.
 *
 * @package FIAI
 * @license GPL-2.0-or-later
 */

namespace FIAI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers POST /wp-json/fiai/v1/generate
 */
class Rest_Controller {

	const NAMESPACE = 'fiai/v1';
	const ROUTE     = '/generate';

	/**
	 * Wire up WordPress hooks.
	 */
	public function init() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register the /generate REST route.
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			self::ROUTE,
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle_generate' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'post_id'       => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
						'minimum'           => 1,
					),
					'custom_prompt' => array(
						'required'          => false,
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_textarea_field',
						'maxLength'         => 500,
					),
				),
			)
		);
	}

	/**
	 * Verify the request comes from a logged-in user who can edit posts.
	 *
	 * @param \WP_REST_Request $request Incoming request.
	 * @return bool|\WP_Error
	 */
	public function check_permission( \WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		if ( ! is_user_logged_in() ) {
			return new \WP_Error( 'rest_forbidden', __( 'You must be logged in.', 'jharm-ai-featured-image' ), array( 'status' => 401 ) );
		}
		if ( ! current_user_can( 'edit_posts' ) ) {
			return new \WP_Error( 'rest_forbidden', __( 'You do not have permission to generate images.', 'jharm-ai-featured-image' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Handle POST /generate.
	 *
	 * @param \WP_REST_Request $request Incoming request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function handle_generate( \WP_REST_Request $request ) {
		$post_id       = $request->get_param( 'post_id' );
		$custom_prompt = $request->get_param( 'custom_prompt' );

		// Verify the user can edit this specific post.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return new \WP_Error( 'rest_forbidden', __( 'You cannot edit this post.', 'jharm-ai-featured-image' ), array( 'status' => 403 ) );
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			return new \WP_Error( 'rest_not_found', __( 'Post not found.', 'jharm-ai-featured-image' ), array( 'status' => 404 ) );
		}

		// Build prompt.
		if ( '' !== $custom_prompt ) {
			$prompt = $custom_prompt;
		} else {
			$prompt = $this->build_prompt( $post );
		}

		if ( '' === $prompt ) {
			return new \WP_Error( 'fiai_no_prompt', __( 'Could not build a prompt — please add a title or use a custom prompt.', 'jharm-ai-featured-image' ), array( 'status' => 400 ) );
		}

		$settings = get_option( Settings::OPTION_SETTINGS, array() );
		$size     = $settings['default_size'] ?? '1024x1024';

		// Get active provider and API key.
		$provider_id = $settings['provider'] ?? 'openai';
		$api_key     = Settings::get_api_key( $provider_id );
		if ( '' === $api_key ) {
			return new \WP_Error( 'fiai_no_key', __( 'No API key configured. Go to Settings → jharm AI Featured Image.', 'jharm-ai-featured-image' ), array( 'status' => 400 ) );
		}

		// Instantiate the correct provider.
		if ( 'openai' === $provider_id ) {
			$provider = new Openai_Provider( $api_key );
		} else {
			$provider = new Ideogram_Provider( $api_key );
		}
		$result = $provider->generate(
			$prompt,
			array(
				'size' => $size,
			)
		);

		if ( ! $result['success'] ) {
			return new \WP_Error( 'fiai_generation_failed', wp_strip_all_tags( $result['error'] ), array( 'status' => 500 ) );
		}

		// Download/decode and sideload image into Media Library.
		if ( isset( $result['image_data'] ) ) {
			$attachment_id = $this->sideload_image_base64( $result['image_data'], $result['image_ext'] ?? 'png', $post_id, $post->post_title );
		} else {
			$attachment_id = $this->sideload_image( $result['image_url'], $post_id, $post->post_title );
		}
		if ( is_wp_error( $attachment_id ) ) {
			return $attachment_id;
		}

		// Set as featured image.
		set_post_thumbnail( $post_id, $attachment_id );

		// Store generation metadata on the attachment.
		update_post_meta( $attachment_id, '_fiai_generated', true );
		update_post_meta( $attachment_id, '_fiai_provider', $provider->get_id() );
		update_post_meta( $attachment_id, '_fiai_prompt', $prompt );
		update_post_meta( $attachment_id, '_fiai_generated_date', wp_date( 'Y-m-d H:i:s' ) );

		$attachment_url = wp_get_attachment_url( $attachment_id );

		return rest_ensure_response(
			array(
				'attachment_id' => $attachment_id,
				'image_url'     => $attachment_url,
			)
		);
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Build a generation prompt from the post's title and first paragraph.
	 *
	 * @param \WP_Post $post Post object.
	 * @return string
	 */
	private function build_prompt( \WP_Post $post ): string {
		$title = trim( $post->post_title );

		$first_paragraph = '';
		if ( ! empty( $post->post_content ) ) {
			$blocks = parse_blocks( $post->post_content );
			foreach ( $blocks as $block ) {
				if ( 'core/paragraph' === $block['blockName'] && ! empty( $block['innerContent'][0] ) ) {
					$first_paragraph = wp_strip_all_tags( $block['innerContent'][0] );
					$first_paragraph = trim( $first_paragraph );
					break;
				}
			}
		}

		if ( '' === $title && '' === $first_paragraph ) {
			return '';
		}

		$parts = array_filter( array( $title, $first_paragraph ) );
		$base  = implode( '. ', $parts );

		// Keep prompt concise — Ideogram performs best under ~200 chars.
		if ( mb_strlen( $base ) > 200 ) {
			$base = mb_substr( $base, 0, 197 ) . '…';
		}

		return $base;
	}

	/**
	 * Download a remote image and add it to the Media Library.
	 *
	 * @param string $url     Remote image URL.
	 * @param int    $post_id Parent post ID.
	 * @param string $title   Image title.
	 * @return int|\WP_Error  Attachment ID on success.
	 */
	private function sideload_image( string $url, int $post_id, string $title ) {
		// Allowlist: only fetch from known provider domains over HTTPS.
		$allowed_hosts = array(
			'oaidalleapiprodscus.blob.core.windows.net',
			'ideogram.ai',
		);
		$parsed        = wp_parse_url( $url );
		if ( empty( $parsed['scheme'] ) || 'https' !== $parsed['scheme'] ) {
			return new \WP_Error( 'fiai_bad_url', __( 'Image URL must use HTTPS.', 'jharm-ai-featured-image' ) );
		}
		$host         = isset( $parsed['host'] ) ? strtolower( $parsed['host'] ) : '';
		$host_allowed = false;
		foreach ( $allowed_hosts as $allowed ) {
			if ( $host === $allowed || str_ends_with( $host, '.' . $allowed ) ) {
				$host_allowed = true;
				break;
			}
		}
		if ( ! $host_allowed ) {
			return new \WP_Error( 'fiai_bad_url', __( 'Image URL is from an unexpected host.', 'jharm-ai-featured-image' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = download_url( $url, 30 );
		if ( is_wp_error( $tmp ) ) {
			return $tmp;
		}

		// Derive extension from URL path; fall back to .jpg.
		$url_path     = isset( $parsed['path'] ) ? $parsed['path'] : '';
		$ext          = strtolower( pathinfo( $url_path, PATHINFO_EXTENSION ) );
		$allowed_exts = array( 'jpg', 'jpeg', 'png', 'webp' );
		if ( ! in_array( $ext, $allowed_exts, true ) ) {
			$ext = 'jpg';
		}

		$file_array = array(
			'name'     => 'ai-featured-image-' . $post_id . '-' . time() . '.' . $ext,
			'tmp_name' => $tmp,
		);

		$attachment_id = media_handle_sideload( $file_array, $post_id, $title );

		// Clean up temp file if sideload failed.
		if ( is_wp_error( $attachment_id ) && file_exists( $tmp ) ) {
			wp_delete_file( $tmp );
		}

		return $attachment_id;
	}

	/**
	 * Decode a base64 image and add it to the Media Library.
	 *
	 * @param string $b64     Base64-encoded image data.
	 * @param string $ext     File extension (e.g. 'png').
	 * @param int    $post_id Parent post ID.
	 * @param string $title   Image title.
	 * @return int|\WP_Error  Attachment ID on success.
	 */
	private function sideload_image_base64( string $b64, string $ext, int $post_id, string $title ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		$data = base64_decode( $b64, true );
		if ( false === $data ) {
			return new \WP_Error( 'fiai_bad_data', __( 'Failed to decode image data from provider.', 'jharm-ai-featured-image' ) );
		}

		$allowed_exts = array( 'png', 'jpg', 'jpeg', 'webp' );
		if ( ! in_array( $ext, $allowed_exts, true ) ) {
			$ext = 'png';
		}

		$filename = 'ai-featured-image-' . $post_id . '-' . time() . '.' . $ext;
		$tmp      = wp_tempnam( $filename );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		if ( false === file_put_contents( $tmp, $data ) ) {
			return new \WP_Error( 'fiai_write_failed', __( 'Failed to write image to temporary file.', 'jharm-ai-featured-image' ) );
		}

		$file_array = array(
			'name'     => $filename,
			'tmp_name' => $tmp,
		);

		$attachment_id = media_handle_sideload( $file_array, $post_id, $title );

		if ( is_wp_error( $attachment_id ) && file_exists( $tmp ) ) {
			wp_delete_file( $tmp );
		}

		return $attachment_id;
	}
}
