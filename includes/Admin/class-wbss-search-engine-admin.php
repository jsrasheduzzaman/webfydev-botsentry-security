<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Search_Engine_Admin {

	const PARENT_SLUG = 'botsentry-security';

	const SETTINGS_GROUP = 'wbss_search_engine_rules';

	public function init() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_wbss_save_search_engine_rules', array( $this, 'ajax_save_rules' ) );
	}

	public function register_settings() {
		register_setting(
			self::SETTINGS_GROUP,
			Wbss_Search_Engine_Policies::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Wbss_Search_Engine_Policies', 'sanitize_policies' ),
				'default'           => array(),
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			Wbss_Search_Engine_Policies::ENABLED_PROVIDERS_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Wbss_Search_Engine_Policies', 'sanitize_enabled_providers' ),
				'default'           => array(),
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			Wbss_Search_Engine_Policies::ENABLED_OPTION,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( 'Wbss_Search_Engine_Policies', 'sanitize_enabled' ),
				'default'           => '1',
			)
		);
	}

	public function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_' . self::PARENT_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_script(
			'wbss-search-engine-rules',
			BOTSENTRY_PLUGIN_URL . 'assets/js/wbss-search-engine-rules.js',
			array( 'botsentry-admin' ),
			BOTSENTRY_VERSION,
			true
		);

		wp_localize_script(
			'wbss-search-engine-rules',
			'wbssSearchEngineRules',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'messages' => array(
					'saving'       => __( 'Saving…', 'webfydev-botsentry-security' ),
					'saved'        => __( 'Search engine rules saved.', 'webfydev-botsentry-security' ),
					'dirty'        => __( 'Unsaved changes — press “Save search engine rules”.', 'webfydev-botsentry-security' ),
					'error'        => __( 'Could not save search engine rules. Please try again.', 'webfydev-botsentry-security' ),
					'resetConfirm' => __( 'Reset all search engine rules to the plugin defaults and save?', 'webfydev-botsentry-security' ),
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
				array( 'message' => __( 'You do not have permission to change search engine rules.', 'webfydev-botsentry-security' ) ),
				403
			);
			return;
		}

		$option_page = isset( $_POST['option_page'] ) && is_string( $_POST['option_page'] ) ? sanitize_key( wp_unslash( $_POST['option_page'] ) ) : '';
		if ( self::SETTINGS_GROUP !== $option_page ) {
			wp_send_json_error(
				array( 'message' => __( 'The search engine settings request was invalid.', 'webfydev-botsentry-security' ) ),
				400
			);
			return;
		}

		if ( ! isset( $_POST[ Wbss_Search_Engine_Policies::OPTION ], $_POST[ Wbss_Search_Engine_Policies::ENABLED_PROVIDERS_OPTION ] )
			|| ! is_array( $_POST[ Wbss_Search_Engine_Policies::OPTION ] )
			|| ! is_array( $_POST[ Wbss_Search_Engine_Policies::ENABLED_PROVIDERS_OPTION ] ) ) {
			wp_send_json_error(
				array( 'message' => __( 'The search engine settings form contained invalid data.', 'webfydev-botsentry-security' ) ),
				400
			);
			return;
		}

		$policies    = Wbss_Search_Engine_Policies::sanitize_policies( array_map( 'sanitize_text_field', wp_unslash( $_POST[ Wbss_Search_Engine_Policies::OPTION ] ) ) );
		$enabled_map = Wbss_Search_Engine_Policies::sanitize_enabled_providers( array_map( 'sanitize_text_field', wp_unslash( $_POST[ Wbss_Search_Engine_Policies::ENABLED_PROVIDERS_OPTION ] ) ) );

		$previous_policies = get_option( Wbss_Search_Engine_Policies::OPTION, null );
		$previous_enabled  = get_option( Wbss_Search_Engine_Policies::ENABLED_PROVIDERS_OPTION, null );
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

		$policies_updated = update_option( Wbss_Search_Engine_Policies::OPTION, $policies );
		$enabled_updated  = update_option( Wbss_Search_Engine_Policies::ENABLED_PROVIDERS_OPTION, $enabled_map );

		$failed_options = array();
		if ( ! $policies_updated && ! $policies_unchanged ) {
			$failed_options[] = Wbss_Search_Engine_Policies::OPTION;
		}
		if ( ! $enabled_updated && ! $enabled_unchanged ) {
			$failed_options[] = Wbss_Search_Engine_Policies::ENABLED_PROVIDERS_OPTION;
		}

		if ( $failed_options ) {
			wp_send_json_error(
				array( 'message' => __( 'Search engine rules could not be stored. Please try again.', 'webfydev-botsentry-security' ) ),
				500
			);
			return;
		}

		wp_send_json_success(
			array( 'message' => __( 'Search engine rules saved.', 'webfydev-botsentry-security' ) )
		);
	}

	public function render_fragment() {
		$policies     = Wbss_Search_Engine_Policies::get_policies();
		$counts       = Wbss_Search_Engine_Policies::get_counts();
		$enabled_map  = Wbss_Search_Engine_Policies::get_enabled_providers();
		$groups       = Wbss_Search_Engine_Catalog::get_groups();
		$entries      = Wbss_Search_Engine_Catalog::get_catalogue();
		$group_labels = array();
		foreach ( $entries as $entry ) {
			$group_labels[ $entry['group'] ] = $groups[ $entry['group'] ];
		}

		$showing_text = __( 'Catalogue entries:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( $counts['total'] );

		$policy_counts_text = __( 'Allowed:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( $counts['allow'] ) . ' · ' . __( 'Monitored:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( $counts['monitor'] ) . ' · ' . __( 'Blocked:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( $counts['block'] );
		?>
		<form method="post" action="options.php" id="wbss-search-engine-form">
			<?php settings_fields( self::SETTINGS_GROUP ); ?>
			<input type="hidden" name="<?php echo esc_attr( Wbss_Search_Engine_Policies::ENABLED_OPTION ); ?>" value="<?php echo esc_attr( Wbss_Search_Engine_Policies::is_enabled() ? '1' : '0' ); ?>">

			<div class="bs-panel bs-crawler-panel">
				<div class="bs-crawler-intro">
					<div>
						<div class="bs-inline-title">
							<h2><?php esc_html_e( 'Search Engine Rules', 'webfydev-botsentry-security' ); ?></h2>
							<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
						</div>
						<p><?php esc_html_e( 'Choose how search engines and other known crawlers interact with your content. Core search engines (Google, Bing, Yahoo) are protected and always allowed.', 'webfydev-botsentry-security' ); ?></p>
					</div>
					<div class="bs-crawler-count">
						<strong><?php echo esc_html( (string) $counts['total'] ); ?></strong>
						<span><?php esc_html_e( 'catalogue entries', 'webfydev-botsentry-security' ); ?></span>
					</div>
				</div>

				<div class="bs-info-note">
					<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
					<span><?php esc_html_e( 'A User-Agent string alone does not prove crawler identity — check the verification badge on each card before blocking. Blocking search crawlers can reduce your search visibility; protected core crawlers can never be blocked here.', 'webfydev-botsentry-security' ); ?></span>
				</div>

				<div class="bs-toolbar">
					<label class="bs-search">
						<span class="screen-reader-text"><?php esc_html_e( 'Search search engine providers', 'webfydev-botsentry-security' ); ?></span>
						<span class="dashicons dashicons-search" aria-hidden="true"></span>
						<input type="search" id="wbss-search-engine-search" placeholder="<?php esc_attr_e( 'Search providers or User-Agent…', 'webfydev-botsentry-security' ); ?>">
					</label>
					<label class="bs-filter-label">
						<span><?php esc_html_e( 'Category', 'webfydev-botsentry-security' ); ?></span>
						<select id="wbss-search-engine-group-filter">
							<option value="all"><?php esc_html_e( 'All categories', 'webfydev-botsentry-security' ); ?></option>
							<?php foreach ( $group_labels as $group_key => $group_label ) : ?>
								<option value="<?php echo esc_attr( $group_key ); ?>"><?php echo esc_html( $group_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label class="bs-filter-label">
						<span><?php esc_html_e( 'Action', 'webfydev-botsentry-security' ); ?></span>
						<select id="wbss-search-engine-action-filter">
							<option value="all"><?php esc_html_e( 'All actions', 'webfydev-botsentry-security' ); ?></option>
							<option value="allow"><?php esc_html_e( 'Allow', 'webfydev-botsentry-security' ); ?></option>
							<option value="monitor"><?php esc_html_e( 'Monitor', 'webfydev-botsentry-security' ); ?></option>
							<option value="block"><?php esc_html_e( 'Block', 'webfydev-botsentry-security' ); ?></option>
							<option value="paused"><?php esc_html_e( 'Paused rules', 'webfydev-botsentry-security' ); ?></option>
						</select>
					</label>
					<button type="button" class="bs-outline-button" id="wbss-search-reset-defaults">
						<span class="dashicons dashicons-update" aria-hidden="true"></span>
						<?php esc_html_e( 'Reset defaults', 'webfydev-botsentry-security' ); ?>
					</button>
				</div>

				<div class="bs-bulkbar">
					<div>
						<button type="button" class="bs-small-button" data-wbss-search-bulk="allow"><?php esc_html_e( 'Allow all', 'webfydev-botsentry-security' ); ?></button>
						<button type="button" class="bs-small-button" data-wbss-search-bulk="monitor"><?php esc_html_e( 'Monitor all', 'webfydev-botsentry-security' ); ?></button>
						<button type="button" class="bs-small-button bs-danger-outline" data-wbss-search-bulk="block"><?php esc_html_e( 'Block all', 'webfydev-botsentry-security' ); ?></button>
					</div>
				</div>

				<div class="bs-crawler-grid" id="wbss-search-card-grid">
					<?php foreach ( $entries as $entry ) : ?>
						<?php $this->render_provider_card( $entry, $policies[ $entry['id'] ], ! empty( $enabled_map[ $entry['id'] ] ) ); ?>
					<?php endforeach; ?>
					<div class="bs-crawler-empty" id="wbss-search-no-results" hidden>
						<span class="dashicons dashicons-search" aria-hidden="true"></span>
						<strong><?php esc_html_e( 'No matching crawlers', 'webfydev-botsentry-security' ); ?></strong>
						<span><?php esc_html_e( 'Try another search term or filter.', 'webfydev-botsentry-security' ); ?></span>
					</div>
				</div>

				<div class="bs-table-foot">
					<span id="wbss-search-visible-count"><?php echo esc_html( $showing_text ); ?></span>
					<span id="wbss-search-policy-counts"><?php echo esc_html( $policy_counts_text ); ?></span>
					<span>
						<span id="wbss-search-save-status" role="status" aria-live="polite"></span>
						<button type="submit" class="button button-primary bs-wp-button" id="wbss-search-save-rules"><?php esc_html_e( 'Save search engine rules', 'webfydev-botsentry-security' ); ?></button>
					</span>
				</div>
			</div>
		</form>
		<?php
	}

	private function render_provider_card( $entry, $action, $enabled ) {
		$groups        = Wbss_Search_Engine_Catalog::get_groups();
		$group_label   = isset( $groups[ $entry['group'] ] ) ? $groups[ $entry['group'] ] : $entry['group'];
		$protected     = ! empty( $entry['protected_core'] );
		$action_labels = array(
			'allow'   => __( 'Allow', 'webfydev-botsentry-security' ),
			'monitor' => __( 'Monitor', 'webfydev-botsentry-security' ),
			'block'   => __( 'Block', 'webfydev-botsentry-security' ),
		);
		$badge_class   = 'allow' === $action ? 'green' : ( 'block' === $action ? 'red' : 'amber' );
		$badge_label   = $enabled ? $action_labels[ $action ] : __( 'Paused', 'webfydev-botsentry-security' );
		if ( ! $enabled ) {
			$badge_class = 'neutral';
		}
		$verification       = isset( $entry['verification'] ) ? $entry['verification'] : 'uncertain';
		$verification_label = 'verified' === $verification ? __( 'Verified', 'webfydev-botsentry-security' ) : ( 'community' === $verification ? __( 'Community-reported', 'webfydev-botsentry-security' ) : __( 'Unverified', 'webfydev-botsentry-security' ) );
		$verification_class = 'verified' === $verification ? 'green' : ( 'community' === $verification ? 'neutral' : 'amber' );
		$select_name        = Wbss_Search_Engine_Policies::OPTION . '[' . $entry['id'] . ']';
		$enabled_name       = Wbss_Search_Engine_Policies::ENABLED_PROVIDERS_OPTION . '[' . $entry['id'] . ']';

		$action_aria_label = __( 'Action:', 'webfydev-botsentry-security' ) . ' ' . $entry['name'];

		$switch_aria_label = __( 'Rule status:', 'webfydev-botsentry-security' ) . ' ' . $entry['name'];

		?>
		<article
			class="bs-provider-card<?php echo $protected ? ' is-protected' : ''; ?>"
			id="wbss-search-card-<?php echo esc_attr( $entry['id'] ); ?>"
			data-wbss-search-provider="<?php echo esc_attr( $entry['id'] ); ?>"
			data-wbss-search-group="<?php echo esc_attr( $entry['group'] ); ?>"
			data-wbss-search-action="<?php echo esc_attr( $action ); ?>"
			data-wbss-search-default="<?php echo esc_attr( $entry['default_action'] ); ?>"
			data-wbss-search-protected="<?php echo $protected ? '1' : '0'; ?>"
			data-wbss-search-provider-text="<?php echo esc_attr( strtolower( $entry['name'] . ' ' . $group_label . ' ' . $entry['description'] ) ); ?>"
			data-wbss-search-agents-text="<?php echo esc_attr( strtolower( implode( ' ', $entry['signatures'] ) ) ); ?>"
		>
			<div class="bs-provider-card-head">
				<span class="wbss-provider-head-left">
					<span class="wbss-provider-category"><?php echo esc_html( $group_label ); ?></span>
					<span class="bs-badge bs-badge-<?php echo esc_attr( $verification_class ); ?>" title="<?php echo esc_attr( isset( $entry['source_notes'] ) ? $entry['source_notes'] : '' ); ?>"><?php echo esc_html( $verification_label ); ?></span>
				</span>
				<label class="bs-rule-switch">
					<span class="screen-reader-text" id="wbss-search-switch-state-<?php echo esc_attr( $entry['id'] ); ?>" data-wbss-search-switch-state="<?php echo esc_attr( $entry['id'] ); ?>"><?php echo esc_html( $enabled ? __( 'Active', 'webfydev-botsentry-security' ) : __( 'Paused', 'webfydev-botsentry-security' ) ); ?></span>
					<input type="hidden" name="<?php echo esc_attr( $enabled_name ); ?>" value="0" data-wbss-search-enabled-hidden="<?php echo esc_attr( $entry['id'] ); ?>">
					<input
						type="checkbox"
						class="wbss-search-enabled"
						data-wbss-search-enabled="<?php echo esc_attr( $entry['id'] ); ?>"
						aria-label="<?php echo esc_attr( $switch_aria_label ); ?>"
						aria-describedby="wbss-search-switch-state-<?php echo esc_attr( $entry['id'] ); ?>"
						name="<?php echo esc_attr( $enabled_name ); ?>"
						value="1"
						<?php checked( $enabled ); ?>
						<?php disabled( $protected ); ?>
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
				<?php if ( $protected ) : ?>
					<div class="bs-protected-policy">
						<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Always allowed', 'webfydev-botsentry-security' ); ?></span>
						<small><?php esc_html_e( 'Protected core search crawler — never blocked.', 'webfydev-botsentry-security' ); ?></small>
					</div>
				<?php else : ?>
					<label class="bs-policy-select">
						<select
							class="bs-action-select wbss-search-action"
							aria-label="<?php echo esc_attr( $action_aria_label ); ?>"
							name="<?php echo esc_attr( $select_name ); ?>"
							data-wbss-search-provider="<?php echo esc_attr( $entry['id'] ); ?>"
							data-wbss-search-original="<?php echo esc_attr( $action ); ?>"
							<?php disabled( ! $enabled ); ?>
						>
							<?php foreach ( $action_labels as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $action, $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php if ( ! $enabled ) : ?>
							<input type="hidden" name="<?php echo esc_attr( $select_name ); ?>" value="<?php echo esc_attr( $action ); ?>" data-wbss-search-action-mirror="<?php echo esc_attr( $entry['id'] ); ?>">
						<?php endif; ?>
					</label>
					<div class="bs-provider-policy-status">
						<span class="bs-badge bs-badge-<?php echo esc_attr( $badge_class ); ?>" data-wbss-search-status-for="<?php echo esc_attr( $entry['id'] ); ?>"><?php echo esc_html( $badge_label ); ?></span>
					</div>
				<?php endif; ?>
			</div>
		</article>
		<?php
	}

	public function render_notices() {
		settings_errors( self::SETTINGS_GROUP );
	}
}
