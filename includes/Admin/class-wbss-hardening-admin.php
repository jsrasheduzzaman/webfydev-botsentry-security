<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Hardening_Admin {

	const NONCE_ACTION = 'wbss_hardening';

	public function init() {
		add_action( 'wp_ajax_wbss_save_hardening', array( $this, 'ajax_save_hardening' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_botsentry-security' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_script(
			'wbss-hardening',
			BOTSENTRY_PLUGIN_URL . 'assets/js/wbss-hardening.js',
			array( 'botsentry-admin' ),
			BOTSENTRY_VERSION,
			true
		);

		wp_localize_script(
			'wbss-hardening',
			'wbssHardening',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
				'strings' => $this->get_strings(),
			)
		);
	}

	public function ajax_save_hardening() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! is_string( $_POST['_wpnonce'] ) || ! check_ajax_referer( self::NONCE_ACTION, '_wpnonce', false ) ) {
			$this->send_nonce_error();
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			$this->send_forbidden_error();
		}

		$module = isset( $_POST['module'] ) && is_string( $_POST['module'] ) ? sanitize_key( wp_unslash( $_POST['module'] ) ) : '';

		if ( 'xmlrpc' === $module ) {
			$saved = Wbss_Hardening_Settings::save_xmlrpc_settings(
				array(
					'restrict_methods'  => isset( $_POST['restrict_methods'] ) ? absint( $_POST['restrict_methods'] ) : 0,
					'disable_pingbacks' => isset( $_POST['disable_pingbacks'] ) ? absint( $_POST['disable_pingbacks'] ) : 0,
				)
			);

			wp_send_json_success(
				array(
					'message'    => __( 'Saved', 'webfydev-botsentry-security' ),
					'settings'   => $saved,
					'badge_html' => $this->render_xmlrpc_badge( $saved ),
				)
			);
		}

		if ( 'headers' === $module ) {
			$detected = $this->detect_existing_headers();
			$saved    = Wbss_Hardening_Settings::save_headers_settings(
				array(
					'nosniff'         => isset( $_POST['nosniff'] ) ? absint( $_POST['nosniff'] ) : 0,
					'referrer_policy' => isset( $_POST['referrer_policy'] ) && is_string( $_POST['referrer_policy'] ) ? sanitize_text_field( wp_unslash( $_POST['referrer_policy'] ) ) : '',
					'frame_options'   => isset( $_POST['frame_options'] ) && is_string( $_POST['frame_options'] ) ? sanitize_text_field( wp_unslash( $_POST['frame_options'] ) ) : '',
				)
			);

			wp_send_json_success(
				array(
					'message'       => __( 'Saved', 'webfydev-botsentry-security' ),
					'settings'      => $saved,
					'badge_html'    => $this->render_headers_badge( $saved ),
					'detected_html' => $this->render_headers_detection_note( $detected ),
				)
			);
		}

		if ( 'file_editor' === $module ) {
			if ( Wbss_File_Editor_Control::is_disallowed_by_constant() ) {
				wp_send_json_error(
					array(
						'code'    => 'constant_defined',
						'message' => __( 'This setting is already controlled by the DISALLOW_FILE_EDIT constant in wp-config.php. No change is needed.', 'webfydev-botsentry-security' ),
					),
					409
				);
			}

			$saved = Wbss_Hardening_Settings::save_file_editor_settings(
				array(
					'enabled' => isset( $_POST['enabled'] ) ? absint( $_POST['enabled'] ) : 0,
				)
			);

			wp_send_json_success(
				array(
					'message'    => __( 'Saved', 'webfydev-botsentry-security' ),
					'settings'   => $saved,
					'badge_html' => $this->render_file_editor_badge(),
				)
			);
		}

		wp_send_json_error(
			array(
				'code'    => 'invalid_module',
				'message' => __( 'Unknown hardening module.', 'webfydev-botsentry-security' ),
			),
			400
		);
	}

	public function render_xmlrpc_fragment() {
		$settings = Wbss_Hardening_Settings::get_xmlrpc_settings();
		?>
		<div class="bs-panel">
			<div class="bs-crawler-intro">
				<div>
					<div class="bs-inline-title">
						<h2><?php esc_html_e( 'XML-RPC &amp; Pingbacks', 'webfydev-botsentry-security' ); ?></h2>
						<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
					</div>
					<p><?php esc_html_e( 'Two separate, opt-in controls. The xmlrpc.php endpoint itself is never disabled by this module.', 'webfydev-botsentry-security' ); ?></p>
				</div>
				<span id="wbss-hardening-xmlrpc-badge"><?php echo wp_kses_post( $this->render_xmlrpc_badge( $settings ) ); ?></span>
			</div>

			<div class="bs-info-note">
				<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
				<span><?php esc_html_e( 'Restricting XML-RPC methods removes the authenticated publishing families (wp.*, metaWeblog.*, mt.*, blogger.*, mux.*, timyx.*), which may affect Jetpack, WordPress mobile apps and remote publishing. Disabling pingbacks removes the incoming pingback methods and also stops this site from sending outbound pingbacks and trackbacks. Both controls are off by default and fully reversible.', 'webfydev-botsentry-security' ); ?></span>
			</div>

			<form id="wbss-hardening-xmlrpc-form" class="wbss-hardening-form">
				<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( self::NONCE_ACTION ) ); ?>">
				<div class="wbss-xmlrpc-hardening-form">
					<label>
						<span><?php esc_html_e( 'Restrict authenticated XML-RPC methods', 'webfydev-botsentry-security' ); ?></span>
						<select name="restrict_methods">
							<option value="0" <?php selected( empty( $settings['restrict_methods'] ) ); ?>><?php esc_html_e( 'Disabled — keep all methods', 'webfydev-botsentry-security' ); ?></option>
							<option value="1" <?php selected( ! empty( $settings['restrict_methods'] ) ); ?>><?php esc_html_e( 'Enabled — remove publishing methods', 'webfydev-botsentry-security' ); ?></option>
						</select>
					</label>
					<label>
						<span><?php esc_html_e( 'Disable pingbacks', 'webfydev-botsentry-security' ); ?></span>
						<select name="disable_pingbacks">
							<option value="0" <?php selected( empty( $settings['disable_pingbacks'] ) ); ?>><?php esc_html_e( 'Disabled — allow pingbacks', 'webfydev-botsentry-security' ); ?></option>
							<option value="1" <?php selected( ! empty( $settings['disable_pingbacks'] ) ); ?>><?php esc_html_e( 'Enabled — block pingback methods', 'webfydev-botsentry-security' ); ?></option>
						</select>
					</label>
					<div class="wbss-rate-limiting-actions">
						<button type="submit" class="button button-primary bs-wp-button" id="wbss-hardening-xmlrpc-submit">
							<span class="dashicons dashicons-saved" aria-hidden="true"></span>
							<?php esc_html_e( 'Save XML-RPC controls', 'webfydev-botsentry-security' ); ?>
						</button>
						<span class="wbss-save-status" role="status" aria-live="polite"></span>
					</div>
				</div>
			</form>
		</div>
		<?php
	}

	public function render_headers_fragment() {
		$settings = Wbss_Hardening_Settings::get_headers_settings();
		$detected = $this->detect_existing_headers();
		?>
		<div class="bs-panel">
			<div class="bs-crawler-intro">
				<div>
					<div class="bs-inline-title">
						<h2><?php esc_html_e( 'Basic Security Headers', 'webfydev-botsentry-security' ); ?></h2>
						<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
					</div>
					<p><?php esc_html_e( 'Opt-in browser security headers. Existing headers set by your host, CDN or another plugin are detected and never overwritten.', 'webfydev-botsentry-security' ); ?></p>
				</div>
				<span id="wbss-hardening-headers-badge"><?php echo wp_kses_post( $this->render_headers_badge( $settings ) ); ?></span>
			</div>

			<div class="bs-info-note">
				<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
				<span><?php esc_html_e( 'HSTS and a restrictive Content-Security-Policy are intentionally not offered here. Enable HSTS only after HTTPS and all subdomains are verified. Frame protection is optional because embedding may be a legitimate feature of your site.', 'webfydev-botsentry-security' ); ?></span>
			</div>

			<div id="wbss-hardening-headers-detected">
				<?php echo wp_kses_post( $this->render_headers_detection_note( $detected ) ); ?>
			</div>

			<form id="wbss-hardening-headers-form" class="wbss-hardening-form">
				<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( self::NONCE_ACTION ) ); ?>">
				<div class="wbss-headers-hardening-form">
					<label>
						<span><?php esc_html_e( 'X-Content-Type-Options: nosniff', 'webfydev-botsentry-security' ); ?></span>
						<select name="nosniff">
							<option value="0" <?php selected( empty( $settings['nosniff'] ) ); ?>><?php esc_html_e( 'Disabled', 'webfydev-botsentry-security' ); ?></option>
							<option value="1" <?php selected( ! empty( $settings['nosniff'] ) ); ?>><?php esc_html_e( 'Enabled', 'webfydev-botsentry-security' ); ?></option>
						</select>
					</label>
					<label>
						<span><?php esc_html_e( 'Referrer-Policy', 'webfydev-botsentry-security' ); ?></span>
						<select name="referrer_policy">
							<?php foreach ( Wbss_Hardening_Settings::get_referrer_policies() as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['referrer_policy'], $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label>
						<span><?php esc_html_e( 'X-Frame-Options', 'webfydev-botsentry-security' ); ?></span>
						<select name="frame_options">
							<?php foreach ( Wbss_Hardening_Settings::get_frame_options() as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['frame_options'], $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<div class="wbss-rate-limiting-actions">
						<button type="submit" class="button button-primary bs-wp-button" id="wbss-hardening-headers-submit">
							<span class="dashicons dashicons-saved" aria-hidden="true"></span>
							<?php esc_html_e( 'Save security headers', 'webfydev-botsentry-security' ); ?>
						</button>
						<span class="wbss-save-status" role="status" aria-live="polite"></span>
					</div>
				</div>
			</form>
		</div>
		<?php
	}

	public function render_file_editor_fragment() {
		$settings         = Wbss_Hardening_Settings::get_file_editor_settings();
		$constant_defined = Wbss_File_Editor_Control::is_disallowed_by_constant();
		?>
		<div class="bs-panel">
			<div class="bs-crawler-intro">
				<div>
					<div class="bs-inline-title">
						<h2><?php esc_html_e( 'Disable Plugin &amp; Theme File Editor', 'webfydev-botsentry-security' ); ?></h2>
						<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
					</div>
					<p><?php esc_html_e( 'Reduce the risk of code edits from the WordPress dashboard. Plugin and theme updates and installation workflows are not affected.', 'webfydev-botsentry-security' ); ?></p>
				</div>
				<span id="wbss-hardening-file-editor-badge"><?php echo wp_kses_post( $this->render_file_editor_badge() ); ?></span>
			</div>

			<?php if ( $constant_defined ) : ?>
				<div class="bs-info-note">
					<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
					<span><?php esc_html_e( 'The DISALLOW_FILE_EDIT constant is already defined in wp-config.php, so the file editor is disabled at the configuration level. BotSentry will not modify wp-config.php. To change this behaviour, edit wp-config.php manually and remove or update the constant there.', 'webfydev-botsentry-security' ); ?></span>
				</div>
			<?php else : ?>
				<div class="bs-info-note">
					<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
					<span><?php esc_html_e( 'When enabled, BotSentry denies access to the built-in WordPress file editors. It does not change wp-config.php or block updates and installations.', 'webfydev-botsentry-security' ); ?></span>
				</div>

				<form id="wbss-hardening-file-editor-form" class="wbss-hardening-form">
					<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( self::NONCE_ACTION ) ); ?>">
					<div class="wbss-file-editor-hardening-form">
						<label>
							<span><?php esc_html_e( 'Built-in file editor', 'webfydev-botsentry-security' ); ?></span>
							<select name="enabled">
								<option value="0" <?php selected( empty( $settings['enabled'] ) ); ?>><?php esc_html_e( 'Allowed — keep current behaviour', 'webfydev-botsentry-security' ); ?></option>
								<option value="1" <?php selected( ! empty( $settings['enabled'] ) ); ?>><?php esc_html_e( 'Disabled — block file editing', 'webfydev-botsentry-security' ); ?></option>
							</select>
						</label>
						<div class="wbss-rate-limiting-actions">
							<button type="submit" class="button button-primary bs-wp-button" id="wbss-hardening-file-editor-submit">
								<span class="dashicons dashicons-saved" aria-hidden="true"></span>
								<?php esc_html_e( 'Save file editor control', 'webfydev-botsentry-security' ); ?>
							</button>
							<span class="wbss-save-status" role="status" aria-live="polite"></span>
						</div>
					</div>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	private function detect_existing_headers() {
		$found = array();

		foreach ( Wbss_Security_Headers::tracked_headers() as $name ) {
			if ( Wbss_Security_Headers::header_exists( $name ) ) {
				$found[] = $name;
			}
		}

		return $found;
	}

	private function render_headers_detection_note( $detected ) {
		if ( empty( $detected ) ) {
			return '<div class="bs-info-note"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><span>' . esc_html__( 'No conflicting headers were detected in this response yet.', 'webfydev-botsentry-security' ) . '</span></div>';
		}

		return '<div class="bs-info-note"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><span>' . esc_html(
			__( 'BotSentry will not overwrite these existing headers:', 'webfydev-botsentry-security' ) . ' ' . implode( ', ', $detected )
		) . '</span></div>';
	}

	private function render_xmlrpc_badge( $settings ) {
		$count = 0;

		if ( ! empty( $settings['restrict_methods'] ) ) {
			++$count;
		}

		if ( ! empty( $settings['disable_pingbacks'] ) ) {
			++$count;
		}

		if ( 0 === $count ) {
			return '<span class="bs-badge bs-badge-neutral">' . esc_html__( 'Default behaviour', 'webfydev-botsentry-security' ) . '</span>';
		}

		return '<span class="bs-badge bs-badge-amber">' . esc_html(
			__( 'Active controls:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( $count )
		) . '</span>';
	}

	private function render_headers_badge( $settings ) {
		$count = 0;

		if ( ! empty( $settings['nosniff'] ) ) {
			++$count;
		}

		if ( ! empty( $settings['referrer_policy'] ) ) {
			++$count;
		}

		if ( ! empty( $settings['frame_options'] ) ) {
			++$count;
		}

		if ( 0 === $count ) {
			return '<span class="bs-badge bs-badge-neutral">' . esc_html__( 'No headers added', 'webfydev-botsentry-security' ) . '</span>';
		}

		return '<span class="bs-badge bs-badge-amber">' . esc_html(
			__( 'Active headers:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( $count )
		) . '</span>';
	}

	private function render_file_editor_badge() {
		if ( Wbss_File_Editor_Control::is_disallowed_by_constant() ) {
			return '<span class="bs-badge bs-badge-red">' . esc_html__( 'Disabled via wp-config.php', 'webfydev-botsentry-security' ) . '</span>';
		}

		$settings = Wbss_Hardening_Settings::get_file_editor_settings();

		if ( ! empty( $settings['enabled'] ) ) {
			return '<span class="bs-badge bs-badge-amber">' . esc_html__( 'Disabled by plugin', 'webfydev-botsentry-security' ) . '</span>';
		}

		return '<span class="bs-badge bs-badge-neutral">' . esc_html__( 'Editor allowed', 'webfydev-botsentry-security' ) . '</span>';
	}

	private function send_nonce_error() {
		wp_send_json_error(
			array(
				'code'    => 'invalid_nonce',
				'message' => __( 'Your session expired. Reload the page and try again.', 'webfydev-botsentry-security' ),
			),
			403
		);
	}

	private function send_forbidden_error() {
		wp_send_json_error(
			array(
				'code'    => 'forbidden',
				'message' => __( 'You do not have permission to manage WordPress hardening.', 'webfydev-botsentry-security' ),
			),
			403
		);
	}

	private function get_strings() {
		return array(
			'saving'          => __( 'Saving…', 'webfydev-botsentry-security' ),
			'savedXmlrpc'     => __( 'Saved', 'webfydev-botsentry-security' ),
			'savedHeaders'    => __( 'Saved', 'webfydev-botsentry-security' ),
			'savedFileEditor' => __( 'Saved', 'webfydev-botsentry-security' ),
			'requestFailed'   => __( 'The request failed. Please try again.', 'webfydev-botsentry-security' ),
			'invalidResponse' => __( 'The server returned an invalid response. Reload the page and try again.', 'webfydev-botsentry-security' ),
		);
	}
}