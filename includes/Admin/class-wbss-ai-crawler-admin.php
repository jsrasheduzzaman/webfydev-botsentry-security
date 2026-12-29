<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Ai_Crawler_Admin {

	const PARENT_SLUG = 'botsentry-security';

	const SETTINGS_GROUP = 'wbss_ai_crawler_rules';

	public function init() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_wbss_save_ai_crawler_rules', array( $this, 'ajax_save_rules' ) );
	}

	public function register_settings() {
		register_setting(
			self::SETTINGS_GROUP,
			Wbss_Ai_Crawler_Policies::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Wbss_Ai_Crawler_Policies', 'sanitize_policies' ),
				'default'           => array(),
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			Wbss_Ai_Crawler_Policies::ENABLED_PROVIDERS_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Wbss_Ai_Crawler_Policies', 'sanitize_enabled_providers' ),
				'default'           => array(),
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			Wbss_Ai_Crawler_Policies::ENABLED_OPTION,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( 'Wbss_Ai_Crawler_Policies', 'sanitize_enabled' ),
				'default'           => '1',
			)
		);
	}

	public function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_' . self::PARENT_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_script(
			'wbss-ai-crawler-rules',
			BOTSENTRY_PLUGIN_URL . 'assets/js/wbss-ai-crawler-rules.js',
			array( 'botsentry-admin' ),
			BOTSENTRY_VERSION,
			true
		);

		wp_localize_script(
			'wbss-ai-crawler-rules',
			'wbssAiCrawlerRules',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'messages' => array(
					'saving' => __( 'Saving…', 'webfydev-botsentry-security' ),
					'saved'  => __( 'AI crawler rules saved.', 'webfydev-botsentry-security' ),
					'dirty'  => __( 'Unsaved changes — press “Save AI crawler rules”.', 'webfydev-botsentry-security' ),
					'error'  => __( 'Could not save AI crawler rules. Please try again.', 'webfydev-botsentry-security' ),
				),
			)
		);
	}

	public function ajax_save_rules() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! is_string( $_POST['_wpnonce'] ) || ! check_ajax_referer( self::SETTINGS_GROUP . '-options', '_wpnonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Your session expired. Reload the page and try again.', 'webfydev-botsentry-security' ) ),
				403
			);
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You do not have permission to change AI crawler rules.', 'webfydev-botsentry-security' ) ),
				403
			);
			return;
		}

		$option_page = isset( $_POST['option_page'] ) && is_string( $_POST['option_page'] ) ? sanitize_key( wp_unslash( $_POST['option_page'] ) ) : '';
		if ( self::SETTINGS_GROUP !== $option_page ) {
			wp_send_json_error(
				array( 'message' => __( 'The crawler settings request was invalid.', 'webfydev-botsentry-security' ) ),
				400
			);
			return;
		}

		if ( ! isset( $_POST[ Wbss_Ai_Crawler_Policies::OPTION ], $_POST[ Wbss_Ai_Crawler_Policies::ENABLED_PROVIDERS_OPTION ] )
			|| ! is_array( $_POST[ Wbss_Ai_Crawler_Policies::OPTION ] )
			|| ! is_array( $_POST[ Wbss_Ai_Crawler_Policies::ENABLED_PROVIDERS_OPTION ] ) ) {
			wp_send_json_error(
				array( 'message' => __( 'The crawler settings form contained invalid data.', 'webfydev-botsentry-security' ) ),
				400
			);
			return;
		}

		$policies    = Wbss_Ai_Crawler_Policies::sanitize_policies( array_map( 'sanitize_text_field', wp_unslash( $_POST[ Wbss_Ai_Crawler_Policies::OPTION ] ) ) );
		$enabled_map = Wbss_Ai_Crawler_Policies::sanitize_enabled_providers( array_map( 'sanitize_text_field', wp_unslash( $_POST[ Wbss_Ai_Crawler_Policies::ENABLED_PROVIDERS_OPTION ] ) ) );

		$previous_policies = get_option( Wbss_Ai_Crawler_Policies::OPTION, null );
		$previous_enabled  = get_option( Wbss_Ai_Crawler_Policies::ENABLED_PROVIDERS_OPTION, null );
		$expected_policies = $policies;
		$expected_enabled  = $enabled_map;
		if ( is_array( $previous_policies ) ) {
			ksort( $previous_policies );
			ksort( $expected_policies );
		}
		if ( is_array( $previous_enabled ) ) {
			ksort( $previous_enabled );
			ksort( $expected_enabled );
		}

		$policies_unchanged = is_array( $previous_policies ) && $previous_policies === $expected_policies;
		$enabled_unchanged  = is_array( $previous_enabled ) && $previous_enabled === $expected_enabled;

		$policies_updated = update_option( Wbss_Ai_Crawler_Policies::OPTION, $policies );
		$enabled_updated  = update_option( Wbss_Ai_Crawler_Policies::ENABLED_PROVIDERS_OPTION, $enabled_map );

		$failed_options = array();
		if ( ! $policies_updated && ! $policies_unchanged ) {
			$failed_options[] = Wbss_Ai_Crawler_Policies::OPTION;
		}
		if ( ! $enabled_updated && ! $enabled_unchanged ) {
			$failed_options[] = Wbss_Ai_Crawler_Policies::ENABLED_PROVIDERS_OPTION;
		}

		if ( $failed_options ) {
			wp_send_json_error(
				array( 'message' => __( 'AI crawler rules could not be stored. Please try again.', 'webfydev-botsentry-security' ) ),
				500
			);
			return;
		}

		wp_send_json_success(
			array( 'message' => __( 'AI crawler rules saved.', 'webfydev-botsentry-security' ) )
		);
	}

	public function render_fragment() {
		$policies     = Wbss_Ai_Crawler_Policies::get_policies();
		$counts       = Wbss_Ai_Crawler_Policies::get_counts();
		$enabled_map  = Wbss_Ai_Crawler_Policies::get_enabled_providers();
		$groups       = Wbss_Ai_Crawler_Catalog::get_groups();
		$entries      = Wbss_Ai_Crawler_Catalog::get_catalogue();
		$group_labels = array();
		foreach ( $entries as $entry ) {
			$group_labels[ $entry['group'] ] = $groups[ $entry['group'] ];
		}

		$showing_text = __( 'Catalogue entries:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( $counts['total'] );

		$policy_counts_text = __( 'Allowed:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( $counts['allow'] ) . ' · ' . __( 'Monitored:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( $counts['monitor'] ) . ' · ' . __( 'Blocked:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( $counts['block'] );
		?>
		<form method="post" action="options.php" id="wbss-ai-crawler-form">
			<?php settings_fields( self::SETTINGS_GROUP ); ?>
			<input type="hidden" name="<?php echo esc_attr( Wbss_Ai_Crawler_Policies::ENABLED_OPTION ); ?>" value="<?php echo esc_attr( Wbss_Ai_Crawler_Policies::is_enabled() ? '1' : '0' ); ?>">

			<div class="bs-panel bs-crawler-panel">
				<div class="bs-crawler-intro">
					<div>
						<div class="bs-inline-title">
							<h2><?php esc_html_e( 'AI Crawler Rules', 'webfydev-botsentry-security' ); ?></h2>
							<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
						</div>
						<p><?php esc_html_e( 'Choose how supported AI and data-collection crawlers should interact with your content.', 'webfydev-botsentry-security' ); ?></p>
					</div>
					<div class="bs-crawler-count">
						<strong><?php echo esc_html( (string) $counts['total'] ); ?></strong>
						<span><?php esc_html_e( 'catalogue entries', 'webfydev-botsentry-security' ); ?></span>
					</div>
				</div>

				<div class="bs-info-note">
					<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Live policies: the switch activates or pauses a rule; the action selector chooses Allow, Monitor or Block. Search and user-requested fetchers default to Allow, training-only crawlers default to Block, and general data crawlers default to Monitor. Check each verification badge before blocking because a User-Agent string alone does not prove crawler identity. Google-Extended is an AI training token only — it never blocks Googlebot — and Applebot-Extended stays distinct from standard Applebot.', 'webfydev-botsentry-security' ); ?></span>
				</div>

				<div class="bs-toolbar">
					<label class="bs-search">
						<span class="screen-reader-text"><?php esc_html_e( 'Search AI crawler providers', 'webfydev-botsentry-security' ); ?></span>
						<span class="dashicons dashicons-search" aria-hidden="true"></span>
						<input type="search" id="wbss-ai-crawler-search" placeholder="<?php esc_attr_e( 'Search providers or User-Agent…', 'webfydev-botsentry-security' ); ?>">
					</label>
					<label class="bs-filter-label">
						<span><?php esc_html_e( 'Category', 'webfydev-botsentry-security' ); ?></span>
						<select id="wbss-ai-crawler-group-filter">
							<option value="all"><?php esc_html_e( 'All categories', 'webfydev-botsentry-security' ); ?></option>
							<?php foreach ( $group_labels as $group_key => $group_label ) : ?>
								<option value="<?php echo esc_attr( $group_key ); ?>"><?php echo esc_html( $group_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label class="bs-filter-label">
						<span><?php esc_html_e( 'Action', 'webfydev-botsentry-security' ); ?></span>
						<select id="wbss-ai-crawler-action-filter">
							<option value="all"><?php esc_html_e( 'All actions', 'webfydev-botsentry-security' ); ?></option>
							<option value="allow"><?php esc_html_e( 'Allow', 'webfydev-botsentry-security' ); ?></option>
							<option value="monitor"><?php esc_html_e( 'Monitor', 'webfydev-botsentry-security' ); ?></option>
							<option value="block"><?php esc_html_e( 'Block', 'webfydev-botsentry-security' ); ?></option>
							<option value="paused"><?php esc_html_e( 'Paused rules', 'webfydev-botsentry-security' ); ?></option>
						</select>
					</label>
					<button type="button" class="bs-outline-button" id="wbss-reset-defaults">
						<span class="dashicons dashicons-update" aria-hidden="true"></span>
						<?php esc_html_e( 'Reset defaults', 'webfydev-botsentry-security' ); ?>
					</button>
				</div>

				<div class="bs-bulkbar">
					<div>
						<button type="button" class="bs-small-button" data-wbss-bulk="allow"><?php esc_html_e( 'Allow all', 'webfydev-botsentry-security' ); ?></button>
						<button type="button" class="bs-small-button" data-wbss-bulk="monitor"><?php esc_html_e( 'Monitor all', 'webfydev-botsentry-security' ); ?></button>
						<button type="button" class="bs-small-button bs-danger-outline" data-wbss-bulk="block"><?php esc_html_e( 'Block all', 'webfydev-botsentry-security' ); ?></button>
					</div>
				</div>

				<div class="bs-crawler-grid" id="wbss-card-grid">
					<?php foreach ( $entries as $entry ) : ?>
						<?php $this->render_provider_card( $entry, $policies[ $entry['id'] ], ! empty( $enabled_map[ $entry['id'] ] ) ); ?>
					<?php endforeach; ?>
					<div class="bs-crawler-empty" id="wbss-no-results" hidden>
						<span class="dashicons dashicons-search" aria-hidden="true"></span>
						<strong><?php esc_html_e( 'No matching crawlers', 'webfydev-botsentry-security' ); ?></strong>
						<span><?php esc_html_e( 'Try another search term or filter.', 'webfydev-botsentry-security' ); ?></span>
					</div>
				</div>

				<div class="bs-table-foot">
					<span id="wbss-visible-count"><?php echo esc_html( $showing_text ); ?></span>
					<span id="wbss-policy-counts"><?php echo esc_html( $policy_counts_text ); ?></span>
					<span>
						<span id="wbss-save-status" role="status" aria-live="polite"></span>
						<button type="submit" class="button button-primary bs-wp-button" id="wbss-save-rules"><?php esc_html_e( 'Save AI crawler rules', 'webfydev-botsentry-security' ); ?></button>
					</span>
				</div>
			</div>
		</form>
		<?php
	}

	private function render_provider_card( $entry, $action, $enabled ) {
		$groups              = Wbss_Ai_Crawler_Catalog::get_groups();
		$group_label         = isset( $groups[ $entry['group'] ] ) ? $groups[ $entry['group'] ] : $entry['group'];
		$display_group_label = 'google-ai' === $entry['group'] ? __( 'Google', 'webfydev-botsentry-security' ) : $group_label;
		$action_labels       = array(
			'allow'   => __( 'Allow', 'webfydev-botsentry-security' ),
			'monitor' => __( 'Monitor', 'webfydev-botsentry-security' ),
			'block'   => __( 'Block', 'webfydev-botsentry-security' ),
		);
		$badge_class         = 'allow' === $action ? 'green' : ( 'block' === $action ? 'red' : 'amber' );
		$badge_label         = $enabled ? $action_labels[ $action ] : __( 'Paused', 'webfydev-botsentry-security' );
		if ( ! $enabled ) {
			$badge_class = 'neutral';
		}
		$verification       = isset( $entry['verification'] ) ? $entry['verification'] : 'uncertain';
		$verification_label = 'verified' === $verification ? __( 'Verified', 'webfydev-botsentry-security' ) : ( 'community' === $verification ? __( 'Community-reported', 'webfydev-botsentry-security' ) : __( 'Unverified', 'webfydev-botsentry-security' ) );
		$verification_class = 'verified' === $verification ? 'green' : ( 'community' === $verification ? 'neutral' : 'amber' );
		$select_name        = Wbss_Ai_Crawler_Policies::OPTION . '[' . $entry['id'] . ']';
		$enabled_name       = Wbss_Ai_Crawler_Policies::ENABLED_PROVIDERS_OPTION . '[' . $entry['id'] . ']';

		$action_aria_label = __( 'Action:', 'webfydev-botsentry-security' ) . ' ' . $entry['name'];

		$switch_aria_label = __( 'Rule status:', 'webfydev-botsentry-security' ) . ' ' . $entry['name'];
		?>
		<article
			class="bs-provider-card wbss-no-bulk-select"
			id="wbss-card-<?php echo esc_attr( $entry['id'] ); ?>"
			data-wbss-provider="<?php echo esc_attr( $entry['id'] ); ?>"
			data-wbss-group="<?php echo esc_attr( $entry['group'] ); ?>"
			data-wbss-action="<?php echo esc_attr( $action ); ?>"
			data-wbss-default="<?php echo esc_attr( $entry['default_action'] ); ?>"
		>
			<div class="bs-provider-card-head">
				<span class="wbss-provider-head-left">
					<span class="wbss-provider-category"><?php echo esc_html( $display_group_label ); ?></span>
					<span class="bs-badge bs-badge-<?php echo esc_attr( $verification_class ); ?>" title="<?php echo esc_attr( isset( $entry['source_notes'] ) ? $entry['source_notes'] : '' ); ?>"><?php echo esc_html( $verification_label ); ?></span>
				</span>
				<label class="bs-rule-switch">
					<span class="screen-reader-text" id="wbss-switch-state-<?php echo esc_attr( $entry['id'] ); ?>" data-wbss-switch-state="<?php echo esc_attr( $entry['id'] ); ?>"><?php echo esc_html( $enabled ? __( 'Active', 'webfydev-botsentry-security' ) : __( 'Paused', 'webfydev-botsentry-security' ) ); ?></span>
					<input type="hidden" name="<?php echo esc_attr( $enabled_name ); ?>" value="0" data-wbss-enabled-hidden="<?php echo esc_attr( $entry['id'] ); ?>">
					<input
						type="checkbox"
						class="wbss-provider-enabled"
						data-wbss-enabled="<?php echo esc_attr( $entry['id'] ); ?>"
						aria-label="<?php echo esc_attr( $switch_aria_label ); ?>"
						aria-describedby="wbss-switch-state-<?php echo esc_attr( $entry['id'] ); ?>"
						name="<?php echo esc_attr( $enabled_name ); ?>"
						value="1"
						<?php checked( $enabled ); ?>
					>
					<span class="bs-rule-switch-track" aria-hidden="true"></span>
				</label>
			</div>
			<div class="bs-provider-identity-name">
				<strong><?php echo esc_html( $entry['name'] ); ?></strong>
			</div>

			<p class="bs-provider-description"><?php echo esc_html( $entry['description'] ); ?></p>

			<div class="bs-provider-identifiers" role="group" aria-label="<?php esc_attr_e( 'Known User-Agent identifiers', 'webfydev-botsentry-security' ); ?>">
				<?php foreach ( $entry['signatures'] as $signature ) : ?>
					<code class="wbss-agent-token"><?php echo esc_html( $signature ); ?></code>
				<?php endforeach; ?>
			</div>

			<div class="bs-provider-card-footer">
				<label class="bs-policy-select">
					<select
						class="bs-action-select wbss-card-action"
						aria-label="<?php echo esc_attr( $action_aria_label ); ?>"
						name="<?php echo esc_attr( $select_name ); ?>"
						data-wbss-provider="<?php echo esc_attr( $entry['id'] ); ?>"
						data-wbss-original="<?php echo esc_attr( $action ); ?>"
						<?php disabled( ! $enabled ); ?>
					>
						<?php foreach ( $action_labels as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $action, $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php if ( ! $enabled ) : ?>
						<input type="hidden" name="<?php echo esc_attr( $select_name ); ?>" value="<?php echo esc_attr( $action ); ?>" data-wbss-action-mirror="<?php echo esc_attr( $entry['id'] ); ?>">
					<?php endif; ?>
				</label>
				<div class="bs-provider-policy-status">
					<span class="bs-badge bs-badge-<?php echo esc_attr( $badge_class ); ?>" data-wbss-status-for="<?php echo esc_attr( $entry['id'] ); ?>"><?php echo esc_html( $badge_label ); ?></span>
				</div>
			</div>
		</article>
		<?php
	}

	public function render_notices() {
		settings_errors( self::SETTINGS_GROUP );
	}
}
