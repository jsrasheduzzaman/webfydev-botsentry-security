<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Wbss_Activity_Admin {
	private static function wbss_filters() {
		return array(
			'period'   => array(
				'24'     => __( '24 hours', 'webfydev-botsentry-security' ),
				'168'    => __( '7 days', 'webfydev-botsentry-security' ),
				'720'    => __( '30 days', 'webfydev-botsentry-security' ),
				'custom' => __( 'Custom dates', 'webfydev-botsentry-security' ),
			),
			'outcome'  => array(
				''          => __( 'All results', 'webfydev-botsentry-security' ),
				'allowed'   => __( 'Allowed', 'webfydev-botsentry-security' ),
				'monitored' => __( 'Monitored', 'webfydev-botsentry-security' ),
				'blocked'   => __( 'Blocked', 'webfydev-botsentry-security' ),
				'limited'   => __( 'Rate-limited', 'webfydev-botsentry-security' ),
			),
			'category' => array(
				''               => __( 'All categories', 'webfydev-botsentry-security' ),
				'ai'             => __( 'AI crawler', 'webfydev-botsentry-security' ),
				'search'         => __( 'Search engine', 'webfydev-botsentry-security' ),
				'social-preview' => __( 'Social preview', 'webfydev-botsentry-security' ),
				'seo-monitoring' => __( 'SEO and monitoring', 'webfydev-botsentry-security' ),
				'other'          => __( 'Other', 'webfydev-botsentry-security' ),
				'firewall'       => __( 'Firewall', 'webfydev-botsentry-security' ),
				'honeypot'       => __( 'Login honeypot', 'webfydev-botsentry-security' ),
				'brute_force'    => __( 'Brute force', 'webfydev-botsentry-security' ),
				'rate_limit'     => __( 'Rate limit', 'webfydev-botsentry-security' ),
			),
		);
	}

	public static function wbss_render() {
		$labels = array( __( 'Period', 'webfydev-botsentry-security' ), __( 'Result', 'webfydev-botsentry-security' ), __( 'Category', 'webfydev-botsentry-security' ) );
		?>
		<div class="bs-page-header"><div><div class="bs-eyebrow"><?php esc_html_e( 'MONITORING', 'webfydev-botsentry-security' ); ?></div><div class="bs-inline-title"><h1><?php esc_html_e( 'Security Activity', 'webfydev-botsentry-security' ); ?></h1><span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span></div>
		<p><?php esc_html_e( 'Review individual rule matches. A User-Agent match does not verify crawler identity.', 'webfydev-botsentry-security' ); ?></p></div></div>
		<section class="bs-panel">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wbss-activity-controls">
				<input type="hidden" name="action" value="wbss_activity_csv">
				<?php wp_nonce_field( 'wbss_activity', '_wpnonce', false ); ?>
				<?php foreach ( self::wbss_filters() as $key => $choices ) : ?>
					<label><?php echo esc_html( array_shift( $labels ) ); ?><select name="<?php echo esc_attr( $key ); ?>">
					<?php foreach ( $choices as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
					</select></label>
				<?php endforeach; ?>
				<label hidden><?php esc_html_e( 'From', 'webfydev-botsentry-security' ); ?><input type="date" name="from"></label>
				<label hidden><?php esc_html_e( 'Through', 'webfydev-botsentry-security' ); ?><input type="date" name="through"></label>
				<label><?php esc_html_e( 'Provider or crawler', 'webfydev-botsentry-security' ); ?><input type="search" name="provider" maxlength="100"></label>
				<label><?php esc_html_e( 'Rule or full IP (if stored)', 'webfydev-botsentry-security' ); ?><input type="search" name="term" maxlength="100"></label>
				<button class="button button-primary" type="submit"><span class="dashicons dashicons-filter" aria-hidden="true"></span><?php esc_html_e( 'Apply filters', 'webfydev-botsentry-security' ); ?></button>
				<button class="bs-outline-button" type="submit" id="wbss-export"><span class="dashicons dashicons-download" aria-hidden="true"></span><?php esc_html_e( 'Export CSV', 'webfydev-botsentry-security' ); ?></button>
				<button class="bs-danger-button" type="button" id="wbss-clear" data-nonce="<?php echo esc_attr( wp_create_nonce( 'wbss_clear_activity' ) ); ?>" data-confirm="<?php esc_attr_e( 'Permanently delete all activity and Overview statistics, including events outside these filters?', 'webfydev-botsentry-security' ); ?>"><span class="dashicons dashicons-trash" aria-hidden="true"></span><?php esc_html_e( 'Clear all activity', 'webfydev-botsentry-security' ); ?></button>
			</form>
			<p role="status" data-loaded="<?php esc_attr_e( 'Activity loaded.', 'webfydev-botsentry-security' ); ?>" data-loading="<?php esc_attr_e( 'Loading…', 'webfydev-botsentry-security' ); ?>" data-error="<?php esc_attr_e( 'Cannot load activity. Check your filters or reload the page.', 'webfydev-botsentry-security' ); ?>"></p>
			<button type="button" class="bs-outline-button" id="wbss-newer" hidden><span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span><?php esc_html_e( 'Newer events', 'webfydev-botsentry-security' ); ?></button>
			<div id="wbss-history" tabindex="-1"></div>
		</section>
		<?php
	}

	private static function wbss_invalid( $status = 400 ) {
		wp_send_json_error( array( 'code' => 'activity_unavailable' ), $status );
	}

	private static function wbss_date( $value ) {
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $value ) ) {
			self::wbss_invalid();
		}
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value, wp_timezone() );
		if ( ! $date || $date->format( 'Y-m-d' ) !== $value ) {
			self::wbss_invalid();
		}
		return $date;
	}

	private static function wbss_query_args( $settings, $input ) {
		global $wpdb;
		foreach ( self::wbss_filters() as $key => $choices ) {
			$filters[ $key ] = $input[ $key ];
			if ( ! isset( $choices[ $filters[ $key ] ] ) ) {
				self::wbss_invalid();
			}
		}
		$now   = time();
		$start = Wbss_Settings::wbss_event_cutoff( $now, $settings['event_retention_hours'] );
		$end   = $now;
		if ( 'custom' === $filters['period'] ) {
			$from = self::wbss_date( $input['from'] );
			$to   = self::wbss_date( $input['through'] );
			if ( $from > $to ) {
				self::wbss_invalid();
			}
			$start = max( $start, $from->getTimestamp() - 1 );
			$end   = min( $end, $to->modify( '+1 day' )->getTimestamp() - 1 );
		} else {
			$start = max( $start, $now - (int) $filters['period'] * HOUR_IN_SECONDS );
		}
		$provider = $input['provider'];
		$term     = $input['term'];
		$pattern  = '%' . $wpdb->esc_like( $term ) . '%';
		$ip       = 'full' === $settings['ip_storage'] && filter_var( $term, FILTER_VALIDATE_IP ) ? Wbss_Settings::normalize_ip( $term ) : '';

		return compact( 'start', 'end', 'now', 'filters', 'provider', 'term', 'pattern', 'ip' );
	}

	private static function wbss_ip_activity_context() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'forbidden', __( 'You do not have permission to view IP activity.', 'webfydev-botsentry-security' ) );
		}
		if ( '1' !== get_option( Wbss_Activity_Log::SCHEMA ) ) {
			return new WP_Error( 'activity_unavailable', __( 'Activity storage is unavailable.', 'webfydev-botsentry-security' ) );
		}

		$settings = Wbss_Settings::get_privacy_settings();
		if ( 'full' !== $settings['ip_storage'] ) {
			return array(
				'available' => false,
				'reason'    => 'privacy_limited',
			);
		}

		$now   = time();
		$hours = $settings['event_retention_hours'];
		return array(
			'available' => true,
			'now'       => $now,
			'start'     => Wbss_Settings::wbss_event_cutoff( $now, $hours ),
		);
	}

	public static function wbss_ip_event_counts( $ips ) {
		global $wpdb;
		$context = self::wbss_ip_activity_context();
		if ( is_wp_error( $context ) ) {
			return $context;
		}
		if ( empty( $context['available'] ) ) {
			return array(
				'available' => false,
				'reason'    => $context['reason'],
				'counts'    => array(),
			);
		}

		if ( ! is_array( $ips ) || count( $ips ) > 1000 ) {
			return new WP_Error( 'invalid_ip_list', __( 'The IP list is invalid.', 'webfydev-botsentry-security' ) );
		}

		$normalized = array();
		foreach ( $ips as $ip ) {
			$valid_ip = Wbss_Ip_Rules::validate_ip( $ip );
			if ( '' === $valid_ip ) {
				return new WP_Error( 'invalid_ip', __( 'The IP list contains an invalid address.', 'webfydev-botsentry-security' ) );
			}
			$normalized[] = $valid_ip;
		}
		$normalized = array_values( array_unique( $normalized ) );
		if ( empty( $normalized ) ) {
			return array(
				'available' => true,
				'counts'    => array(),
			);
		}

		$counts = array();
		foreach ( $normalized as $visitor ) {
			$cache_key = 'ip_count:' . md5( $visitor . '|' . $context['start'] . '|' . $context['now'] );
			$count     = wp_cache_get( $cache_key, 'wbss_activity' );
			if ( false === $count ) {
				$count = (int) $wpdb->get_var(
					$wpdb->prepare(
						"SELECT COUNT(*) FROM %i WHERE visitor = %s AND privacy = 'full' AND logged > %d AND logged <= %d AND expires > %d",
						Wbss_Activity_Log::wbss_table(),
						$visitor,
						$context['start'],
						$context['now'],
						$context['now']
					)
				);
				if ( $wpdb->last_error ) {
					return new WP_Error( 'activity_query_failed', __( 'Could not load recent IP activity counts.', 'webfydev-botsentry-security' ) );
				}
				wp_cache_set( $cache_key, $count, 'wbss_activity', 300 );
			}
			$counts[ $visitor ] = $count;
		}
		return array(
			'available' => true,
			'counts'    => $counts,
		);
	}

	public static function wbss_ip_history( $ip ) {
		global $wpdb;
		$context = self::wbss_ip_activity_context();
		if ( is_wp_error( $context ) ) {
			return $context;
		}
		if ( empty( $context['available'] ) ) {
			return array(
				'available' => false,
				'reason'    => $context['reason'],
				'events'    => array(),
			);
		}

		$ip = Wbss_Ip_Rules::validate_ip( $ip );
		if ( '' === $ip ) {
			return new WP_Error( 'invalid_ip', __( 'Enter a valid IP address.', 'webfydev-botsentry-security' ) );
		}

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT logged, category, rule_id, provider, outcome, path, verb FROM %i WHERE visitor = %s AND privacy = 'full' AND logged > %d AND logged <= %d AND expires > %d ORDER BY id DESC LIMIT %d",
				Wbss_Activity_Log::wbss_table(),
				$ip,
				$context['start'],
				$context['now'],
				$context['now'],
				20
			),
			ARRAY_A
		);
		if ( $wpdb->last_error ) {
			return new WP_Error( 'activity_query_failed', __( 'Could not load recent IP activity.', 'webfydev-botsentry-security' ) );
		}

		$events = array();
		foreach ( $rows as $row ) {
			$events[] = array(
				'logged'   => (int) $row['logged'],
				'category' => sanitize_key( $row['category'] ),
				'rule_id'  => sanitize_text_field( $row['rule_id'] ),
				'provider' => sanitize_text_field( $row['provider'] ),
				'outcome'  => sanitize_key( $row['outcome'] ),
				'path'     => sanitize_text_field( $row['path'] ),
				'verb'     => sanitize_key( $row['verb'] ),
			);
		}

		return array(
			'available' => true,
			'events'    => $events,
		);
	}

	public static function wbss_handle() {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! is_string( $_POST['_wpnonce'] ) || ! check_ajax_referer( 'wbss_activity', '_wpnonce', false ) ) {
			self::wbss_invalid( 403 );
		}
		if ( '1' !== get_option( Wbss_Activity_Log::SCHEMA ) ) {
			self::wbss_invalid( 503 );
		}
		$input = array();
		foreach ( array_merge( array_keys( self::wbss_filters() ), array( 'action', 'task', 'before', 'from', 'through', 'provider', 'term' ) ) as $key ) {
			if ( isset( $_POST[ $key ] ) && ! is_string( $_POST[ $key ] ) ) {
				self::wbss_invalid();
			}
			$value = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
			if ( strlen( $value ) > 400 || ( isset( $_POST[ $key ] ) && wp_slash( $value ) !== $_POST[ $key ] ) ) {
				self::wbss_invalid();
			}
			$input[ $key ] = $value;
		}
		$csv = 'admin_post_wbss_activity_csv' === current_action();
		if ( $input['action'] !== ( $csv ? 'wbss_activity_csv' : 'wbss_activity' ) ) {
			self::wbss_invalid();
		}
		$task = $input['task'];
		if ( '' !== $task && ( $csv || 'delete_all' !== $task ) ) {
			self::wbss_invalid();
		}
		if ( 'delete_all' === $task ) {
			if ( ! isset( $_POST['wbss_clear_nonce'] ) || ! is_string( $_POST['wbss_clear_nonce'] ) || ! check_ajax_referer( 'wbss_clear_activity', 'wbss_clear_nonce', false ) ) {
				self::wbss_invalid( 403 );
			}
			foreach ( array( Wbss_Activity_Log::wbss_table(), Wbss_Overview::wbss_table() ) as $table ) {
				if ( false === $wpdb->query( $wpdb->prepare( 'DELETE FROM %i', $table ) ) ) {
					self::wbss_invalid( 500 );
				}
			}
			wp_send_json_success( __( 'Activity and Overview statistics cleared.', 'webfydev-botsentry-security' ) );
		}
		$settings = Wbss_Settings::get_privacy_settings();
		$args     = self::wbss_query_args( $settings, $input );
		$cursor   = $csv ? '' : $input['before'];
		if ( '' !== $cursor && ! preg_match( '/^[1-9][0-9]{0,17}$/D', $cursor ) ) {
			self::wbss_invalid();
		}
		$limit = $csv ? 250 : 26;
		do {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM %i WHERE logged > %d AND logged <= %d AND expires > %d
					AND (%s = '' OR category = %s)
					AND (%s = '' OR outcome = %s)
					AND (%s = '' OR provider LIKE %s)
					AND (%s = '' OR rule_id LIKE %s OR provider LIKE %s OR (%s <> '' AND privacy = 'full' AND visitor = %s))
					AND (%d = 0 OR id < %d) ORDER BY id DESC LIMIT %d",
					Wbss_Activity_Log::wbss_table(),
					$args['start'],
					$args['end'],
					$args['now'],
					$args['filters']['category'],
					$args['filters']['category'],
					$args['filters']['outcome'],
					$args['filters']['outcome'],
					$args['provider'],
					'%' . $wpdb->esc_like( $args['provider'] ) . '%',
					$args['term'],
					$args['pattern'],
					$args['pattern'],
					$args['ip'],
					$args['ip'],
					$cursor,
					$cursor,
					$limit
				),
				ARRAY_A
			);
			if ( $wpdb->last_error ) {
				if ( isset( $stream ) ) {
					exit;
				}
				self::wbss_invalid( 500 );
			}
			if ( ! $csv ) {
				ob_start();
				self::wbss_history( $rows, $settings );
				wp_send_json_success( ob_get_clean() );
			}
			if ( ! isset( $stream ) ) {
				nocache_headers();
				header( 'Content-Type: text/csv; charset=UTF-8' );
				header( 'Content-Disposition: attachment; filename="botsentry-activity.csv"' );
				$stream = fopen( 'php://output', 'w' );
				self::wbss_csv( $stream, self::wbss_columns() );
			}
			foreach ( $rows as $row ) {
				self::wbss_csv( $stream, self::wbss_fields( $row, $settings['ip_storage'] ) );
				$cursor = $row['id'];
			}
			$batch_size = count( $rows );
		} while ( $limit === $batch_size && ! connection_aborted() );
		exit;
	}

	private static function wbss_csv( $stream, $cells ) {
		foreach ( $cells as $index => $cell ) {
			if ( preg_match( '/^[\p{Z}\p{C}\s]*[=+@-]/u', $cell ) ) {
				$cells[ $index ] = "'" . $cell;
			}
		}
		fputcsv( $stream, $cells, ',', '"', '' );
	}

	private static function wbss_columns() {
		return array(
			__( 'Time', 'webfydev-botsentry-security' ),
			__( 'Visitor / IP', 'webfydev-botsentry-security' ),
			__( 'Bot or rule', 'webfydev-botsentry-security' ),
			__( 'Category', 'webfydev-botsentry-security' ),
			__( 'Request path', 'webfydev-botsentry-security' ),
			__( 'Result', 'webfydev-botsentry-security' ),
			__( 'Reason', 'webfydev-botsentry-security' ),
			__( 'Event ID', 'webfydev-botsentry-security' ),
			__( 'Rule ID', 'webfydev-botsentry-security' ),
			__( 'HTTP method', 'webfydev-botsentry-security' ),
			__( 'User-Agent', 'webfydev-botsentry-security' ),
		);
	}

	private static function wbss_fields( $row, $mode ) {
		$labels  = self::wbss_filters();
		$visitor = '—';
		if ( 'hash' === $row['privacy'] && $row['visitor'] ) {
			$visitor = '#' . substr( $row['visitor'], 0, 12 );
		} elseif ( 'hash' !== $mode && filter_var( $row['visitor'], FILTER_VALIDATE_IP ) ) {
			$visitor = 'full' === $mode && 'full' === $row['privacy'] ? $row['visitor'] : wp_privacy_anonymize_ip( $row['visitor'] ) . ' (' . __( 'masked', 'webfydev-botsentry-security' ) . ')';
		}
		$reason = __( 'User-Agent matched a crawler policy.', 'webfydev-botsentry-security' );
		if ( 'firewall' === $row['category'] ) {
			$key    = strtolower( substr( $row['rule_id'], 3 ) );
			$reason = Wbss_Firewall::wbss_rules()[ $key ][1] ?? __( 'Firewall rule matched.', 'webfydev-botsentry-security' );
		} elseif ( 'honeypot' === $row['category'] ) {
			$reason = __( 'The hidden login field was filled. No block was applied by the honeypot.', 'webfydev-botsentry-security' );
		} elseif ( 'brute_force' === $row['category'] ) {
			$reason = __( 'Repeated failed logins triggered a temporary IP cooldown.', 'webfydev-botsentry-security' );
		} elseif ( 'rate_limit' === $row['category'] ) {
			$reason = __( 'Too many requests in the configured window.', 'webfydev-botsentry-security' );
		} elseif ( 'ip_allowed' === $row['rule_id'] ) {
			$reason = __( 'IP matched the allow list.', 'webfydev-botsentry-security' );
		} elseif ( 'ip_blocked' === $row['rule_id'] ) {
			$reason = __( 'IP matched the block list.', 'webfydev-botsentry-security' );
		} elseif ( 0 === strpos( $row['rule_id'], 'custom:' ) ) {
			$reason = __( 'User-Agent matched a custom rule.', 'webfydev-botsentry-security' );
		}
		$status = array(
			'blocked' => 'brute_force' === $row['category'] ? '' : ' (403)',
			'limited' => ' (429)',
		);
		return array(
			wp_date( 'Y-m-d H:i:s T P', (int) $row['logged'] ),
			$visitor,
			$row['provider'],
			$labels['category'][ $row['category'] ] ?? $labels['category']['other'],
			$row['path'],
			$labels['outcome'][ $row['outcome'] ] . ( $status[ $row['outcome'] ] ?? '' ),
			$reason,
			$row['id'],
			$row['rule_id'],
			$row['verb'],
			$row['agent'],
		);
	}

	private static function wbss_history( $rows, $settings ) {
		$columns = self::wbss_columns();
		$colors  = array(
			'allowed'   => 'green',
			'monitored' => 'amber',
			'blocked'   => 'red',
			'limited'   => 'red',
		);
		?>
		<p><?php echo esc_html( $settings['logging_enabled'] ? __( 'Logging enabled.', 'webfydev-botsentry-security' ) : __( 'Logging disabled. Only previously recorded matches are shown.', 'webfydev-botsentry-security' ) ); ?>
		<?php echo esc_html( __( 'Local event retention:', 'webfydev-botsentry-security' ) . ' ' . Wbss_Settings::get_event_retention_options()[ $settings['event_retention_hours'] ] . '. ' . __( 'Longer ranges only include retained events, not dashboard totals. IP addresses can identify visitors. Manage collection in Settings → Privacy & Logs.', 'webfydev-botsentry-security' ) ); ?></p>
		<?php if ( ! $rows ) : ?>
			<p><?php esc_html_e( 'No retained rule matches for these filters.', 'webfydev-botsentry-security' ); ?></p>
		<?php else : ?>
		<div class="bs-table-wrap"><table class="bs-table"><thead><tr>
			<?php foreach ( array_slice( $columns, 0, 7 ) as $column ) : ?>
			<th scope="col"><?php echo esc_html( $column ); ?></th>
		<?php endforeach; ?>
		<th scope="col"><?php esc_html_e( 'Details', 'webfydev-botsentry-security' ); ?></th></tr></thead><tbody>
			<?php foreach ( array_slice( $rows, 0, 25 ) as $row ) : ?>
				<?php $fields = self::wbss_fields( $row, $settings['ip_storage'] ); ?>
			<tr>
				<?php foreach ( array_slice( $fields, 0, 7 ) as $index => $field ) : ?>
				<td data-label="<?php echo esc_attr( $columns[ $index ] ); ?>"><span class="<?php echo esc_attr( 5 === $index ? 'bs-badge bs-badge-' . $colors[ $row['outcome'] ] : '' ); ?>"><?php echo esc_html( $field ); ?></span></td>
			<?php endforeach; ?>
			<td><button type="button" class="bs-small-button" data-wbss-open><?php esc_html_e( 'Details', 'webfydev-botsentry-security' ); ?></button>
			<dialog aria-label="<?php esc_attr_e( 'Event details', 'webfydev-botsentry-security' ); ?>">
			<button class="bs-outline-button" type="button" data-wbss-close><?php esc_html_e( 'Close', 'webfydev-botsentry-security' ); ?></button>
			<dl>
				<?php foreach ( $fields as $index => $field ) : ?>
				<dt><?php echo esc_html( $columns[ $index ] ); ?></dt>
				<dd><?php if ( 10 === $index && strlen( $field ) > 80 ) : ?>
					<details><summary><?php echo esc_html( wp_html_excerpt( $field, 80, '…' ) ); ?></summary><?php echo esc_html( $field ); ?></details>
				<?php else : ?>
					<?php echo esc_html( $field ); ?>
				<?php endif; ?></dd>
			<?php endforeach; ?>
			</dl>
				<?php if ( 'full' === $settings['ip_storage'] && 'full' === $row['privacy'] && filter_var( $fields[1], FILTER_VALIDATE_IP ) && class_exists( 'Wbss_Ip_Rules' ) && current_user_can( 'manage_options' ) ) : ?>
				<p><?php esc_html_e( 'Review and save this rule in IP Management.', 'webfydev-botsentry-security' ); ?></p>
				<button type="button" class="bs-outline-button" data-ip="<?php echo esc_attr( $fields[1] ); ?>" data-list="allow"><?php esc_html_e( 'Allow this IP', 'webfydev-botsentry-security' ); ?></button>
				<button type="button" class="bs-danger-button" data-ip="<?php echo esc_attr( $fields[1] ); ?>" data-list="block"><?php esc_html_e( 'Block this IP', 'webfydev-botsentry-security' ); ?></button>
			<?php endif; ?>
			</dialog></td></tr>
		<?php endforeach; ?>
		</tbody></table></div>
		<?php endif; ?>
		<?php if ( 26 === count( $rows ) ) : ?>
			<button type="button" class="bs-outline-button" data-before="<?php echo esc_attr( $rows[24]['id'] ); ?>"><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span><?php esc_html_e( 'Older events', 'webfydev-botsentry-security' ); ?></button>
		<?php endif; ?>
		<?php
	}
}
