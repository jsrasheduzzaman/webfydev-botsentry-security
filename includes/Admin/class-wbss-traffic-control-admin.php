<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Traffic_Control_Admin {

	const NONCE_ACTION = 'wbss_traffic_control';

	public function init() {
		add_action( 'wp_ajax_wbss_save_rate_limiting', array( $this, 'ajax_save_rate_limiting' ) );
		add_action( 'wp_ajax_wbss_add_ip_rule', array( $this, 'ajax_add_ip_rule' ) );
		add_action( 'wp_ajax_wbss_delete_ip_rule', array( $this, 'ajax_delete_ip_rule' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_botsentry-security' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_script(
			'wbss-traffic-control',
			BOTSENTRY_PLUGIN_URL . 'assets/js/wbss-traffic-control.js',
			array( 'botsentry-admin' ),
			BOTSENTRY_VERSION . '.' . filemtime( BOTSENTRY_PLUGIN_DIR . 'assets/js/wbss-traffic-control.js' ),
			true
		);

		wp_localize_script(
			'wbss-traffic-control',
			'wbssTrafficControl',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
				'adminIp' => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
				'presets' => Wbss_Rate_Limiting_Settings::get_presets(),
				'strings' => $this->get_strings(),
				'errors'  => $this->get_error_messages(),
			)
		);
	}

	public function ajax_save_rate_limiting() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! is_string( $_POST['_wpnonce'] ) || ! check_ajax_referer( self::NONCE_ACTION, '_wpnonce', false ) ) {
			$this->send_nonce_error();
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			$this->send_forbidden_error( __( 'You do not have permission to manage rate limiting.', 'webfydev-botsentry-security' ) );
		}

		$input = isset( $_POST['wbss_rate_limiting_settings'] ) && is_array( $_POST['wbss_rate_limiting_settings'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['wbss_rate_limiting_settings'] ) )
			: array();
		if ( ! isset( $input['enabled'], $input['mode'], $input['preset'], $input['window_seconds'], $input['max_requests'] )
			|| $input !== $_POST['wbss_rate_limiting_settings']
			|| ! in_array( $input['enabled'], array( '0', '1' ), true )
			|| ! in_array( $input['mode'], Wbss_Rate_Limiting_Settings::get_modes(), true )
			|| ( 'custom' !== $input['preset'] && ! isset( Wbss_Rate_Limiting_Settings::get_presets()[ $input['preset'] ] ) )
			|| ! preg_match( '/^[0-9]{1,6}$/D', $input['max_requests'] )
			|| ! preg_match( '/^[0-9]{1,4}$/D', $input['window_seconds'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid rate limiting settings.', 'webfydev-botsentry-security' ) ), 400 );
		}
		$settings = Wbss_Rate_Limiting_Settings::sanitize_settings( $input );
		$saved    = Wbss_Rate_Limiting_Settings::save_settings( $settings );

		if ( $saved['enabled'] ) {
			Wbss_Rate_Limiting_Counter_Store::ensure_table();
		}

		wp_send_json_success(
			array(
				'message'     => __( 'Saved', 'webfydev-botsentry-security' ),
				'settings'    => $saved,
				'status_html' => $this->render_rate_limiting_status( $saved ),
				'badge_html'  => $this->render_rate_limiting_badge( $saved ),
			)
		);
	}

	public function ajax_add_ip_rule() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! is_string( $_POST['_wpnonce'] ) || ! check_ajax_referer( self::NONCE_ACTION, '_wpnonce', false ) ) {
			$this->send_nonce_error();
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			$this->send_forbidden_error( __( 'You do not have permission to manage IP rules.', 'webfydev-botsentry-security' ) );
		}

		$type = isset( $_POST['type'] ) && is_string( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		$ip   = isset( $_POST['ip'] ) && is_string( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '';
		$note = isset( $_POST['note'] ) && is_string( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : '';

		$result = Wbss_Ip_Rules::add_rule( $type, $ip, $note );
		if ( empty( $result['success'] ) ) {
			$errors = $this->get_error_messages();
			$error  = isset( $result['error'] ) ? $result['error'] : 'save_failed';
			$status = 'save_failed' === $error ? 500 : 400;
			wp_send_json_error(
				array(
					'code'    => $error,
					'message' => isset( $errors[ $error ] ) ? $errors[ $error ] : $errors['save_failed'],
				),
				$status
			);
		}

		$rule = $result['rule'];
		wp_send_json_success(
			array(
				'message'     => 'block' === $type ? __( 'IP blocked.', 'webfydev-botsentry-security' ) : __( 'IP allowed.', 'webfydev-botsentry-security' ),
				'rule_html'   => $this->get_ip_rule_row_html( $rule, $type ),
				'rule_id'     => $rule['id'],
				'rule_type'   => $type,
				'is_admin_ip' => $this->is_admin_ip( $rule['ip'] ),
				'allow_count' => number_format_i18n( Wbss_Ip_Rules::count_rules( 'allow' ) ),
				'block_count' => number_format_i18n( Wbss_Ip_Rules::count_rules( 'block' ) ),
			)
		);
	}

	public function ajax_delete_ip_rule() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! is_string( $_POST['_wpnonce'] ) || ! check_ajax_referer( self::NONCE_ACTION, '_wpnonce', false ) ) {
			$this->send_nonce_error();
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			$this->send_forbidden_error( __( 'You do not have permission to manage IP rules.', 'webfydev-botsentry-security' ) );
		}

		$type    = isset( $_POST['type'] ) && is_string( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		$rule_id = isset( $_POST['rule_id'] ) && is_string( $_POST['rule_id'] ) ? sanitize_key( wp_unslash( $_POST['rule_id'] ) ) : '';

		if ( '' === $rule_id || ! Wbss_Ip_Rules::delete_rule( $type, $rule_id ) ) {
			wp_send_json_error(
				array(
					'code'    => 'rule_not_found',
					'message' => $this->get_error_messages()['rule_not_found'],
				),
				404
			);
		}

		wp_send_json_success(
			array(
				'message'     => __( 'IP rule removed.', 'webfydev-botsentry-security' ),
				'rule_id'     => $rule_id,
				'rule_type'   => $type,
				'allow_count' => number_format_i18n( Wbss_Ip_Rules::count_rules( 'allow' ) ),
				'block_count' => number_format_i18n( Wbss_Ip_Rules::count_rules( 'block' ) ),
			)
		);
	}

	public function render_rate_limiting_fragment() {
		$settings = Wbss_Rate_Limiting_Settings::get_settings();
		$presets  = Wbss_Rate_Limiting_Settings::get_presets();
		$choices  = array(
			'relaxed'     => __( 'Relaxed', 'webfydev-botsentry-security' ),
			'recommended' => __( 'Recommended', 'webfydev-botsentry-security' ),
			'custom'      => __( 'Custom', 'webfydev-botsentry-security' ),
		);
		?>
		<div class="bs-panel">
			<div class="bs-crawler-intro">
				<div>
					<div class="bs-inline-title">
						<h2><?php esc_html_e( 'Basic Rate Limiting', 'webfydev-botsentry-security' ); ?></h2>
						<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
					</div>
					<p><?php esc_html_e( 'Monitor requests from each IP address or return HTTP 429 when the limit is exceeded.', 'webfydev-botsentry-security' ); ?></p>
				</div>
				<span id="wbss-rate-limiting-badge"><?php echo wp_kses_post( $this->render_rate_limiting_badge( $settings ) ); ?></span>
			</div>

			<div class="bs-info-note">
				<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
				<span><?php esc_html_e( 'WordPress admin pages, wp-login.php, cron, admin-ajax, REST API requests and logged-in administrators are exempt. Start in Monitor mode, then switch to Enforce once the threshold looks right.', 'webfydev-botsentry-security' ); ?></span>
			</div>

			<form id="wbss-rate-limiting-form" class="wbss-rate-limiting-form">
				<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( self::NONCE_ACTION ) ); ?>">
				<div class="wbss-rate-limiting-fields">
					<label>
						<span><?php esc_html_e( 'Status', 'webfydev-botsentry-security' ); ?></span>
						<select name="wbss_rate_limiting_settings[enabled]">
							<option value="0" <?php selected( empty( $settings['enabled'] ) ); ?>><?php esc_html_e( 'Disabled', 'webfydev-botsentry-security' ); ?></option>
							<option value="1" <?php selected( ! empty( $settings['enabled'] ) ); ?>><?php esc_html_e( 'Enabled', 'webfydev-botsentry-security' ); ?></option>
						</select>
					</label>
					<label>
						<span><?php esc_html_e( 'Mode', 'webfydev-botsentry-security' ); ?></span>
						<select name="wbss_rate_limiting_settings[mode]">
							<option value="monitor" <?php selected( 'monitor' === $settings['mode'] ); ?>><?php esc_html_e( 'Monitor only', 'webfydev-botsentry-security' ); ?></option>
							<option value="enforce" <?php selected( 'enforce' === $settings['mode'] ); ?>><?php esc_html_e( 'Enforce (HTTP 429)', 'webfydev-botsentry-security' ); ?></option>
						</select>
					</label>
				</div>
				<fieldset class="wbss-rate-presets">
					<legend><?php esc_html_e( 'Request limit per IP', 'webfydev-botsentry-security' ); ?></legend>
					<div class="wbss-rate-options">
						<?php foreach ( $choices as $key => $label ) : ?>
							<label class="wbss-rate-option">
								<input type="radio" name="wbss_rate_limiting_settings[preset]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $settings['preset'], $key ); ?>>
								<span><strong><?php echo esc_html( $label ); ?></strong>
									<small><?php echo 'custom' === $key ? esc_html__( 'Set your own limit and time window', 'webfydev-botsentry-security' ) : esc_html( __( 'Requests:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( $presets[ $key ]['max_requests'] ) . ' · ' . __( 'Window (seconds):', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( $presets[ $key ]['window_seconds'] ) ); ?></small>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
				<fieldset class="wbss-rate-limiting-custom-fields" id="wbss-rate-limiting-details" <?php echo 'custom' === $settings['preset'] ? '' : 'hidden disabled'; ?>>
					<legend class="screen-reader-text"><?php esc_html_e( 'Custom limits', 'webfydev-botsentry-security' ); ?></legend>
					<label>
						<span><?php esc_html_e( 'Maximum requests', 'webfydev-botsentry-security' ); ?></span>
						<input type="number" name="wbss_rate_limiting_settings[max_requests]" id="wbss-rate-limiting-max" min="10" max="100000" step="1" required value="<?php echo esc_attr( (string) $settings['max_requests'] ); ?>">
					</label>
					<label>
						<span><?php esc_html_e( 'Time window (seconds)', 'webfydev-botsentry-security' ); ?></span>
						<input type="number" name="wbss_rate_limiting_settings[window_seconds]" id="wbss-rate-limiting-window" min="10" max="3600" step="1" required value="<?php echo esc_attr( (string) $settings['window_seconds'] ); ?>">
					</label>
				</fieldset>
				<div class="wbss-rate-limiting-actions">
					<button type="submit" class="button button-primary bs-wp-button" id="wbss-rate-limiting-submit">
						<span class="dashicons dashicons-saved" aria-hidden="true"></span>
						<?php esc_html_e( 'Save rate limiting', 'webfydev-botsentry-security' ); ?>
					</button>
					<span class="wbss-save-status" id="wbss-rate-limiting-save-status" role="status" aria-live="polite"></span>
				</div>
			</form>
		</div>
		<?php
	}

	public function render_ip_management_fragment() {
		$allow_rules = Wbss_Ip_Rules::get_rules( 'allow' );
		$block_rules = Wbss_Ip_Rules::get_rules( 'block' );
		?>
		<div class="bs-panel">
			<div class="bs-crawler-intro">
				<div>
					<div class="bs-inline-title">
						<h2><?php esc_html_e( 'IP Allow / Block List', 'webfydev-botsentry-security' ); ?></h2>
						<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
					</div>
					<p><?php esc_html_e( 'Manually allow trusted IP addresses or block abusive ones. IPv4 and IPv6 are supported.', 'webfydev-botsentry-security' ); ?></p>
				</div>
				<span id="wbss-ip-counts">
					<span class="bs-badge bs-badge-green" id="wbss-ip-allow-count-badge"><?php echo esc_html( number_format_i18n( count( $allow_rules ) ) . ' ' . __( 'allowed', 'webfydev-botsentry-security' ) ); ?></span>
					<span class="bs-badge bs-badge-red" id="wbss-ip-block-count-badge"><?php echo esc_html( number_format_i18n( count( $block_rules ) ) . ' ' . __( 'blocked', 'webfydev-botsentry-security' ) ); ?></span>
				</span>
			</div>

			<div class="bs-info-note">
				<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
				<span><?php esc_html_e( 'Allow-listed IPs skip all BotSentry traffic enforcement. Block-listed IPs receive an immediate HTTP 403. Rules take effect on the next request.', 'webfydev-botsentry-security' ); ?></span>
			</div>

			<form id="wbss-ip-rule-form" class="wbss-ip-rule-form">
				<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( self::NONCE_ACTION ) ); ?>">
				<div class="wbss-ip-management-form">
					<label>
						<span><?php esc_html_e( 'IP address', 'webfydev-botsentry-security' ); ?></span>
						<input type="text" name="ip" id="wbss-ip-address" maxlength="45" required placeholder="<?php esc_attr_e( '203.0.113.10 or 2001:db8::1', 'webfydev-botsentry-security' ); ?>">
					</label>
					<label>
						<span><?php esc_html_e( 'List', 'webfydev-botsentry-security' ); ?></span>
						<select name="type" id="wbss-ip-type">
							<option value="block"><?php esc_html_e( 'Block', 'webfydev-botsentry-security' ); ?></option>
							<option value="allow"><?php esc_html_e( 'Allow', 'webfydev-botsentry-security' ); ?></option>
						</select>
					</label>
					<label>
						<span><?php esc_html_e( 'Note (optional)', 'webfydev-botsentry-security' ); ?></span>
						<input type="text" name="note" id="wbss-ip-note" maxlength="200" placeholder="<?php esc_attr_e( 'Why this IP is listed', 'webfydev-botsentry-security' ); ?>">
					</label>
					<div class="wbss-rate-limiting-actions">
						<button type="submit" class="button button-primary bs-wp-button" id="wbss-ip-submit">
							<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
							<?php esc_html_e( 'Add IP rule', 'webfydev-botsentry-security' ); ?>
						</button>
						<span class="wbss-save-status" id="wbss-ip-save-status" role="status" aria-live="polite"></span>
					</div>
				</div>
			</form>

			<div class="bs-table-wrap wbss-rules-table-wrap">
				<table class="bs-table wbss-rules-table" id="wbss-ip-rules-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'IP address', 'webfydev-botsentry-security' ); ?></th>
							<th scope="col"><?php esc_html_e( 'List', 'webfydev-botsentry-security' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Note', 'webfydev-botsentry-security' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Added', 'webfydev-botsentry-security' ); ?></th>
							<th scope="col" class="wbss-rule-operation-column"><?php esc_html_e( 'Operation', 'webfydev-botsentry-security' ); ?></th>
						</tr>
					</thead>
					<tbody id="wbss-ip-rules-body">
						<?php
						$this->render_ip_rule_rows( $allow_rules, 'allow' );
						$this->render_ip_rule_rows( $block_rules, 'block' );
						if ( empty( $allow_rules ) && empty( $block_rules ) ) {
							?>
							<tr class="wbss-ip-empty-row">
								<td colspan="5"><?php esc_html_e( 'No IP rules yet. Add your first rule above.', 'webfydev-botsentry-security' ); ?></td>
							</tr>
							<?php
						}
						?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	public function render_ip_rule_rows( $rules, $type ) {
		foreach ( $rules as $rule ) {
			$this->render_ip_rule_row( $rule, $type );
		}
	}

	private function render_ip_rule_row( $rule, $type ) {
		$is_block = 'block' === $type;
		$label    = sprintf(
			/* translators: 1: IP address, 2: list name */
			__( 'Remove %1$s from the %2$s list', 'webfydev-botsentry-security' ),
			$rule['ip'],
			$is_block ? __( 'block', 'webfydev-botsentry-security' ) : __( 'allow', 'webfydev-botsentry-security' )
		);
		?>
		<tr
			data-wbss-ip-rule-id="<?php echo esc_attr( $rule['id'] ); ?>"
			data-wbss-ip-rule-type="<?php echo esc_attr( $type ); ?>"
			data-wbss-ip-rule-ip="<?php echo esc_attr( $rule['ip'] ); ?>"
		>
			<td><strong><?php echo esc_html( $rule['ip'] ); ?></strong></td>
			<td>
				<?php
				echo $is_block
					? '<span class="bs-badge bs-badge-red">' . esc_html__( 'Block', 'webfydev-botsentry-security' ) . '</span>'
					: '<span class="bs-badge bs-badge-green">' . esc_html__( 'Allow', 'webfydev-botsentry-security' ) . '</span>';
				?>
			</td>
			<td><?php echo esc_html( $rule['note'] ); ?></td>
			<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $rule['created'] ) ); ?></td>
			<td class="wbss-rule-operation-column">
				<div class="wbss-rule-operation">
					<button type="button" class="bs-small-button bs-danger-outline wbss-operation-button" data-wbss-delete-ip-rule="<?php echo esc_attr( $rule['id'] ); ?>" data-wbss-delete-ip-type="<?php echo esc_attr( $type ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" title="<?php echo esc_attr( $label ); ?>">
						<span class="dashicons dashicons-trash" aria-hidden="true"></span>
					</button>
				</div>
			</td>
		</tr>
		<?php
	}

	private function get_ip_rule_row_html( $rule, $type ) {
		ob_start();
		$this->render_ip_rule_row( $rule, $type );
		return ob_get_clean();
	}

	private function render_rate_limiting_badge( $settings ) {
		if ( empty( $settings['enabled'] ) ) {
			return '<span class="bs-badge bs-badge-neutral">' . esc_html__( 'Disabled', 'webfydev-botsentry-security' ) . '</span>';
		}

		return 'enforce' === $settings['mode']
			? '<span class="bs-badge bs-badge-red">' . esc_html__( 'Enforcing', 'webfydev-botsentry-security' ) . '</span>'
			: '<span class="bs-badge bs-badge-amber">' . esc_html__( 'Monitoring', 'webfydev-botsentry-security' ) . '</span>';
	}

	private function render_rate_limiting_status( $settings ) {
		return sprintf(
			/* translators: 1: max requests, 2: window seconds */
			__( 'Limit: %1$s request(s) per %2$s second(s) per IP.', 'webfydev-botsentry-security' ),
			number_format_i18n( $settings['max_requests'] ),
			number_format_i18n( $settings['window_seconds'] )
		);
	}

	private function is_admin_ip( $ip ) {
		if ( '' === $ip || ! isset( $_SERVER['REMOTE_ADDR'] ) || ! is_string( $_SERVER['REMOTE_ADDR'] ) ) {
			return false;
		}

		$server_ip = strtolower( trim( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) ) );
		return $ip === $server_ip;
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

	private function send_forbidden_error( $message ) {
		wp_send_json_error(
			array(
				'code'    => 'forbidden',
				'message' => $message,
			),
			403
		);
	}

	private function get_strings() {
		return array(
			'saving'           => __( 'Saving…', 'webfydev-botsentry-security' ),
			'deleting'         => __( 'Removing…', 'webfydev-botsentry-security' ),
			'saved'            => __( 'Saved', 'webfydev-botsentry-security' ),
			'added'            => __( 'IP rule added.', 'webfydev-botsentry-security' ),
			'removed'          => __( 'IP rule removed.', 'webfydev-botsentry-security' ),
			'requestFailed'    => __( 'The request failed. Please try again.', 'webfydev-botsentry-security' ),
			'invalidResponse'  => __( 'The server returned an invalid response. Reload the page and try again.', 'webfydev-botsentry-security' ),
			'selfBlockConfirm' => __( 'This is the IP address you are using right now. Blocking it may lock you out of the site. Continue?', 'webfydev-botsentry-security' ),
			'deleteConfirm'    => __( 'Remove this IP rule?', 'webfydev-botsentry-security' ),
			'emptyRow'         => __( 'No IP rules yet. Add your first rule above.', 'webfydev-botsentry-security' ),
		);
	}

	private function get_error_messages() {
		return array(
			'invalid_ip'        => __( 'Enter a valid IPv4 or IPv6 address.', 'webfydev-botsentry-security' ),
			'duplicate_ip'      => __( 'That IP address is already on this list.', 'webfydev-botsentry-security' ),
			'invalid_list_type' => __( 'Choose either the Allow or Block list.', 'webfydev-botsentry-security' ),
			'rule_not_found'    => __( 'That IP rule no longer exists. It may have been removed.', 'webfydev-botsentry-security' ),
			'save_failed'       => __( 'Could not save this change. Please try again.', 'webfydev-botsentry-security' ),
			'invalid_nonce'     => __( 'Your session expired. Reload the page and try again.', 'webfydev-botsentry-security' ),
			'forbidden'         => __( 'You do not have permission to manage Traffic Control.', 'webfydev-botsentry-security' ),
		);
	}
}