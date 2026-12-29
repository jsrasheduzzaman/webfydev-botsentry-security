<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Settings_Admin {

	const NONCE_ACTION = 'wbss_settings';

	public function init() {
		add_action( 'wp_ajax_wbss_save_settings', array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_wbss_reset_settings', array( $this, 'ajax_reset_settings' ) );
		add_action( 'wp_ajax_wbss_export_settings', array( $this, 'ajax_export_settings' ) );
		add_action( 'wp_ajax_wbss_import_settings', array( $this, 'ajax_import_settings' ) );
		add_action( 'wp_ajax_wbss_compatibility_check', array( $this, 'ajax_compatibility_check' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_botsentry-security' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_script(
			'wbss-settings',
			BOTSENTRY_PLUGIN_URL . 'assets/js/wbss-settings.js',
			array( 'botsentry-admin' ),
			BOTSENTRY_VERSION . '.' . filemtime( BOTSENTRY_PLUGIN_DIR . 'assets/js/wbss-settings.js' ),
			true
		);

		wp_localize_script(
			'wbss-settings',
			'wbssSettings',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
				'strings' => $this->get_strings(),
			)
		);
	}

	public function ajax_save_settings() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! is_string( $_POST['_wpnonce'] ) || ! check_ajax_referer( self::NONCE_ACTION, '_wpnonce', false ) ) {
			$this->send_nonce_error();
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			$this->send_forbidden_error();
		}

		$section = isset( $_POST['section'] ) && is_string( $_POST['section'] ) ? sanitize_key( wp_unslash( $_POST['section'] ) ) : '';

		if ( 'general' === $section ) {
			$saved = Wbss_Settings::save_general_settings(
				array(
					'enabled'      => isset( $_POST['enabled'] ) ? absint( $_POST['enabled'] ) : 0,
					'default_mode' => isset( $_POST['default_mode'] ) && is_string( $_POST['default_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['default_mode'] ) ) : 'recommended',
					'show_notices' => isset( $_POST['show_notices'] ) ? absint( $_POST['show_notices'] ) : 0,
				)
			);

			wp_send_json_success(
				array(
					'message'    => __( 'General settings saved.', 'webfydev-botsentry-security' ),
					'settings'   => $saved,
					'badge_html' => $this->render_general_badge( $saved ),
				)
			);
		}

		if ( 'privacy' === $section ) {
			$saved = Wbss_Settings::save_privacy_settings(
				array(
					'logging_enabled'          => isset( $_POST['logging_enabled'] ) ? absint( $_POST['logging_enabled'] ) : 0,
					'event_retention_hours'    => isset( $_POST['event_retention_hours'] ) && is_string( $_POST['event_retention_hours'] ) ? sanitize_text_field( wp_unslash( $_POST['event_retention_hours'] ) ) : null,
					'aggregate_retention_days' => isset( $_POST['aggregate_retention_days'] ) ? absint( $_POST['aggregate_retention_days'] ) : 0,
					'ip_storage'               => isset( $_POST['ip_storage'] ) && is_string( $_POST['ip_storage'] ) ? sanitize_text_field( wp_unslash( $_POST['ip_storage'] ) ) : 'hash',
				)
			);

			wp_send_json_success(
				array(
					'message'            => __( 'Privacy & Logs settings saved.', 'webfydev-botsentry-security' ),
					'settings'           => $saved,
					'privacy_badge_html' => $this->render_privacy_badge( $saved ),
				)
			);
		}

		if ( 'advanced' === $section ) {
			$saved = Wbss_Settings::save_advanced_settings(
				array(
					'trusted_proxy_enabled' => isset( $_POST['trusted_proxy_enabled'] ) ? absint( $_POST['trusted_proxy_enabled'] ) : 0,
					'trusted_proxy_header'  => isset( $_POST['trusted_proxy_header'] ) && is_string( $_POST['trusted_proxy_header'] ) ? sanitize_key( wp_unslash( $_POST['trusted_proxy_header'] ) ) : 'x_forwarded_for',
					'trusted_proxies'       => isset( $_POST['trusted_proxies'] ) && is_string( $_POST['trusted_proxies'] ) ? sanitize_textarea_field( wp_unslash( $_POST['trusted_proxies'] ) ) : '',
					'debug_logging'         => isset( $_POST['debug_logging'] ) ? absint( $_POST['debug_logging'] ) : 0,
				)
			);

			wp_send_json_success(
				array(
					'message'             => __( 'Saved', 'webfydev-botsentry-security' ),
					'settings'            => $saved,
					'advanced_badge_html' => $this->render_advanced_badge( $saved ),
				)
			);
		}

		wp_send_json_error(
			array(
				'code'    => 'invalid_section',
				'message' => __( 'Unknown settings section.', 'webfydev-botsentry-security' ),
			),
			400
		);
	}
	public function ajax_reset_settings() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! is_string( $_POST['_wpnonce'] ) || ! check_ajax_referer( self::NONCE_ACTION, '_wpnonce', false ) ) {
			$this->send_nonce_error();
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			$this->send_forbidden_error();
		}

		$scope = isset( $_POST['scope'] ) && is_string( $_POST['scope'] ) ? sanitize_key( wp_unslash( $_POST['scope'] ) ) : '';

		if ( 'general' === $scope ) {
			Wbss_Settings::reset_general();
		} elseif ( 'privacy' === $scope ) {
			Wbss_Settings::reset_privacy();
		} elseif ( 'advanced' === $scope ) {
			Wbss_Settings::reset_advanced();
		} elseif ( 'all' === $scope ) {
			Wbss_Settings::reset_all();
		} else {
			wp_send_json_error(
				array(
					'code'    => 'invalid_scope',
					'message' => __( 'Unknown settings scope.', 'webfydev-botsentry-security' ),
				),
				400
			);
		}

		wp_send_json_success(
			array(
				'message'             => __( 'Settings restored to their defaults.', 'webfydev-botsentry-security' ),
				'settings'            => array(
					'general'  => Wbss_Settings::get_general_settings(),
					'privacy'  => Wbss_Settings::get_privacy_settings(),
					'advanced' => Wbss_Settings::get_advanced_settings(),
				),
				'badge_html'          => $this->render_general_badge( Wbss_Settings::get_general_settings() ),
				'privacy_badge_html'  => $this->render_privacy_badge( Wbss_Settings::get_privacy_settings() ),
				'advanced_badge_html' => $this->render_advanced_badge( Wbss_Settings::get_advanced_settings() ),
			)
		);
	}

	private function wbss_switch( $name, $enabled, $title, $description, $icon ) {
		?>
		<label class="wbss-preference-switch">
			<span class="dashicons <?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span>
			<span><strong><?php echo esc_html( $title ); ?></strong><small><?php echo esc_html( $description ); ?></small></span>
			<span class="bs-rule-switch">
				<input type="checkbox" role="switch" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $enabled ); ?>>
				<span class="bs-rule-switch-track" aria-hidden="true"></span>
			</span>
		</label>
		<?php
	}

	private function wbss_choices( $name, $current, $legend, $options ) {
		?>
		<fieldset class="wbss-preference-choices">
			<legend><?php echo esc_html( $legend ); ?></legend>
			<div class="wbss-preference-options">
				<?php foreach ( $options as $key => $option ) : ?>
					<label class="wbss-preference-option">
						<input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $key ); ?>" <?php checked( $current, $key ); ?>>
						<span><strong><?php echo esc_html( $option[0] ); ?></strong><small><?php echo esc_html( $option[1] ); ?></small></span>
					</label>
				<?php endforeach; ?>
			</div>
		</fieldset>
		<?php
	}

	private function wbss_preference_actions( $scope, $label ) {
		?>
		<div class="wbss-preference-actions">
			<button type="submit" class="button button-primary bs-wp-button" id="wbss-settings-<?php echo esc_attr( $scope ); ?>-submit">
				<span class="dashicons dashicons-saved" aria-hidden="true"></span><?php echo esc_html( $label ); ?>
			</button>
			<button type="button" class="bs-outline-button" data-wbss-reset-settings="<?php echo esc_attr( $scope ); ?>">
				<span class="dashicons dashicons-backup" aria-hidden="true"></span><?php esc_html_e( 'Restore safe defaults', 'webfydev-botsentry-security' ); ?>
			</button>
			<span class="wbss-save-status" role="status" aria-live="polite"></span>
		</div>
		<?php
	}

	private function wbss_modes() {
		return array(
			'recommended' => array( __( 'Recommended', 'webfydev-botsentry-security' ), __( 'Choose a response based on the signal.', 'webfydev-botsentry-security' ) ),
			'monitor'     => array( __( 'Monitor only', 'webfydev-botsentry-security' ), __( 'Record matches without blocking requests.', 'webfydev-botsentry-security' ) ),
			'strict'      => array( __( 'Strict', 'webfydev-botsentry-security' ), __( 'Block uncertain activity as well as known threats.', 'webfydev-botsentry-security' ) ),
		);
	}

	private function wbss_ip_modes() {
		return array(
			'masked' => array( __( 'Masked IP', 'webfydev-botsentry-security' ), __( 'Hide part of the address. Recommended for privacy.', 'webfydev-botsentry-security' ) ),
			'hash'   => array( __( 'Hashed IP', 'webfydev-botsentry-security' ), __( 'Group events without storing the original address.', 'webfydev-botsentry-security' ) ),
			'full'   => array( __( 'Full IP', 'webfydev-botsentry-security' ), __( 'Keep the full address for IP rules. Less private.', 'webfydev-botsentry-security' ) ),
		);
	}

	public function render_general_fragment() {
		$settings = Wbss_Settings::get_general_settings();
		?>
		<div class="bs-panel">
			<div class="bs-crawler-intro">
				<div>
					<div class="bs-inline-title">
						<h2><?php esc_html_e( 'General Settings', 'webfydev-botsentry-security' ); ?></h2>
						<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
					</div>
					<p><?php esc_html_e( 'Set your protection preferences and choose whether to show admin notices.', 'webfydev-botsentry-security' ); ?></p>
				</div>
				<span id="wbss-settings-general-badge"><?php echo wp_kses_post( $this->render_general_badge( $settings ) ); ?></span>
			</div>
			<div class="bs-info-note">
				<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
				<span><?php esc_html_e( 'These preferences are saved but not yet enforced. Each protection module uses its own settings.', 'webfydev-botsentry-security' ); ?></span>
			</div>
			<form id="wbss-settings-general-form" class="wbss-preferences">
				<?php
				wp_nonce_field( self::NONCE_ACTION, '_wpnonce', false );
				$this->wbss_switch( 'enabled', $settings['enabled'], __( 'BotSentry protection', 'webfydev-botsentry-security' ), __( 'Prefer protection on by default.', 'webfydev-botsentry-security' ), 'dashicons-shield-alt' );
				$this->wbss_switch( 'show_notices', $settings['show_notices'], __( 'Admin notices', 'webfydev-botsentry-security' ), __( 'Show BotSentry notices in the WordPress dashboard.', 'webfydev-botsentry-security' ), 'dashicons-megaphone' );
				$this->wbss_choices( 'default_mode', $settings['default_mode'], __( 'Default protection mode', 'webfydev-botsentry-security' ), $this->wbss_modes() );
				$this->wbss_preference_actions( 'general', __( 'Save general settings', 'webfydev-botsentry-security' ) );
				?>
			</form>
		</div>
		<?php
	}

	public function render_privacy_fragment() {
		$settings = Wbss_Settings::get_privacy_settings();
		?>
		<div class="bs-panel">
			<div class="bs-crawler-intro">
				<div>
					<div class="bs-inline-title">
						<h2><?php esc_html_e( 'Privacy &amp; Logs', 'webfydev-botsentry-security' ); ?></h2>
						<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
					</div>
					<p><?php esc_html_e( 'Choose what BotSentry records locally and how long it keeps the data.', 'webfydev-botsentry-security' ); ?></p>
				</div>
				<span id="wbss-settings-privacy-badge"><?php echo wp_kses_post( $this->render_privacy_badge( $settings ) ); ?></span>
			</div>
			<form id="wbss-settings-privacy-form" class="wbss-preferences">
				<?php
				wp_nonce_field( self::NONCE_ACTION, '_wpnonce', false );
				$this->wbss_switch( 'logging_enabled', $settings['logging_enabled'], __( 'Security event logging', 'webfydev-botsentry-security' ), __( 'Record Activity events and daily Overview totals. Turning this off stops both collections.', 'webfydev-botsentry-security' ), 'dashicons-list-view' );
				?>
				<div class="wbss-retention-fields">
					<label>
						<span><?php esc_html_e( 'Keep Activity events for', 'webfydev-botsentry-security' ); ?></span>
						<select name="event_retention_hours">
							<?php foreach ( Wbss_Settings::get_event_retention_options() as $hours => $label ) : ?>
								<option value="<?php echo esc_attr( $hours ); ?>" <?php selected( $settings['event_retention_hours'], $hours ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label>
						<span><?php esc_html_e( 'Keep Overview totals for', 'webfydev-botsentry-security' ); ?></span>
						<select name="aggregate_retention_days">
							<?php foreach ( Wbss_Settings::get_aggregate_retention_options() as $days => $label ) : ?>
								<option value="<?php echo esc_attr( $days ); ?>" <?php selected( $settings['aggregate_retention_days'], $days ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</div>
				<?php $this->wbss_choices( 'ip_storage', $settings['ip_storage'], __( 'IP address storage', 'webfydev-botsentry-security' ), $this->wbss_ip_modes() ); ?>
				<div class="bs-info-note">
					<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Longer retention applies only to new events. Until cleared can grow the database indefinitely. Shortening retention can delete older events. IP settings apply only to new events. Overview totals contain no visitor details. Clearing all Activity removes both events and totals.', 'webfydev-botsentry-security' ); ?></span>
				</div>
				<?php $this->wbss_preference_actions( 'privacy', __( 'Save privacy preferences', 'webfydev-botsentry-security' ) ); ?>
			</form>
		</div>
		<?php
	}

	private function render_general_badge( $settings ) {
		$mode = $this->wbss_modes()[ $settings['default_mode'] ][0];
		$text = $settings['enabled'] ? $mode : __( 'Off', 'webfydev-botsentry-security' );
		return '<span class="bs-badge bs-badge-neutral">' . esc_html( __( 'Preference:', 'webfydev-botsentry-security' ) . ' ' . $text ) . '</span>';
	}

	private function render_privacy_badge( $settings ) {
		$ip      = $this->wbss_ip_modes()[ $settings['ip_storage'] ][0];
		$logging = $settings['logging_enabled'];
		$text    = $logging ? __( 'Logging on', 'webfydev-botsentry-security' ) : __( 'Logging off', 'webfydev-botsentry-security' );
		return '<span class="bs-badge ' . ( $logging ? 'bs-badge-green' : 'bs-badge-neutral' ) . '">' . esc_html( $text ) . '</span> <span class="bs-badge bs-badge-neutral">' . esc_html( $ip ) . '</span>';
	}

	public function render_advanced_fragment() {
		$settings = Wbss_Settings::get_advanced_settings();
		$headers  = Wbss_Settings::get_trusted_proxy_headers();
		?>
		<div class="bs-panel">
			<div class="bs-panel-heading">
				<div>
					<div class="bs-inline-title">
						<h2><?php esc_html_e( 'Advanced settings', 'webfydev-botsentry-security' ); ?></h2>
						<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
					</div>
					<p><?php esc_html_e( 'Technical options are hidden from beginners by default in the live plugin.', 'webfydev-botsentry-security' ); ?></p>
				</div>
				<span id="wbss-settings-advanced-badge"><?php echo wp_kses_post( $this->render_advanced_badge( $settings ) ); ?></span>
			</div>

			<form id="wbss-settings-advanced-form" class="wbss-advanced-settings-form">
				<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( self::NONCE_ACTION ) ); ?>">

				<div class="bs-setting-row">
					<div>
						<strong><?php esc_html_e( 'Trusted proxy configuration', 'webfydev-botsentry-security' ); ?></strong>
						<small><?php esc_html_e( 'Only trust forwarded IP headers from explicitly configured proxies.', 'webfydev-botsentry-security' ); ?></small>
					</div>
					<button type="button" class="bs-small-button" data-wbss-advanced-toggle="proxy" aria-expanded="false" aria-controls="wbss-advanced-proxy-drawer"><?php esc_html_e( 'Configure', 'webfydev-botsentry-security' ); ?></button>
				</div>

				<div id="wbss-advanced-proxy-drawer" class="wbss-advanced-drawer" hidden>
					<div class="wbss-advanced-proxy-fields">
						<label>
							<span><?php esc_html_e( 'Trust forwarded headers from configured proxies', 'webfydev-botsentry-security' ); ?></span>
							<select name="trusted_proxy_enabled">
								<option value="0" <?php selected( empty( $settings['trusted_proxy_enabled'] ) ); ?>><?php esc_html_e( 'Disabled — always use REMOTE_ADDR', 'webfydev-botsentry-security' ); ?></option>
								<option value="1" <?php selected( ! empty( $settings['trusted_proxy_enabled'] ) ); ?>><?php esc_html_e( 'Enabled — only for listed proxy IPs', 'webfydev-botsentry-security' ); ?></option>
							</select>
						</label>
						<label>
							<span><?php esc_html_e( 'Forwarded IP header', 'webfydev-botsentry-security' ); ?></span>
							<select name="trusted_proxy_header">
								<?php foreach ( $headers as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['trusted_proxy_header'], $value ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label class="wbss-advanced-proxy-list">
							<span><?php esc_html_e( 'Trusted proxy IP addresses (one IPv4/IPv6 per line, max 50)', 'webfydev-botsentry-security' ); ?></span>
							<textarea name="trusted_proxies" rows="3" placeholder="<?php esc_attr_e( "10.0.0.1\n192.168.1.10", 'webfydev-botsentry-security' ); ?>"><?php echo esc_textarea( $settings['trusted_proxies'] ); ?></textarea>
						</label>
					</div>
				</div>

				<div class="bs-setting-row">
					<div>
						<strong><?php esc_html_e( 'Debug logging', 'webfydev-botsentry-security' ); ?></strong>
						<small><?php esc_html_e( 'Send diagnostic events to an installed debug listener. BotSentry does not write a debug file.', 'webfydev-botsentry-security' ); ?></small>
					</div>
					<label class="bs-switch">
						<input type="checkbox" name="debug_logging" value="1" <?php checked( ! empty( $settings['debug_logging'] ) ); ?>>
						<span></span>
					</label>
				</div>

				<div class="bs-setting-row">
					<div>
						<strong><?php esc_html_e( 'Developer hooks', 'webfydev-botsentry-security' ); ?></strong>
						<small><?php esc_html_e( 'Public extension hooks and integration documentation.', 'webfydev-botsentry-security' ); ?></small>
					</div>
					<button type="button" class="bs-text-button" data-wbss-advanced-toggle="hooks" aria-expanded="false" aria-controls="wbss-advanced-hooks-drawer"><?php esc_html_e( 'View docs', 'webfydev-botsentry-security' ); ?></button>
				</div>

				<div id="wbss-advanced-hooks-drawer" class="wbss-advanced-drawer" hidden>
					<div class="wbss-advanced-hooks-list">
						<p><?php esc_html_e( 'Available WordPress action hooks for custom integrations and monitoring:', 'webfydev-botsentry-security' ); ?></p>
						<ul>
							<li><code>wbss_traffic_control_ip_allowed</code> — <?php esc_html_e( 'Fires when a request matches the manual IP allow list.', 'webfydev-botsentry-security' ); ?></li>
							<li><code>wbss_traffic_control_ip_blocked</code> — <?php esc_html_e( 'Fires when a request is blocked by a manual IP rule.', 'webfydev-botsentry-security' ); ?></li>
							<li><code>wbss_traffic_control_rate_limited</code> — <?php esc_html_e( 'Fires when a client IP exceeds the configured rate limit in Enforce mode.', 'webfydev-botsentry-security' ); ?></li>
						</ul>
					</div>
				</div>

				<div class="wbss-rate-limiting-actions wbss-advanced-actions">
					<button type="submit" class="button button-primary bs-wp-button" id="wbss-settings-advanced-submit">
						<span class="dashicons dashicons-saved" aria-hidden="true"></span>
						<?php esc_html_e( 'Save advanced settings', 'webfydev-botsentry-security' ); ?>
					</button>
					<button type="button" class="bs-outline-button" data-wbss-reset-settings="advanced">
						<?php esc_html_e( 'Restore safe defaults', 'webfydev-botsentry-security' ); ?>
					</button>
					<span class="wbss-save-status" role="status" aria-live="polite"></span>
				</div>
			</form>
		</div>
		<?php
	}

	private function render_advanced_badge( $settings ) {
		$proxy_on = ! empty( $settings['trusted_proxy_enabled'] ) && '' !== $settings['trusted_proxies'];
		$debug_on = ! empty( $settings['debug_logging'] );

		return '<span class="bs-badge ' . ( $proxy_on ? 'bs-badge-amber' : 'bs-badge-neutral' ) . '">' . esc_html( $proxy_on ? __( 'Trusted proxy on', 'webfydev-botsentry-security' ) : __( 'Direct IP only', 'webfydev-botsentry-security' ) ) . '</span>'
			. ' <span class="bs-badge ' . ( $debug_on ? 'bs-badge-amber' : 'bs-badge-neutral' ) . '">' . esc_html( $debug_on ? __( 'Debug on', 'webfydev-botsentry-security' ) : __( 'Debug off', 'webfydev-botsentry-security' ) ) . '</span>';
	}

	public function ajax_export_settings() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! is_string( $_POST['_wpnonce'] ) || ! check_ajax_referer( self::NONCE_ACTION, '_wpnonce', false ) ) {
			$this->send_nonce_error();
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			$this->send_forbidden_error();
		}

		$payload = array(
			'schema'         => 'botsentry-security-settings',
			'version'        => 1,
			'plugin_version' => BOTSENTRY_VERSION,
			'exported_at'    => gmdate( 'c' ),
			'settings'       => array(
				'general'          => Wbss_Settings::get_general_settings(),
				'privacy'          => Wbss_Settings::get_privacy_settings(),
				'advanced'         => Wbss_Settings::get_advanced_settings(),
				'robots_txt'       => class_exists( 'Wbss_Robots_Txt_Integration' ) ? Wbss_Robots_Txt_Integration::get_settings() : array(),
				'rate_limiting'    => class_exists( 'Wbss_Rate_Limiting_Settings' ) ? Wbss_Rate_Limiting_Settings::get_settings() : array(),
				'xmlrpc'           => class_exists( 'Wbss_Hardening_Settings' ) ? Wbss_Hardening_Settings::get_xmlrpc_settings() : array(),
				'security_headers' => class_exists( 'Wbss_Hardening_Settings' ) ? Wbss_Hardening_Settings::get_headers_settings() : array(),
				'file_editor'      => class_exists( 'Wbss_Hardening_Settings' ) ? Wbss_Hardening_Settings::get_file_editor_settings() : array(),
			),
		);

		wp_send_json_success(
			array(
				'message'  => __( 'Settings exported.', 'webfydev-botsentry-security' ),
				'filename' => 'botsentry-settings-' . gmdate( 'Y-m-d' ) . '.json',
				'content'  => wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ),
			)
		);
	}

	private function wbss_uploaded_path( $uploads ) {
		$file = $uploads['file'] ?? null;
		if ( empty( $file ) || ! is_array( $file ) || ! isset( $file['error'], $file['tmp_name'], $file['size'], $file['name'] ) ) {
			wp_send_json_error(
				array(
					'code'    => 'missing_file',
					'message' => __( 'Select a BotSentry JSON settings file to import.', 'webfydev-botsentry-security' ),
				),
				400
			);
		}

		$error = is_int( $file['error'] ) ? intval( $file['error'] ) : UPLOAD_ERR_NO_FILE;
		$size  = is_int( $file['size'] ) ? intval( $file['size'] ) : 0;
		$name  = is_string( $file['name'] ) ? sanitize_file_name( wp_unslash( $file['name'] ) ) : '';
		$tmp   = is_string( $file['tmp_name'] ) ? sanitize_text_field( wp_unslash( $file['tmp_name'] ) ) : '';

		if ( UPLOAD_ERR_OK !== $error || ! is_string( $tmp ) || '' === $tmp || false !== strpos( $tmp, "\0" ) || ! is_uploaded_file( $tmp ) || ! is_readable( $tmp ) ) {
			wp_send_json_error(
				array(
					'code'    => 'upload_failed',
					'message' => __( 'The uploaded file could not be processed.', 'webfydev-botsentry-security' ),
				),
				400
			);
		}

		if ( $size <= 0 || $size > 262144 || filesize( $tmp ) !== $size ) {
			wp_send_json_error(
				array(
					'code'    => 'invalid_size',
					'message' => __( 'Settings file must be between 1 byte and 256 KB.', 'webfydev-botsentry-security' ),
				),
				400
			);
		}

		$ext = strtolower( (string) pathinfo( $name, PATHINFO_EXTENSION ) );
		if ( 'json' !== $ext ) {
			wp_send_json_error(
				array(
					'code'    => 'invalid_type',
					'message' => __( 'Only .json settings backup files are allowed.', 'webfydev-botsentry-security' ),
				),
				400
			);
		}

		return $tmp;
	}

	public function ajax_import_settings() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! is_string( $_POST['_wpnonce'] ) || ! check_ajax_referer( self::NONCE_ACTION, '_wpnonce', false ) ) {
			$this->send_nonce_error();
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			$this->send_forbidden_error();
		}

		$tmp     = $this->wbss_uploaded_path( $_FILES );
		$raw     = file_get_contents( $tmp );
		$decoded = is_string( $raw ) ? json_decode( $raw, true ) : null;

		if ( ! is_array( $decoded ) || JSON_ERROR_NONE !== json_last_error() ) {
			wp_send_json_error(
				array(
					'code'    => 'invalid_json',
					'message' => __( 'The file is not valid JSON.', 'webfydev-botsentry-security' ),
				),
				400
			);
		}

		if ( ! isset( $decoded['schema'], $decoded['version'], $decoded['settings'] )
			|| 'botsentry-security-settings' !== $decoded['schema']
			|| 1 !== $decoded['version']
			|| ! is_array( $decoded['settings'] ) ) {
			wp_send_json_error(
				array(
					'code'    => 'invalid_schema',
					'message' => __( 'The file does not match the BotSentry settings schema (version 1).', 'webfydev-botsentry-security' ),
				),
				400
			);
		}

		$sanitizers   = array(
			'general'          => array( Wbss_Settings::class, 'sanitize_general_settings' ),
			'privacy'          => array( Wbss_Settings::class, 'sanitize_privacy_settings' ),
			'advanced'         => array( Wbss_Settings::class, 'sanitize_advanced_settings' ),
			'robots_txt'       => array( Wbss_Robots_Txt_Integration::class, 'sanitize_settings' ),
			'rate_limiting'    => array( Wbss_Rate_Limiting_Settings::class, 'sanitize_settings' ),
			'xmlrpc'           => array( Wbss_Hardening_Settings::class, 'sanitize_xmlrpc_settings' ),
			'security_headers' => array( Wbss_Hardening_Settings::class, 'sanitize_headers_settings' ),
			'file_editor'      => array( Wbss_Hardening_Settings::class, 'sanitize_file_editor_settings' ),
		);
		$unknown_keys = array_diff( array_keys( $decoded['settings'] ), array_keys( $sanitizers ) );
		if ( ! empty( $unknown_keys ) ) {
			wp_send_json_error(
				array(
					'code'    => 'unknown_section',
					'message' => __( 'Import rejected because the file contains unknown settings sections.', 'webfydev-botsentry-security' ),
				),
				400
			);
		}

		foreach ( $decoded['settings'] as $key => $value ) {
			if ( ! is_array( $value ) || array_filter( $value, 'is_scalar' ) !== $value ) {
				wp_send_json_error( array( 'message' => __( 'Invalid settings section.', 'webfydev-botsentry-security' ) ), 400 );
			}
			$clean = call_user_func( $sanitizers[ $key ], $value );
			ksort( $clean );
			ksort( $value );
			if ( $clean !== $value ) {
				wp_send_json_error(
					array(
						'code'    => 'invalid_section_type',
						'message' => __( 'Import rejected because a settings section is malformed.', 'webfydev-botsentry-security' ),
					),
					400
				);
			}
		}

		$imported = array();
		foreach ( $decoded['settings'] as $key => $value ) {
			if ( 'general' === $key ) {
				Wbss_Settings::save_general_settings( $value );
				$imported[] = 'general';
			} elseif ( 'privacy' === $key ) {
				Wbss_Settings::save_privacy_settings( $value );
				$imported[] = 'privacy';
			} elseif ( 'advanced' === $key ) {
				Wbss_Settings::save_advanced_settings( $value );
				$imported[] = 'advanced';
			} elseif ( 'robots_txt' === $key && class_exists( 'Wbss_Robots_Txt_Integration' ) ) {
				Wbss_Robots_Txt_Integration::save_settings( $value );
				$imported[] = 'robots_txt';
			} elseif ( 'rate_limiting' === $key && class_exists( 'Wbss_Rate_Limiting_Settings' ) ) {
				Wbss_Rate_Limiting_Settings::save_settings( $value );
				$imported[] = 'rate_limiting';
			} elseif ( 'xmlrpc' === $key && class_exists( 'Wbss_Hardening_Settings' ) ) {
				Wbss_Hardening_Settings::save_xmlrpc_settings( $value );
				$imported[] = 'xmlrpc';
			} elseif ( 'security_headers' === $key && class_exists( 'Wbss_Hardening_Settings' ) ) {
				Wbss_Hardening_Settings::save_headers_settings( $value );
				$imported[] = 'security_headers';
			} elseif ( 'file_editor' === $key && class_exists( 'Wbss_Hardening_Settings' ) ) {
				Wbss_Hardening_Settings::save_file_editor_settings( $value );
				$imported[] = 'file_editor';
			}
		}

		if ( empty( $imported ) ) {
			wp_send_json_error(
				array(
					'code'    => 'empty_import',
					'message' => __( 'No valid settings sections were found to import.', 'webfydev-botsentry-security' ),
				),
				400
			);
		}

		$general  = Wbss_Settings::get_general_settings();
		$privacy  = Wbss_Settings::get_privacy_settings();
		$advanced = Wbss_Settings::get_advanced_settings();
		$robots   = Wbss_Robots_Txt_Integration::get_settings();

		wp_send_json_success(
			array(
				'message'             => __( 'Settings sections imported:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( count( $imported ) ),
				'imported'            => $imported,
				'settings'            => array(
					'general'    => $general,
					'privacy'    => $privacy,
					'advanced'   => $advanced,
					'robots_txt' => $robots,
				),
				'robots_preview'      => Wbss_Robots_Txt_Integration::get_preview( $robots ),
				'badge_html'          => $this->render_general_badge( $general ),
				'privacy_badge_html'  => $this->render_privacy_badge( $privacy ),
				'advanced_badge_html' => $this->render_advanced_badge( $advanced ),
			)
		);
	}

	public function ajax_compatibility_check() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! is_string( $_POST['_wpnonce'] ) || ! check_ajax_referer( self::NONCE_ACTION, '_wpnonce', false ) ) {
			$this->send_nonce_error();
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			$this->send_forbidden_error();
		}

		$checks = array();

		$wp_version = get_bloginfo( 'version' );
		$checks[]   = array(
			'label'  => __( 'WordPress version', 'webfydev-botsentry-security' ),
			'status' => version_compare( (string) $wp_version, '5.8', '>=' ) ? 'ok' : 'warn',
			'detail' => __( 'WordPress version:', 'webfydev-botsentry-security' ) . ' ' . $wp_version,
		);

		$checks[] = array(
			'label'  => __( 'PHP version', 'webfydev-botsentry-security' ),
			'status' => version_compare( PHP_VERSION, '7.4', '>=' ) ? 'ok' : 'warn',
			'detail' => __( 'PHP version:', 'webfydev-botsentry-security' ) . ' ' . PHP_VERSION,
		);

		$is_ssl   = is_ssl();
		$checks[] = array(
			'label'  => __( 'HTTPS / SSL', 'webfydev-botsentry-security' ),
			'status' => $is_ssl ? 'ok' : 'warn',
			'detail' => $is_ssl
				? __( 'Site is served over HTTPS.', 'webfydev-botsentry-security' )
				: __( 'HTTPS not detected on this admin request.', 'webfydev-botsentry-security' ),
		);

		if ( class_exists( 'Wbss_Robots_Txt_Integration' ) ) {
			$robots_status = Wbss_Robots_Txt_Integration::get_compatibility_status();
			$robots_warn   = ! empty( $robots_status['physical_file'] ) || empty( $robots_status['blog_public'] );
			$robots_detail = array();
			if ( ! empty( $robots_status['physical_file'] ) ) {
				$robots_detail[] = __( 'A physical robots.txt file exists; WordPress filter rules may not apply.', 'webfydev-botsentry-security' );
			}
			if ( empty( $robots_status['blog_public'] ) ) {
				$robots_detail[] = __( 'Search engine visibility is discouraged in Reading settings.', 'webfydev-botsentry-security' );
			}
			if ( empty( $robots_detail ) ) {
				$robots_detail[] = __( 'Virtual robots.txt filter is available.', 'webfydev-botsentry-security' );
			}
			$checks[] = array(
				'label'  => __( 'robots.txt compatibility', 'webfydev-botsentry-security' ),
				'status' => $robots_warn ? 'warn' : 'ok',
				'detail' => implode( ' ', $robots_detail ),
			);
		}

		$file_edit_const = Wbss_File_Editor_Control::is_disallowed_by_constant();
		$checks[]        = array(
			'label'  => __( 'Dashboard file editors', 'webfydev-botsentry-security' ),
			'status' => 'ok',
			'detail' => $file_edit_const
				? __( 'DISALLOW_FILE_EDIT is enabled.', 'webfydev-botsentry-security' )
				: ( Wbss_File_Editor_Control::is_disallowed_by_plugin() ? __( 'Disabled by BotSentry.', 'webfydev-botsentry-security' ) : __( 'Not restricted by BotSentry.', 'webfydev-botsentry-security' ) ),
		);

		$integrations = array(
			'woocommerce/woocommerce.php'         => 'WooCommerce',
			'wordpress-seo/wp-seo.php'            => 'Yoast SEO',
			'seo-by-rank-math/rank-math.php'      => 'Rank Math',
			'wp-super-cache/wp-cache.php'         => 'WP Super Cache',
			'w3-total-cache/w3-total-cache.php'   => 'W3 Total Cache',
			'litespeed-cache/litespeed-cache.php' => 'LiteSpeed Cache',
			'jetpack/jetpack.php'                 => 'Jetpack',
		);

		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$detected = array();
		foreach ( $integrations as $plugin_file => $plugin_name ) {
			if ( is_plugin_active( $plugin_file ) ) {
				$detected[] = $plugin_name;
			}
		}

		$checks[] = array(
			'label'  => __( 'Detected integrations', 'webfydev-botsentry-security' ),
			'status' => 'ok',
			'detail' => empty( $detected )
				? __( 'No known cache, SEO or ecommerce plugins detected.', 'webfydev-botsentry-security' )
				: __( 'Active:', 'webfydev-botsentry-security' ) . ' ' . implode( ', ', $detected ) . '. ' . __( 'Review rate limiting and XML-RPC settings accordingly.', 'webfydev-botsentry-security' ),
		);

		wp_send_json_success(
			array(
				'message' => __( 'Compatibility check complete.', 'webfydev-botsentry-security' ),
				'checks'  => $checks,
			)
		);
	}

	public function render_tools_fragment() {
		?>
		<div class="bs-panel">
			<div class="bs-panel-heading">
				<div>
					<div class="bs-inline-title">
						<h2><?php esc_html_e( 'Tools', 'webfydev-botsentry-security' ); ?></h2>
						<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
					</div>
					<p><?php esc_html_e( 'Utilities for maintaining and troubleshooting BotSentry.', 'webfydev-botsentry-security' ); ?></p>
				</div>
				<span id="wbss-settings-tools-badge"><span class="bs-badge bs-badge-green"><?php esc_html_e( 'Ready', 'webfydev-botsentry-security' ); ?></span></span>
			</div>

			<div class="bs-tool-list">
				<div class="bs-tool-item">
					<div>
						<strong><?php esc_html_e( 'Export settings', 'webfydev-botsentry-security' ); ?></strong>
						<small><?php esc_html_e( 'Download a validated JSON backup of your BotSentry configuration.', 'webfydev-botsentry-security' ); ?></small>
					</div>
					<button type="button" class="bs-outline-button" data-wbss-tool="export"><span class="dashicons dashicons-download" aria-hidden="true"></span><?php esc_html_e( 'Export settings', 'webfydev-botsentry-security' ); ?></button>
				</div>

				<div class="bs-tool-item">
					<div>
						<strong><?php esc_html_e( 'Import settings', 'webfydev-botsentry-security' ); ?></strong>
						<small><?php esc_html_e( 'Import a schema-validated BotSentry JSON configuration (max 256 KB).', 'webfydev-botsentry-security' ); ?></small>
					</div>
					<div>
						<input type="file" id="wbss-tools-import-file" accept=".json,application/json" hidden>
						<button type="button" class="bs-outline-button" data-wbss-tool="import"><span class="dashicons dashicons-upload" aria-hidden="true"></span><?php esc_html_e( 'Choose file', 'webfydev-botsentry-security' ); ?></button>
					</div>
				</div>

				<div class="bs-tool-item">
					<div>
						<strong><?php esc_html_e( 'Compatibility check', 'webfydev-botsentry-security' ); ?></strong>
						<small><?php esc_html_e( 'Review common WordPress, cache, SEO and ecommerce integration points.', 'webfydev-botsentry-security' ); ?></small>
					</div>
					<button type="button" class="bs-outline-button" data-wbss-tool="compat"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php esc_html_e( 'Run check', 'webfydev-botsentry-security' ); ?></button>
				</div>

				<div id="wbss-tools-compat-results" class="wbss-advanced-drawer" hidden></div>

				<div class="bs-tool-item">
					<div>
						<strong><?php esc_html_e( 'Restore safe defaults', 'webfydev-botsentry-security' ); ?></strong>
						<small><?php esc_html_e( 'Reset plugin preferences after an explicit confirmation.', 'webfydev-botsentry-security' ); ?></small>
					</div>
					<button type="button" class="bs-outline-button" data-wbss-tool="reset-all"><span class="dashicons dashicons-backup" aria-hidden="true"></span><?php esc_html_e( 'Restore defaults', 'webfydev-botsentry-security' ); ?></button>
				</div>
			</div>

			<div class="wbss-rate-limiting-actions wbss-advanced-actions">
				<span id="wbss-tools-status" class="wbss-save-status" role="status" aria-live="polite"></span>
			</div>
		</div>
		<?php
	}

	private function send_nonce_error() {
		wp_send_json_error(
			array(
				'code'    => 'bad_nonce',
				'message' => __( 'Security check failed. Refresh the page and try again.', 'webfydev-botsentry-security' ),
			),
			403
		);
	}

	private function send_forbidden_error() {
		wp_send_json_error(
			array(
				'code'    => 'forbidden',
				'message' => __( 'You are not allowed to change these settings.', 'webfydev-botsentry-security' ),
			),
			403
		);
	}

	private function get_strings() {
		return array(
			'saving'        => __( 'Saving…', 'webfydev-botsentry-security' ),
			'saved'         => __( 'Saved.', 'webfydev-botsentry-security' ),
			'restoring'     => __( 'Restoring defaults…', 'webfydev-botsentry-security' ),
			'restored'      => __( 'Settings restored to their defaults.', 'webfydev-botsentry-security' ),
			'confirmReset'  => __( 'Restore the safe default settings for this section?', 'webfydev-botsentry-security' ),
			'requestFailed' => __( 'The request failed. Please try again.', 'webfydev-botsentry-security' ),
		);
	}
}
