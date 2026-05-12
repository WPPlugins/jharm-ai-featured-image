<?php
/**
 * Settings page for AI Featured Image Generator.
 *
 * @package FIAI
 * @license GPL-2.0-or-later
 */

namespace FIAI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the Settings → jharm AI Featured Image admin page.
 */
class Settings {

	const OPTION_SETTINGS         = 'fiai_settings';
	const OPTION_API_KEY_IDEOGRAM = 'fiai_api_key_ideogram';
	const OPTION_API_KEY_OPENAI   = 'fiai_api_key_openai';
	const PAGE_SLUG               = 'jharm-ai-featured-image';

	/**
	 * Supported provider identifiers.
	 *
	 * @var string[]
	 */
	const PROVIDERS = array( 'ideogram', 'openai' );

	/**
	 * Wire up WordPress hooks.
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'wp_ajax_fiai_test_connection', array( $this, 'ajax_test_connection' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_filter( 'plugin_row_meta', array( $this, 'add_plugin_row_meta' ), 10, 2 );
	}

	/**
	 * Add submenu under Settings.
	 */
	public function add_menu_page() {
		add_options_page(
			esc_html__( 'jharm AI Featured Image', 'jharm-ai-featured-image' ),
			esc_html__( 'jharm AI Featured Image', 'jharm-ai-featured-image' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register settings, sections, and fields.
	 */
	public function register_settings() {
		register_setting(
			'fiai_settings_group',
			self::OPTION_SETTINGS,
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(
					'provider'      => 'openai',
					'default_style' => 'realistic',
					'default_size'  => '1024x1024',
				),
			)
		);

		register_setting(
			'fiai_settings_group',
			self::OPTION_API_KEY_IDEOGRAM,
			array(
				'sanitize_callback' => array( $this, 'sanitize_api_key_ideogram' ),
				'default'           => '',
			)
		);

		register_setting(
			'fiai_settings_group',
			self::OPTION_API_KEY_OPENAI,
			array(
				'sanitize_callback' => array( $this, 'sanitize_api_key_openai' ),
				'default'           => '',
			)
		);

		add_settings_section( 'fiai_main', '', '__return_false', self::PAGE_SLUG );

		add_settings_field(
			'fiai_provider',
			esc_html__( 'AI Provider', 'jharm-ai-featured-image' ),
			array( $this, 'render_provider_field' ),
			self::PAGE_SLUG,
			'fiai_main'
		);

		add_settings_field(
			'fiai_api_key_openai',
			esc_html__( 'OpenAI API Key', 'jharm-ai-featured-image' ),
			array( $this, 'render_api_key_openai_field' ),
			self::PAGE_SLUG,
			'fiai_main'
		);

		add_settings_field(
			'fiai_api_key_ideogram',
			esc_html__( 'Ideogram API Key', 'jharm-ai-featured-image' ),
			array( $this, 'render_api_key_ideogram_field' ),
			self::PAGE_SLUG,
			'fiai_main'
		);

		add_settings_field(
			'fiai_default_style',
			esc_html__( 'Default Style', 'jharm-ai-featured-image' ),
			array( $this, 'render_style_field' ),
			self::PAGE_SLUG,
			'fiai_main'
		);

		add_settings_field(
			'fiai_default_size',
			esc_html__( 'Default Size', 'jharm-ai-featured-image' ),
			array( $this, 'render_size_field' ),
			self::PAGE_SLUG,
			'fiai_main'
		);
	}

	/**
	 * Sanitize the main settings array.
	 *
	 * @param mixed $input Raw POST input.
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ) {
		$clean = array();

		$allowed_providers = self::PROVIDERS;
		$clean['provider'] = ( isset( $input['provider'] ) && in_array( $input['provider'], $allowed_providers, true ) )
			? $input['provider']
			: 'openai';

		$allowed_styles         = array( 'realistic', 'illustration', 'minimal' );
		$clean['default_style'] = ( isset( $input['default_style'] ) && in_array( $input['default_style'], $allowed_styles, true ) )
			? $input['default_style']
			: 'realistic';

		$allowed_sizes         = array( '1024x1024', '1792x1024' );
		$clean['default_size'] = ( isset( $input['default_size'] ) && in_array( $input['default_size'], $allowed_sizes, true ) )
			? $input['default_size']
			: '1024x1024';

		return $clean;
	}

	/**
	 * Sanitize and encrypt the Ideogram API key.
	 *
	 * @param mixed $input Raw POST input.
	 * @return string Encrypted key or existing value.
	 */
	public function sanitize_api_key_ideogram( $input ) {
		return $this->sanitize_and_encrypt_key( $input, self::OPTION_API_KEY_IDEOGRAM );
	}

	/**
	 * Sanitize and encrypt the OpenAI API key.
	 *
	 * @param mixed $input Raw POST input.
	 * @return string Encrypted key or existing value.
	 */
	public function sanitize_api_key_openai( $input ) {
		return $this->sanitize_and_encrypt_key( $input, self::OPTION_API_KEY_OPENAI );
	}

	/**
	 * Sanitize input and encrypt it; keep existing value if input is blank.
	 *
	 * @param mixed  $input  Raw POST input.
	 * @param string $option Option name for fallback.
	 * @return string
	 */
	private function sanitize_and_encrypt_key( $input, string $option ): string {
		$key = sanitize_text_field( $input );
		if ( '' === $key ) {
			// Keep existing value if field was left blank.
			return get_option( $option, '' );
		}
		return self::encrypt( $key );
	}

	/**
	 * Render the AI provider select field.
	 */
	public function render_provider_field() {
		$settings = get_option( self::OPTION_SETTINGS, array() );
		$provider = isset( $settings['provider'] ) ? $settings['provider'] : 'openai';
		$options  = array(
			'openai'   => __( 'OpenAI (DALL-E 3)', 'jharm-ai-featured-image' ),
			'ideogram' => __( 'Ideogram', 'jharm-ai-featured-image' ),
		);
		?>
		<select name="<?php echo esc_attr( self::OPTION_SETTINGS ); ?>[provider]">
			<?php foreach ( $options as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $provider, $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Render the OpenAI API key field.
	 */
	public function render_api_key_openai_field() {
		$this->render_key_field( self::OPTION_API_KEY_OPENAI, 'sk-…' );
	}

	/**
	 * Render the Ideogram API key field.
	 */
	public function render_api_key_ideogram_field() {
		$this->render_key_field( self::OPTION_API_KEY_IDEOGRAM, '' );
	}

	/**
	 * Render a password input for an API key option.
	 *
	 * @param string $option      Option name.
	 * @param string $placeholder Placeholder text when no key is saved.
	 */
	private function render_key_field( string $option, string $placeholder ) {
		$stored  = get_option( $option, '' );
		$has_key = ( '' !== $stored );
		?>
		<input
			type="password"
			name="<?php echo esc_attr( $option ); ?>"
			value=""
			placeholder="<?php echo $has_key ? esc_attr__( '(saved — enter new key to replace)', 'jharm-ai-featured-image' ) : esc_attr( $placeholder ); ?>"
			class="regular-text"
			autocomplete="new-password"
		/>
		<?php if ( $has_key ) : ?>
			<span style="color:green;margin-left:6px;">&#10003; <?php esc_html_e( 'Key saved', 'jharm-ai-featured-image' ); ?></span>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render the default style select field.
	 */
	public function render_style_field() {
		$settings = get_option( self::OPTION_SETTINGS, array() );
		$style    = isset( $settings['default_style'] ) ? $settings['default_style'] : 'realistic';
		$options  = array(
			'realistic'    => __( 'Realistic', 'jharm-ai-featured-image' ),
			'illustration' => __( 'Illustration', 'jharm-ai-featured-image' ),
			'minimal'      => __( 'Minimal', 'jharm-ai-featured-image' ),
		);
		?>
		<select name="<?php echo esc_attr( self::OPTION_SETTINGS ); ?>[default_style]">
			<?php foreach ( $options as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $style, $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Render the default size select field.
	 */
	public function render_size_field() {
		$settings = get_option( self::OPTION_SETTINGS, array() );
		$size     = isset( $settings['default_size'] ) ? $settings['default_size'] : '1024x1024';
		$options  = array(
			'1024x1024' => '1024 × 1024',
			'1792x1024' => '1792 × 1024',
		);
		?>
		<select name="<?php echo esc_attr( self::OPTION_SETTINGS ); ?>[default_size]">
			<?php foreach ( $options as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $size, $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Render the full settings admin page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'jharm AI Featured Image', 'jharm-ai-featured-image' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'fiai_settings_group' );
				do_settings_sections( self::PAGE_SLUG );
				submit_button( __( 'Save Settings', 'jharm-ai-featured-image' ) );
				?>
			</form>
			<hr />
			<h2><?php esc_html_e( 'Test Connection', 'jharm-ai-featured-image' ); ?></h2>
			<p><?php esc_html_e( 'Verify that the saved API key for the active provider is working.', 'jharm-ai-featured-image' ); ?></p>
			<button type="button" id="fiai-test-connection" class="button button-secondary">
				<?php esc_html_e( 'Test Connection', 'jharm-ai-featured-image' ); ?>
			</button>
			<span id="fiai-test-result" style="margin-left:10px;"></span>
		</div>
		<?php
	}

	/**
	 * Handle AJAX test-connection request.
	 */
	public function ajax_test_connection() {
		check_ajax_referer( 'fiai_test_connection', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'jharm-ai-featured-image' ) ) );
			return;
		}

		$settings = get_option( self::OPTION_SETTINGS, array() );
		$provider = isset( $settings['provider'] ) ? $settings['provider'] : 'openai';
		$api_key  = self::get_api_key( $provider );

		if ( '' === $api_key ) {
			wp_send_json_error( array( 'message' => __( 'No API key saved for the selected provider. Save your key first.', 'jharm-ai-featured-image' ) ) );
			return;
		}

		if ( 'openai' === $provider ) {
			$this->test_openai( $api_key );
		} else {
			$this->test_ideogram( $api_key );
		}
	}

	/**
	 * Test the OpenAI connection and send JSON response.
	 *
	 * @param string $api_key Decrypted API key.
	 */
	private function test_openai( string $api_key ) {
		$response = wp_remote_get(
			'https://api.openai.com/v1/models',
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
			return;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 === $code ) {
			wp_send_json_success( array( 'message' => __( 'OpenAI connection successful!', 'jharm-ai-featured-image' ) ) );
		} elseif ( 401 === $code ) {
			wp_send_json_error( array( 'message' => __( 'Invalid OpenAI API key.', 'jharm-ai-featured-image' ) ) );
		} else {
			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			/* translators: %d: HTTP status code */
			$msg = isset( $body['error']['message'] ) ? sanitize_text_field( $body['error']['message'] ) : sprintf( __( 'Unexpected response (HTTP %d).', 'jharm-ai-featured-image' ), $code );
			wp_send_json_error( array( 'message' => $msg ) );
		}
	}

	/**
	 * Test the Ideogram connection and send JSON response.
	 *
	 * @param string $api_key Decrypted API key.
	 */
	private function test_ideogram( string $api_key ) {
		$response = wp_remote_get(
			'https://api.ideogram.ai/manage/api_key/info',
			array(
				'timeout' => 15,
				'headers' => array(
					'Api-Key' => $api_key,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
			return;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 === $code ) {
			wp_send_json_success( array( 'message' => __( 'Ideogram connection successful!', 'jharm-ai-featured-image' ) ) );
		} elseif ( 401 === $code ) {
			wp_send_json_error( array( 'message' => __( 'Invalid Ideogram API key.', 'jharm-ai-featured-image' ) ) );
		} else {
			/* translators: %d: HTTP status code */
			wp_send_json_error( array( 'message' => sprintf( __( 'Unexpected response (HTTP %d).', 'jharm-ai-featured-image' ), $code ) ) );
		}
	}

	/**
	 * Add a "Buy me a coffee" link to the plugin row in the Plugins list.
	 *
	 * @param string[] $links Existing plugin action links.
	 * @param string   $file  Plugin basename being rendered.
	 * @return string[]
	 */
	public function add_plugin_row_meta( array $links, string $file ): array {
		if ( FIAI_PLUGIN_BASENAME !== $file ) {
			return $links;
		}
		$links[] = '<a href="' . esc_url( 'https://buymeacoffee.com/h5znjjwt6rc' ) . '" target="_blank" rel="noopener noreferrer">'
			. esc_html__( 'Buy me a coffee ☕', 'jharm-ai-featured-image' )
			. '</a>';
		return $links;
	}

	/**
	 * Enqueue admin scripts on the plugin settings page.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public function enqueue_scripts( $hook ) {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}

		wp_enqueue_script(
			'fiai-settings',
			FIAI_PLUGIN_URL . 'assets/js/admin/settings.js',
			array( 'jquery' ),
			FIAI_VERSION,
			true
		);

		wp_localize_script(
			'fiai-settings',
			'fiaiSettings',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'fiai_test_connection' ),
				'i18n'    => array(
					'testing' => __( 'Testing…', 'jharm-ai-featured-image' ),
					'error'   => __( 'Connection test failed. Please try again.', 'jharm-ai-featured-image' ),
				),
			)
		);
	}

	/**
	 * Return the plaintext API key for the given provider.
	 *
	 * @param string $provider 'openai' or 'ideogram'. Defaults to currently selected provider.
	 * @return string
	 */
	public static function get_api_key( string $provider = '' ): string {
		if ( '' === $provider ) {
			$settings = get_option( self::OPTION_SETTINGS, array() );
			$provider = isset( $settings['provider'] ) ? $settings['provider'] : 'openai';
		}
		$option = ( 'openai' === $provider ) ? self::OPTION_API_KEY_OPENAI : self::OPTION_API_KEY_IDEOGRAM;
		$stored = (string) get_option( $option, '' );
		return self::decrypt( $stored );
	}

	// -------------------------------------------------------------------------
	// Encryption helpers — AES-256-CBC via OpenSSL
	// Key derived from wp_salt so it's unique per WordPress install.
	// Prefix 'fiai_enc:' distinguishes encrypted from legacy plain-text values.
	// -------------------------------------------------------------------------

	const ENCRYPTED_PREFIX = 'fiai_enc:';

	/**
	 * Encrypt a plaintext string with AES-256-CBC.
	 * Falls back to plain text if OpenSSL is unavailable.
	 *
	 * @param string $value Plaintext.
	 * @return string Encrypted (prefixed) string, or plain text on fallback.
	 */
	public static function encrypt( string $value ): string {
		if ( '' === $value ) {
			return '';
		}
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return $value;
		}
		$key = hash( 'sha256', wp_salt( 'auth' ), true ); // 32 bytes for AES-256
		$iv  = openssl_random_pseudo_bytes( 16 );
		$enc = openssl_encrypt( $value, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );
		if ( false === $enc ) {
			return $value;
		}
		return self::ENCRYPTED_PREFIX . base64_encode( $iv . $enc ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Decrypt a value previously encrypted with encrypt().
	 * Returns the value as-is if it is not prefixed (plain-text / legacy).
	 *
	 * @param string $value Stored value.
	 * @return string Plaintext API key.
	 */
	public static function decrypt( string $value ): string {
		if ( '' === $value ) {
			return '';
		}
		// Plain-text / legacy — return as-is (backward compatible).
		if ( strncmp( $value, self::ENCRYPTED_PREFIX, strlen( self::ENCRYPTED_PREFIX ) ) !== 0 ) {
			return $value;
		}
		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}
		$raw = base64_decode( substr( $value, strlen( self::ENCRYPTED_PREFIX ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( false === $raw || strlen( $raw ) < 17 ) {
			return '';
		}
		$key = hash( 'sha256', wp_salt( 'auth' ), true );
		$iv  = substr( $raw, 0, 16 );
		$dec = openssl_decrypt( substr( $raw, 16 ), 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );
		return false !== $dec ? $dec : '';
	}
}
