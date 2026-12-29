<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Custom_User_Agent_Admin {

	const PARENT_SLUG = 'botsentry-security';

	public function init() {
		add_action( 'admin_post_wbss_custom_user_agent_save', array( $this, 'handle_save_rule' ) );
		add_action( 'wp_ajax_wbss_custom_user_agent_save', array( $this, 'ajax_save_rule' ) );
		add_action( 'wp_ajax_wbss_custom_user_agent_toggle', array( $this, 'ajax_toggle_rule' ) );
		add_action( 'wp_ajax_wbss_custom_user_agent_delete', array( $this, 'ajax_delete_rule' ) );
		add_action( 'admin_post_wbss_custom_user_agent_toggle', array( $this, 'handle_toggle_rule' ) );
		add_action( 'admin_post_wbss_custom_user_agent_delete', array( $this, 'handle_delete_rule' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_' . self::PARENT_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_script(
			'wbss-custom-user-agent-rules',
			BOTSENTRY_PLUGIN_URL . 'assets/js/wbss-custom-user-agent-rules.js',
			array( 'botsentry-admin' ),
			BOTSENTRY_VERSION,
			true
		);

		wp_localize_script(
			'wbss-custom-user-agent-rules',
			'wbssCustomUserAgentRules',
			array(
				'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
				'catalogue'       => $this->get_match_catalogue(),
				'protectedTokens' => Wbss_Custom_User_Agent_Rules::get_protected_tokens(),
				'broadTokens'     => Wbss_Custom_User_Agent_Rules::get_broad_tokens(),
				'errors'          => $this->get_error_messages(),
				'strings'         => array(
					'saving'          => __( 'Saving…', 'webfydev-botsentry-security' ),
					'updating'        => __( 'Updating…', 'webfydev-botsentry-security' ),
					'deleting'        => __( 'Deleting…', 'webfydev-botsentry-security' ),
					'noRules'         => __( 'No custom rules yet. Add your first rule above.', 'webfydev-botsentry-security' ),
					'requestFailed'   => __( 'Could not save this rule. Please try again.', 'webfydev-botsentry-security' ),
					'invalidResponse' => __( 'The server returned an invalid response. Reload the page and try again.', 'webfydev-botsentry-security' ),
					'blockConfirm'    => __( 'This rule will block requests matching the signature. Continue?', 'webfydev-botsentry-security' ),
					'checkWaiting'    => __( 'Waiting for input', 'webfydev-botsentry-security' ),
					'checkReady'      => __( 'Ready', 'webfydev-botsentry-security' ),
					'checkReview'     => __( 'Review', 'webfydev-botsentry-security' ),
					'checkUnsafe'     => __( 'Not safe', 'webfydev-botsentry-security' ),
					'signatureEmpty'  => __( 'Enter a signature to validate it.', 'webfydev-botsentry-security' ),
					'signatureShort'  => __( 'Use at least 3 characters.', 'webfydev-botsentry-security' ),
					'signatureLong'   => __( 'Use no more than 256 characters.', 'webfydev-botsentry-security' ),
					'signatureBroad'  => __( 'This generic prefix may match legitimate browsers or many unrelated bots.', 'webfydev-botsentry-security' ),
					'signatureValid'  => __( 'Signature length and specificity look valid.', 'webfydev-botsentry-security' ),
					'protectedEmpty'  => __( 'Protected crawler signatures are checked as you type.', 'webfydev-botsentry-security' ),
					'protectedFound'  => __( 'This pattern overlaps a protected search crawler and cannot be saved.', 'webfydev-botsentry-security' ),
					'protectedClear'  => __( 'No protected search crawler overlap detected.', 'webfydev-botsentry-security' ),
					'previewEmpty'    => __( 'Enter a signature to preview possible overlaps.', 'webfydev-botsentry-security' ),
					'previewNone'     => __( 'No catalogue or enabled custom-rule overlap detected.', 'webfydev-botsentry-security' ),
					'previewMatches'  => __( 'Possible overlap with:', 'webfydev-botsentry-security' ),
					'blockSelected'   => __( 'Block action selected. You will be asked to confirm before saving.', 'webfydev-botsentry-security' ),
					'noBlockSelected' => __( 'Allow or Monitor is selected; no blocking confirmation is needed.', 'webfydev-botsentry-security' ),
					'moreMatches'     => __( 'Additional matches:', 'webfydev-botsentry-security' ),
				),
			)
		);
	}

	public function handle_save_rule() {
		$this->require_manage_options();

		$result = $this->save_submitted_rule();
		if ( empty( $result['success'] ) ) {
			$this->redirect_to_dashboard( array( 'wbss_ua_error' => $result['error'] ) );
		}

		$this->redirect_to_dashboard( array( 'wbss_ua_msg' => $result['message'] ) );
	}

	public function ajax_save_rule() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'code'    => 'forbidden',
					'message' => __( 'You do not have permission to manage custom User-Agent rules.', 'webfydev-botsentry-security' ),
				),
				403
			);
		}

		$result = $this->save_submitted_rule();
		if ( empty( $result['success'] ) ) {
			$errors = $this->get_error_messages();
			$error  = $result['error'];
			$status = 'rule_not_found' === $error ? 404 : ( 'save_failed' === $error ? 500 : 400 );
			wp_send_json_error(
				array(
					'code'    => $error,
					'message' => isset( $errors[ $error ] ) ? $errors[ $error ] : $errors['save_failed'],
				),
				$status
			);
		}

		$rules = Wbss_Custom_User_Agent_Rules::get_rules();
		wp_send_json_success(
			array(
				'operation'  => $result['message'],
				'message'    => 'added' === $result['message'] ? __( 'Custom User-Agent rule added.', 'webfydev-botsentry-security' ) : __( 'Custom User-Agent rule updated.', 'webfydev-botsentry-security' ),
				'rule_id'    => $result['rule']['id'],
				'rule_html'  => $this->get_rule_row_html( $result['rule'] ),
				'total'      => count( $rules ),
				'active'     => $this->count_enabled( $rules ),
				'count_text' => $this->wbss_rule_counts( $rules ),
			)
		);
	}

	public function handle_toggle_rule() {
		$this->require_manage_options();

		$rule_id = $this->get_post_rule_id( 'wbss_custom_user_agent_toggle' );
		$rule    = Wbss_Custom_User_Agent_Rules::get_rule( $rule_id );
		if ( null === $rule ) {
			$this->redirect_to_dashboard( array( 'wbss_ua_error' => 'rule_not_found' ) );
		}

		$now_enabled = empty( $rule['enabled'] );
		Wbss_Custom_User_Agent_Rules::set_enabled( $rule_id, $now_enabled );
		$this->redirect_to_dashboard( array( 'wbss_ua_msg' => $now_enabled ? 'resumed' : 'paused' ) );
	}

	public function ajax_toggle_rule() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'code'    => 'forbidden',
					'message' => __( 'You do not have permission to manage custom User-Agent rules.', 'webfydev-botsentry-security' ),
				),
				403
			);
		}

		$rule_id = $this->get_post_rule_id( 'wbss_custom_user_agent_toggle' );
		$rule    = Wbss_Custom_User_Agent_Rules::get_rule( $rule_id );
		if ( '' === $rule_id || null === $rule ) {
			wp_send_json_error(
				array(
					'code'    => 'rule_not_found',
					'message' => $this->get_error_messages()['rule_not_found'],
				),
				404
			);
		}

		$now_enabled = empty( $rule['enabled'] );
		if ( ! Wbss_Custom_User_Agent_Rules::set_enabled( $rule_id, $now_enabled ) ) {
			wp_send_json_error(
				array(
					'code'    => 'save_failed',
					'message' => $this->get_error_messages()['save_failed'],
				),
				500
			);
		}

		$updated_rule = Wbss_Custom_User_Agent_Rules::get_rule( $rule_id );
		if ( null === $updated_rule ) {
			wp_send_json_error(
				array(
					'code'    => 'save_failed',
					'message' => $this->get_error_messages()['save_failed'],
				),
				500
			);
		}

		$rules = Wbss_Custom_User_Agent_Rules::get_rules();
		wp_send_json_success(
			array(
				'rule_id'    => $rule_id,
				'rule_html'  => $this->get_rule_row_html( $updated_rule ),
				'message'    => $now_enabled ? __( 'Custom User-Agent rule resumed.', 'webfydev-botsentry-security' ) : __( 'Custom User-Agent rule paused.', 'webfydev-botsentry-security' ),
				'count_text' => $this->wbss_rule_counts( $rules ),
			)
		);
	}

	public function handle_delete_rule() {
		$this->require_manage_options();

		$deleted = Wbss_Custom_User_Agent_Rules::delete_rule( $this->get_post_rule_id( 'wbss_custom_user_agent_delete' ) );
		$this->redirect_to_dashboard( $deleted ? array( 'wbss_ua_msg' => 'deleted' ) : array( 'wbss_ua_error' => 'rule_not_found' ) );
	}

	public function ajax_delete_rule() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'code'    => 'forbidden',
					'message' => __( 'You do not have permission to manage custom User-Agent rules.', 'webfydev-botsentry-security' ),
				),
				403
			);
		}

		$rule_id = $this->get_post_rule_id( 'wbss_custom_user_agent_delete' );
		if ( '' === $rule_id || ! Wbss_Custom_User_Agent_Rules::delete_rule( $rule_id ) ) {
			wp_send_json_error(
				array(
					'code'    => 'rule_not_found',
					'message' => $this->get_error_messages()['rule_not_found'],
				),
				404
			);
		}

		$rules = Wbss_Custom_User_Agent_Rules::get_rules();
		wp_send_json_success(
			array(
				'rule_id'    => $rule_id,
				'message'    => __( 'Custom User-Agent rule deleted.', 'webfydev-botsentry-security' ),
				'count_text' => $this->wbss_rule_counts( $rules ),
			)
		);
	}

	public function render_fragment() {
		$rules = Wbss_Custom_User_Agent_Rules::get_rules();
		?>
		<div class="bs-panel">
			<div class="bs-crawler-intro">
				<div>
					<div class="bs-inline-title">
						<h2><?php esc_html_e( 'Custom User-Agent Rules', 'webfydev-botsentry-security' ); ?></h2>
						<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
					</div>
					<p><?php esc_html_e( 'Create simple rules for crawlers or bots that are not included in the standard catalogue.', 'webfydev-botsentry-security' ); ?></p>
				</div>
			</div>

			<div class="bs-info-note">
				<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
				<span><?php esc_html_e( 'Use a specific, documented signature. Avoid broad patterns that could accidentally match legitimate browsers or search engines. Matching is literal text only — never a regular expression or code.', 'webfydev-botsentry-security' ); ?></span>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbss-custom-ua-form">
				<input type="hidden" name="action" value="wbss_custom_user_agent_save">
				<?php wp_nonce_field( 'wbss_custom_user_agent_save' ); ?>

				<div class="bs-custom-rule-form">
					<label>
						<span><?php esc_html_e( 'Rule name', 'webfydev-botsentry-security' ); ?></span>
						<input type="text" id="wbss-ua-name" name="wbss_ua_name" maxlength="100" required placeholder="<?php esc_attr_e( 'Example: My SEO crawler', 'webfydev-botsentry-security' ); ?>" value="">
					</label>
					<label>
						<span><?php esc_html_e( 'Match type', 'webfydev-botsentry-security' ); ?></span>
						<select id="wbss-ua-match-type" name="wbss_ua_match_type">
							<option value="contains" selected><?php esc_html_e( 'Contains', 'webfydev-botsentry-security' ); ?></option>
							<option value="exact"><?php esc_html_e( 'Exact', 'webfydev-botsentry-security' ); ?></option>
						</select>
					</label>
					<label>
						<span><?php esc_html_e( 'User-Agent contains', 'webfydev-botsentry-security' ); ?></span>
						<input type="text" id="wbss-ua-value" name="wbss_ua_value" maxlength="256" required placeholder="<?php esc_attr_e( 'Enter a User-Agent signature', 'webfydev-botsentry-security' ); ?>" value="">
					</label>
					<label>
						<span><?php esc_html_e( 'Action', 'webfydev-botsentry-security' ); ?></span>
						<select id="wbss-ua-action" name="wbss_ua_action">
							<option value="monitor" selected><?php esc_html_e( 'Monitor', 'webfydev-botsentry-security' ); ?></option>
							<option value="allow"><?php esc_html_e( 'Allow', 'webfydev-botsentry-security' ); ?></option>
							<option value="block"><?php esc_html_e( 'Block', 'webfydev-botsentry-security' ); ?></option>
						</select>
					</label>
					<label>
						<span><?php esc_html_e( 'Note (optional)', 'webfydev-botsentry-security' ); ?></span>
						<input type="text" id="wbss-ua-note" name="wbss_ua_note" maxlength="200" placeholder="<?php esc_attr_e( 'Why this rule exists', 'webfydev-botsentry-security' ); ?>" value="">
					</label>
					<button type="submit" class="button button-primary bs-wp-button" id="wbss-ua-submit">
						<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
						<?php esc_html_e( 'Add rule', 'webfydev-botsentry-security' ); ?>
					</button>
				</div>
			</form>

			<div class="bs-table-wrap wbss-rules-table-wrap">
				<table class="bs-table wbss-rules-table" id="wbss-custom-rules-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Rule name', 'webfydev-botsentry-security' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'webfydev-botsentry-security' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Match type', 'webfydev-botsentry-security' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Action', 'webfydev-botsentry-security' ); ?></th>
							<th scope="col" class="wbss-rule-operation-column"><?php esc_html_e( 'Operation', 'webfydev-botsentry-security' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $rules ) ) : ?>
							<tr>
								<td colspan="5"><?php esc_html_e( 'No custom rules yet. Add your first rule above.', 'webfydev-botsentry-security' ); ?></td>
							</tr>
						<?php else : ?>
							<?php foreach ( $rules as $rule ) : ?>
								<?php $this->render_rule_row( $rule ); ?>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<div class="bs-confirm-overlay wbss-ua-edit-overlay" id="wbss-ua-edit-overlay" hidden>
				<section class="bs-confirm-dialog wbss-ua-edit-dialog" role="dialog" aria-modal="true" aria-labelledby="wbss-ua-edit-title" aria-describedby="wbss-ua-edit-description" tabindex="-1">
					<div class="bs-section-title">
						<div>
							<h2 id="wbss-ua-edit-title"><?php esc_html_e( 'Edit custom User-Agent rule', 'webfydev-botsentry-security' ); ?></h2>
							<p id="wbss-ua-edit-description"><?php esc_html_e( 'Update the rule and save without leaving this page.', 'webfydev-botsentry-security' ); ?></p>
						</div>
						<button type="button" class="bs-outline-button" data-wbss-close-edit aria-label="<?php esc_attr_e( 'Close edit dialog', 'webfydev-botsentry-security' ); ?>">
							<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
						</button>
					</div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbss-custom-ua-edit-form">
						<input type="hidden" name="action" value="wbss_custom_user_agent_save">
						<input type="hidden" name="wbss_ua_rule_id" id="wbss-ua-edit-id" value="">
						<?php wp_nonce_field( 'wbss_custom_user_agent_save', 'wbss_ua_edit_nonce' ); ?>
						<div class="bs-custom-rule-form">
							<label>
								<span><?php esc_html_e( 'Rule name', 'webfydev-botsentry-security' ); ?></span>
								<input type="text" id="wbss-ua-edit-name" name="wbss_ua_name" maxlength="100" required>
							</label>
							<label>
								<span><?php esc_html_e( 'Match type', 'webfydev-botsentry-security' ); ?></span>
								<select id="wbss-ua-edit-match-type" name="wbss_ua_match_type">
									<option value="contains"><?php esc_html_e( 'Contains', 'webfydev-botsentry-security' ); ?></option>
									<option value="exact"><?php esc_html_e( 'Exact', 'webfydev-botsentry-security' ); ?></option>
								</select>
							</label>
							<label>
								<span><?php esc_html_e( 'User-Agent signature', 'webfydev-botsentry-security' ); ?></span>
								<input type="text" id="wbss-ua-edit-value" name="wbss_ua_value" maxlength="256" required>
							</label>
							<label>
								<span><?php esc_html_e( 'Action', 'webfydev-botsentry-security' ); ?></span>
								<select id="wbss-ua-edit-action" name="wbss_ua_action">
									<option value="monitor"><?php esc_html_e( 'Monitor', 'webfydev-botsentry-security' ); ?></option>
									<option value="allow"><?php esc_html_e( 'Allow', 'webfydev-botsentry-security' ); ?></option>
									<option value="block"><?php esc_html_e( 'Block', 'webfydev-botsentry-security' ); ?></option>
								</select>
							</label>
							<label>
								<span><?php esc_html_e( 'Note (optional)', 'webfydev-botsentry-security' ); ?></span>
								<input type="text" id="wbss-ua-edit-note" name="wbss_ua_note" maxlength="200">
							</label>
						</div>
						<div class="bs-confirm-actions wbss-ua-edit-actions">
							<button type="button" class="bs-outline-button" data-wbss-close-edit><?php esc_html_e( 'Cancel', 'webfydev-botsentry-security' ); ?></button>
							<button type="submit" class="button button-primary bs-wp-button" id="wbss-ua-edit-submit">
								<span class="dashicons dashicons-yes" aria-hidden="true"></span>
								<?php esc_html_e( 'Save changes', 'webfydev-botsentry-security' ); ?>
							</button>
						</div>
						<p class="wbss-ua-edit-status" id="wbss-ua-edit-status" role="status" aria-live="polite"></p>
					</form>
				</section>
			</div>

			<div class="bs-table-foot">
				<span id="wbss-rules-count">
					<?php

					echo esc_html( $this->wbss_rule_counts( $rules ) );
					?>
				</span>
				<span id="wbss-ua-save-status" role="status" aria-live="polite"></span>
			</div>
		</div>
		<?php
	}

	public function render_notices() {

		if ( ! isset( $_GET['wbss_notice'] ) || ! is_string( $_GET['wbss_notice'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['wbss_notice'] ) ), 'wbss_ua_notice' ) ) {
			return;
		}
		$message = isset( $_GET['wbss_ua_msg'] ) && is_string( $_GET['wbss_ua_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['wbss_ua_msg'] ) ) : '';
		$error   = isset( $_GET['wbss_ua_error'] ) && is_string( $_GET['wbss_ua_error'] ) ? sanitize_text_field( wp_unslash( $_GET['wbss_ua_error'] ) ) : '';

		$success_messages = array(
			'added'   => __( 'Custom User-Agent rule added.', 'webfydev-botsentry-security' ),
			'updated' => __( 'Custom User-Agent rule updated.', 'webfydev-botsentry-security' ),
			'deleted' => __( 'Custom User-Agent rule deleted.', 'webfydev-botsentry-security' ),
			'paused'  => __( 'Custom User-Agent rule paused. It will not act on requests while paused.', 'webfydev-botsentry-security' ),
			'resumed' => __( 'Custom User-Agent rule resumed.', 'webfydev-botsentry-security' ),
		);
		$error_messages   = $this->get_error_messages();

		if ( isset( $success_messages[ $message ] ) ) {
			echo '<div class="notice notice-success is-dismissible" id="wbss-ua-notice-success"><p>' . esc_html( $success_messages[ $message ] ) . '</p></div>';
		} elseif ( isset( $error_messages[ $error ] ) || isset( $error_messages[ $message ] ) ) {
			$text = isset( $error_messages[ $error ] ) ? $error_messages[ $error ] : $error_messages[ $message ];
			echo '<div class="notice notice-error is-dismissible" id="wbss-ua-notice-error"><p>' . esc_html( $text ) . '</p></div>';
		}
	}

	private function render_rule_row( $rule ) {
		$enabled    = ! empty( $rule['enabled'] );
		$action     = isset( $rule['action'] ) && is_string( $rule['action'] ) ? $rule['action'] : 'monitor';
		$match_type = isset( $rule['match_type'] ) && 'exact' === $rule['match_type'] ? 'exact' : 'contains';
		$detail     = $rule['value'] . ( ! empty( $rule['note'] ) ? ' · ' . $rule['note'] : '' );

		$edit_label = __( 'Edit rule:', 'webfydev-botsentry-security' ) . ' ' . $rule['name'];

		$toggle_label = ( $enabled ? __( 'Pause rule:', 'webfydev-botsentry-security' ) : __( 'Resume rule:', 'webfydev-botsentry-security' ) ) . ' ' . $rule['name'];

		$delete_label = __( 'Delete rule:', 'webfydev-botsentry-security' ) . ' ' . $rule['name'];
		?>
		<tr
			data-wbss-rule-id="<?php echo esc_attr( $rule['id'] ); ?>"
			data-wbss-rule-name="<?php echo esc_attr( $rule['name'] ); ?>"
			data-wbss-rule-value="<?php echo esc_attr( $rule['value'] ); ?>"
			data-wbss-rule-match-type="<?php echo esc_attr( $match_type ); ?>"
			data-wbss-rule-action="<?php echo esc_attr( $action ); ?>"
			data-wbss-rule-note="<?php echo esc_attr( $rule['note'] ); ?>"
			data-wbss-rule-enabled="<?php echo $enabled ? '1' : '0'; ?>"
		>
			<td>
				<strong><?php echo esc_html( $rule['name'] ); ?></strong>
				<small><?php echo esc_html( $detail ); ?></small>
			</td>
			<td>
				<?php
				echo $enabled ? '<span class="bs-badge bs-badge-green">' . esc_html__( 'Active', 'webfydev-botsentry-security' ) . '</span>' : '<span class="bs-badge bs-badge-neutral">' . esc_html__( 'Paused', 'webfydev-botsentry-security' ) . '</span>';
				?>
			</td>
			<td>
				<?php echo esc_html( 'exact' === $match_type ? __( 'Exact', 'webfydev-botsentry-security' ) : __( 'Contains', 'webfydev-botsentry-security' ) ); ?>
			</td>
			<td>
				<?php echo wp_kses_post( $this->action_badge( $action ) ); ?>
			</td>
			<td class="wbss-rule-operation-column">
				<div class="wbss-rule-operation">
					<button type="button" class="bs-small-button wbss-operation-button" data-wbss-edit-rule="<?php echo esc_attr( $rule['id'] ); ?>" aria-label="<?php echo esc_attr( $edit_label ); ?>" title="<?php echo esc_attr( $edit_label ); ?>">
						<span class="dashicons dashicons-edit" aria-hidden="true"></span>
					</button>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wbss-operation-form">
						<input type="hidden" name="action" value="wbss_custom_user_agent_toggle">
						<input type="hidden" name="wbss_ua_rule_id" value="<?php echo esc_attr( $rule['id'] ); ?>">
						<?php wp_nonce_field( 'wbss_custom_user_agent_toggle' ); ?>
						<button type="submit" class="bs-small-button wbss-operation-button" aria-label="<?php echo esc_attr( $toggle_label ); ?>" title="<?php echo esc_attr( $toggle_label ); ?>">
							<span class="dashicons <?php echo $enabled ? 'dashicons-controls-pause' : 'dashicons-controls-play'; ?>" aria-hidden="true"></span>
						</button>
					</form>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wbss-operation-form wbss-delete-form">
						<input type="hidden" name="action" value="wbss_custom_user_agent_delete">
						<input type="hidden" name="wbss_ua_rule_id" value="<?php echo esc_attr( $rule['id'] ); ?>">
						<?php wp_nonce_field( 'wbss_custom_user_agent_delete' ); ?>
						<button type="submit" class="bs-small-button bs-danger-outline wbss-operation-button" aria-label="<?php echo esc_attr( $delete_label ); ?>" title="<?php echo esc_attr( $delete_label ); ?>" data-wbss-delete-rule="<?php echo esc_attr( $rule['name'] ); ?>">
							<span class="dashicons dashicons-trash" aria-hidden="true"></span>
						</button>
					</form>
				</div>
			</td>
		</tr>
		<?php
	}

	private function action_badge( $action ) {
		$map   = array(
			'allow'   => array( 'green', __( 'Allow', 'webfydev-botsentry-security' ) ),
			'monitor' => array( 'amber', __( 'Monitor', 'webfydev-botsentry-security' ) ),
			'block'   => array( 'red', __( 'Block', 'webfydev-botsentry-security' ) ),
		);
		$entry = isset( $map[ $action ] ) ? $map[ $action ] : $map['monitor'];

		return '<span class="bs-badge bs-badge-' . esc_attr( $entry[0] ) . '">' . esc_html( $entry[1] ) . '</span>';
	}

	private function get_post_rule_id( $action ) {
		if ( ! wp_doing_ajax() ) {
			if ( ! isset( $_POST['_wpnonce'] ) || ! is_string( $_POST['_wpnonce'] ) ) {
				wp_nonce_ays( $action );
			}
			check_admin_referer( $action );
		} elseif ( ! isset( $_POST['_wpnonce'] ) || ! is_string( $_POST['_wpnonce'] ) || ! check_ajax_referer( $action, '_wpnonce', false ) ) {
			$this->wbss_nonce_error();
		}
		return isset( $_POST['wbss_ua_rule_id'] ) && is_string( $_POST['wbss_ua_rule_id'] ) ? sanitize_key( wp_unslash( $_POST['wbss_ua_rule_id'] ) ) : '';
	}

	private function wbss_nonce_error() {
		wp_send_json_error(
			array(
				'code'    => 'invalid_nonce',
				'message' => __( 'Your session expired. Reload the page and try again.', 'webfydev-botsentry-security' ),
			),
			403
		);
	}

	private function save_submitted_rule() {
		if ( ! wp_doing_ajax() ) {
			$field = isset( $_POST['wbss_ua_edit_nonce'] ) ? 'wbss_ua_edit_nonce' : '_wpnonce';
			if ( ! isset( $_POST[ $field ] ) || ! is_string( $_POST[ $field ] ) ) {
				wp_nonce_ays( 'wbss_custom_user_agent_save' );
			}
			check_admin_referer( 'wbss_custom_user_agent_save', $field );
		} elseif ( ! isset( $_POST['_wpnonce'] ) || ! is_string( $_POST['_wpnonce'] ) || ! check_ajax_referer( 'wbss_custom_user_agent_save', '_wpnonce', false ) ) {
			$this->wbss_nonce_error();
		}
		$has_rule_id = isset( $_POST['wbss_ua_rule_id'] );
		$rule_id     = $has_rule_id && is_string( $_POST['wbss_ua_rule_id'] ) ? sanitize_key( wp_unslash( $_POST['wbss_ua_rule_id'] ) ) : '';
		if ( $has_rule_id && '' === $rule_id ) {
			return array(
				'success' => false,
				'error'   => 'rule_not_found',
			);
		}

		$input     = array(
			'name'       => isset( $_POST['wbss_ua_name'] ) && is_string( $_POST['wbss_ua_name'] ) ? sanitize_text_field( wp_unslash( $_POST['wbss_ua_name'] ) ) : '',
			'match_type' => isset( $_POST['wbss_ua_match_type'] ) && is_string( $_POST['wbss_ua_match_type'] ) ? sanitize_key( wp_unslash( $_POST['wbss_ua_match_type'] ) ) : '',
			'value'      => isset( $_POST['wbss_ua_value'] ) && is_string( $_POST['wbss_ua_value'] ) ? sanitize_text_field( wp_unslash( $_POST['wbss_ua_value'] ) ) : '',
			'action'     => isset( $_POST['wbss_ua_action'] ) && is_string( $_POST['wbss_ua_action'] ) ? sanitize_key( wp_unslash( $_POST['wbss_ua_action'] ) ) : '',
			'note'       => isset( $_POST['wbss_ua_note'] ) && is_string( $_POST['wbss_ua_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['wbss_ua_note'] ) ) : '',
		);
		$validated = Wbss_Custom_User_Agent_Rules::validate_and_sanitize( $input );
		if ( ! empty( $validated['errors'] ) ) {
			return array(
				'success' => false,
				'error'   => $validated['errors'][0],
				'rule_id' => $rule_id,
			);
		}

		if ( '' !== $rule_id ) {
			if ( null === Wbss_Custom_User_Agent_Rules::get_rule( $rule_id ) ) {
				return array(
					'success' => false,
					'error'   => 'rule_not_found',
					'rule_id' => $rule_id,
				);
			}
			if ( ! Wbss_Custom_User_Agent_Rules::update_rule( $rule_id, $validated['rule'] ) ) {
				return array(
					'success' => false,
					'error'   => 'save_failed',
					'rule_id' => $rule_id,
				);
			}
			$rule = Wbss_Custom_User_Agent_Rules::get_rule( $rule_id );
			if ( null === $rule ) {
				return array(
					'success' => false,
					'error'   => 'save_failed',
					'rule_id' => $rule_id,
				);
			}

			return array(
				'success' => true,
				'message' => 'updated',
				'rule'    => $rule,
			);
		}

		$new_id = Wbss_Custom_User_Agent_Rules::add_rule( $validated['rule'] );
		if ( false === $new_id ) {
			return array(
				'success' => false,
				'error'   => 'save_failed',
			);
		}
		$rule = Wbss_Custom_User_Agent_Rules::get_rule( $new_id );
		if ( null === $rule ) {
			return array(
				'success' => false,
				'error'   => 'save_failed',
			);
		}

		return array(
			'success' => true,
			'message' => 'added',
			'rule'    => $rule,
		);
	}

	private function get_error_messages() {
		return array(
			'rule_name_required'  => __( 'Please enter a rule name.', 'webfydev-botsentry-security' ),
			'signature_required'  => __( 'Please enter a User-Agent signature.', 'webfydev-botsentry-security' ),
			'signature_too_short' => __( 'The signature is too short. Use at least 3 characters.', 'webfydev-botsentry-security' ),
			'signature_too_long'  => __( 'The signature is too long. Maximum 256 characters.', 'webfydev-botsentry-security' ),
			'signature_too_broad' => __( 'That signature is too broad. Use a specific User-Agent token instead of a generic browser or bot prefix.', 'webfydev-botsentry-security' ),
			'protected_crawler'   => __( 'This signature overlaps a protected core search crawler. Custom rules cannot override Googlebot, Bingbot, DuckDuckBot or Yahoo Slurp.', 'webfydev-botsentry-security' ),
			'invalid_match_type'  => __( 'Please choose a valid match type.', 'webfydev-botsentry-security' ),
			'invalid_action'      => __( 'Please choose a valid action: Allow, Monitor or Block.', 'webfydev-botsentry-security' ),
			'rule_not_found'      => __( 'That custom rule no longer exists. It may have been deleted.', 'webfydev-botsentry-security' ),
			'save_failed'         => __( 'Could not save this custom rule. Please try again.', 'webfydev-botsentry-security' ),
		);
	}

	private function get_match_catalogue() {
		$entries   = array_merge( Wbss_Search_Engine_Catalog::get_catalogue(), Wbss_Ai_Crawler_Catalog::get_catalogue() );
		$catalogue = array();
		foreach ( $entries as $entry ) {
			$catalogue[] = array(
				'name'       => $entry['name'],
				'signatures' => $entry['signatures'],
			);
		}

		return $catalogue;
	}

	private function get_rule_row_html( $rule ) {
		ob_start();
		$this->render_rule_row( $rule );
		return ob_get_clean();
	}

	private function wbss_rule_counts( $rules ) {
		return __( 'Rules:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( count( $rules ) ) . ' · ' . __( 'Active:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( $this->count_enabled( $rules ) );
	}

	private function count_enabled( $rules ) {
		$count = 0;
		foreach ( $rules as $rule ) {
			if ( ! empty( $rule['enabled'] ) ) {
				++$count;
			}
		}

		return $count;
	}

	private function require_manage_options() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage custom User-Agent rules.', 'webfydev-botsentry-security' ) );
		}
	}

	private function redirect_to_dashboard( $args ) {
		$args['wbss_notice'] = wp_create_nonce( 'wbss_ua_notice' );
		wp_safe_redirect(
			add_query_arg(
				$args,
				admin_url( 'admin.php?page=' . self::PARENT_SLUG )
			)
		);
		exit;
	}
}
