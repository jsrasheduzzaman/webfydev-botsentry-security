<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Wbss_Firewall_Admin {
	public static function wbss_save() {
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['nonce'] ) || ! is_string( $_POST['nonce'] ) || ! check_ajax_referer( 'wbss_firewall', 'nonce', false ) ) {
			wp_send_json_error( null, 403 );
		}
		if ( isset( $_POST['enabled'] ) && '1' !== $_POST['enabled'] ) {
			wp_send_json_error( null, 400 );
		}
		$config = array( 'enabled' => isset( $_POST['enabled'] ) );
		foreach ( Wbss_Firewall::RULES as $rule ) {
			$value = isset( $_POST[ $rule ] ) && is_string( $_POST[ $rule ] ) ? sanitize_key( wp_unslash( $_POST[ $rule ] ) ) : '';
			if ( ! in_array( $value, Wbss_Firewall::MODES, true ) || $value !== $_POST[ $rule ] ) {
				wp_send_json_error( null, 400 );
			}
			$config[ $rule ] = $value;
		}
		if ( ! update_option( Wbss_Firewall::OPTION, $config, false ) && get_option( Wbss_Firewall::OPTION ) !== $config ) {
			wp_send_json_error( null, 500 );
		}
		wp_send_json_success( __( 'Firewall settings saved.', 'webfydev-botsentry-security' ) );
	}

	private static function wbss_recent() {
		global $wpdb;
		$privacy = Wbss_Settings::get_privacy_settings();
		if ( '1' !== get_option( Wbss_Activity_Log::SCHEMA ) || empty( $privacy['logging_enabled'] ) ) {
			return array();
		}
		$now = time();
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT rule_id, outcome, logged FROM %i WHERE category = %s AND logged > %d AND expires > %d ORDER BY logged DESC, id DESC LIMIT 5',
				Wbss_Activity_Log::wbss_table(),
				'firewall',
				Wbss_Settings::wbss_event_cutoff( $now, $privacy['event_retention_hours'] ),
				$now
			),
			ARRAY_A
		);
	}

	public static function wbss_render() {
		$config = Wbss_Firewall::wbss_settings();
		$rules  = Wbss_Firewall::wbss_rules();
		$recent = self::wbss_recent();
		$modes  = array(
			'monitor' => __( 'Monitor', 'webfydev-botsentry-security' ),
			'block'   => __( 'Block', 'webfydev-botsentry-security' ),
			'off'     => __( 'Off', 'webfydev-botsentry-security' ),
		);
		?>
		<form class="bs-panel wbss-firewall" data-error="<?php esc_attr_e( 'Settings not saved. Reload and try again.', 'webfydev-botsentry-security' ); ?>" data-confirm="<?php esc_attr_e( 'Blocking can affect legitimate visitors. Enable these blocking rules?', 'webfydev-botsentry-security' ); ?>">
			<?php wp_nonce_field( 'wbss_firewall', 'nonce', false ); ?>
			<input type="hidden" name="action" value="wbss_firewall">
			<div class="bs-setting-row">
				<div><div class="bs-inline-title"><strong><?php esc_html_e( 'Basic Firewall', 'webfydev-botsentry-security' ); ?></strong><span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span></div><small><?php esc_html_e( 'Inspect public requests that reach WordPress. Start with Monitor before blocking.', 'webfydev-botsentry-security' ); ?></small></div>
				<label class="bs-rule-switch"><input type="checkbox" role="switch" name="enabled" value="1" aria-label="<?php esc_attr_e( 'Enable firewall', 'webfydev-botsentry-security' ); ?>" <?php checked( $config['enabled'] ); ?>><span class="bs-rule-switch-track" aria-hidden="true"></span></label>
			</div>
			<div class="bs-crawler-grid">
				<?php foreach ( $rules as $key => $rule ) : ?>
					<article class="bs-provider-card">
						<div class="bs-provider-card-head"><span aria-hidden="true" class="dashicons <?php echo esc_attr( $rule[2] ); ?>"></span><strong><?php echo esc_html( $rule[0] ); ?></strong></div>
						<p><?php echo esc_html( $rule[1] ); ?></p>
						<div class="bs-provider-card-footer">
							<code><?php echo esc_html( 'FW_' . strtoupper( $key ) ); ?></code>
							<select name="<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( $rule[0] ); ?>">
							<?php foreach ( $modes as $mode => $label ) : ?>
								<option value="<?php echo esc_attr( $mode ); ?>" <?php selected( $config[ $key ], $mode ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
							</select>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
			<p><?php esc_html_e( 'Monitor records matches in Activity when logging is enabled. Block returns HTTP 403. Login, admin, REST and allowlisted IPs are excluded.', 'webfydev-botsentry-security' ); ?></p>
			<button type="submit" class="button button-primary bs-wp-button"><span class="dashicons dashicons-saved" aria-hidden="true"></span><?php esc_html_e( 'Save firewall settings', 'webfydev-botsentry-security' ); ?></button>
			<span role="status"></span>
		</form>
		<section class="bs-panel bs-panel-spaced wbss-firewall">
			<div class="bs-section-title"><h2><?php esc_html_e( 'Recently triggered rules', 'webfydev-botsentry-security' ); ?></h2><button type="button" class="bs-outline-button" data-view="activity"><?php esc_html_e( 'View Activity', 'webfydev-botsentry-security' ); ?></button></div>
			<?php if ( ! $recent ) : ?>
				<p><?php esc_html_e( 'No recent matches to show. Check that logging is enabled in Privacy & Logs.', 'webfydev-botsentry-security' ); ?></p>
			<?php endif; ?>
			<?php foreach ( $recent as $event ) : ?>
				<div class="bs-setting-row"><div><strong><?php echo esc_html( $event['rule_id'] ); ?></strong><small><?php echo esc_html( wp_date( 'Y-m-d H:i:s T', (int) $event['logged'] ) ); ?></small></div>
				<?php if ( 'blocked' === $event['outcome'] ) : ?>
					<span class="bs-badge bs-badge-red"><?php esc_html_e( 'Blocked', 'webfydev-botsentry-security' ); ?></span>
				<?php else : ?>
					<span class="bs-badge bs-badge-amber"><?php esc_html_e( 'Monitored', 'webfydev-botsentry-security' ); ?></span>
				<?php endif; ?></div>
			<?php endforeach; ?>
		</section>
		<?php
	}
}
