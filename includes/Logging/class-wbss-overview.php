<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Wbss_Overview {
	const SCHEMA = 'wbss_overview_schema';

	private static $checked = false;
	private static $result  = 'checked';
	private static $group   = 'other';
	private static $source  = '';

	public static function wbss_table() {
		global $wpdb;
		return $wpdb->prefix . 'wbss_overview';
	}

	public static function wbss_install() {
		global $wpdb;
		if ( '1' === get_option( self::SCHEMA ) ) {
			return;
		}
		$table   = self::wbss_table();
		$charset = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			"CREATE TABLE {$table} (
			day_key date NOT NULL,
			expires date NOT NULL,
			outcome varchar(12) NOT NULL,
			category varchar(24) NOT NULL,
			provider varchar(100) NOT NULL,
			hits bigint(20) unsigned NOT NULL,
			PRIMARY KEY  (day_key,expires,outcome,category,provider),
			KEY expires (expires)
		) {$charset};"
		);
		if ( wbss_table_exists( $table ) ) {
			update_option( self::SCHEMA, '1' );
		}
	}

	public static function wbss_track( $result = 'checked', $category = '', $rule = '' ) {
		if ( ! self::$checked ) {
			self::$checked = true;
			add_action( 'shutdown', array( __CLASS__, 'wbss_flush' ) );
		}
		if ( 'blocked' === self::$result ) {
			return;
		}
		if ( in_array( $result, array( 'blocked', 'limited' ), true ) ) {
			self::$result = 'blocked';
			if ( preg_match( '/^(ai|search):[a-z0-9_-]{1,90}$/iD', $rule ) ) {
				self::$group  = $category;
				self::$source = $rule;
			}
		} elseif ( 'monitored' === $result ) {
			self::$result = 'monitored';
		}
	}

	public static function wbss_flush() {
		global $wpdb;
		$options = Wbss_Settings::get_privacy_settings();
		if ( ! $options['logging_enabled'] || '1' !== get_option( self::SCHEMA ) ) {
			return;
		}
		$today = current_datetime();
		$until = $today->modify( '+' . $options['aggregate_retention_days'] . ' days' );
		$old   = $wpdb->suppress_errors();
		$wpdb->query( $wpdb->prepare( 'INSERT INTO %i (day_key,expires,outcome,category,provider,hits) VALUES (%s,%s,%s,%s,%s,1) ON DUPLICATE KEY UPDATE hits = hits + 1', self::wbss_table(), $today->format( 'Y-m-d' ), $until->format( 'Y-m-d' ), self::$result, self::$group, self::$source ) );
		$wpdb->suppress_errors( $old );
	}

	public static function wbss_prune() {
		global $wpdb;
		$today = current_datetime();
		$days  = Wbss_Settings::get_privacy_settings()['aggregate_retention_days'];
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE expires <= %s OR day_key <= %s LIMIT 1000', self::wbss_table(), $today->format( 'Y-m-d' ), $today->modify( '-' . $days . ' days' )->format( 'Y-m-d' ) ) );
	}

	private static function wbss_protection() {
		$ai       = Wbss_Ai_Crawler_Policies::is_enabled() ? array_intersect_key( Wbss_Ai_Crawler_Policies::get_policies(), array_filter( Wbss_Ai_Crawler_Policies::get_enabled_providers() ) ) : array();
		$search   = Wbss_Search_Engine_Policies::is_enabled() ? array_intersect_key( Wbss_Search_Engine_Policies::get_policies(), array_filter( Wbss_Search_Engine_Policies::get_enabled_providers() ) ) : array();
		$actions  = array_merge( array_values( $ai ), array_values( $search ) );
		$firewall = Wbss_Firewall::wbss_settings();
		$rules    = $firewall['enabled'] ? array_diff( array_intersect_key( $firewall, array_flip( Wbss_Firewall::RULES ) ), array( 'off' ) ) : array();
		$rate     = Wbss_Rate_Limiting_Settings::get_settings();
		$ips      = Wbss_Ip_Rules::count_rules( 'block' );
		$guard    = ! empty( get_option( Wbss_Login_Guard::BRUTE )['enabled'] );
		$trap     = ! empty( get_option( Wbss_Login_Guard::TRAP )['enabled'] );
		$scan     = get_option( Wbss_Malware_Scanner::STATE_OPTION, array() );
		foreach ( Wbss_Custom_User_Agent_Rules::get_rules() as $rule ) {
			if ( ! empty( $rule['enabled'] ) ) {
				$actions[] = $rule['action'];
			}
		}
		$blocking = $ips || $guard || ( $rate['enabled'] && 'enforce' === $rate['mode'] ) || in_array( 'block', $actions, true ) || in_array( 'block', $rules, true );
		$watching = $trap || $rate['enabled'] || $rules || in_array( 'monitor', $actions, true );
		return array(
			'status'   => $blocking ? 'Protecting' : ( $watching ? 'Monitoring' : 'Paused' ),
			'ai'       => count( $ai ),
			'search'   => count( $search ),
			'firewall' => count( $rules ),
			'login'    => $guard || $trap,
			'rate'     => $rate['enabled'],
			'ips'      => $ips,
			'scan'     => empty( $scan['finished'] ) ? '' : wp_date( 'M j, Y', (int) $scan['finished'] ),
		);
	}

	public static function wbss_load() {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['nonce'] ) || ! is_string( $_POST['nonce'] ) || ! check_ajax_referer( 'wbss_overview', 'nonce', false ) ) {
			wp_send_json_error( null, 403 );
		}
		$options = Wbss_Settings::get_privacy_settings();
		$today   = current_datetime();
		$days    = $options['aggregate_retention_days'];
		$hours   = $options['event_retention_hours'];
		$data    = array(
			'protection' => self::wbss_protection(),
			'updated'    => $today->format( 'M j, H:i' ),
			'logging'    => $options['logging_enabled'],
			'hours'      => $hours,
			'days'       => array(),
			'events'     => array(),
		);
		if ( ! $options['logging_enabled'] ) {
			wp_send_json_success( $data );
		}
		if ( '1' !== get_option( self::SCHEMA ) || '1' !== get_option( Wbss_Activity_Log::SCHEMA ) ) {
			wp_send_json_error( null, 503 );
		}
		$daily = array();
		for ( $i = $days - 1; $i >= 0; --$i ) {
			$date                              = $today->modify( "-{$i} days" );
			$daily[ $date->format( 'Y-m-d' ) ] = array(
				'label'     => $date->format( 'M j' ),
				'checked'   => 0,
				'blocked'   => 0,
				'monitored' => 0,
				'groups'    => array_fill( 0, 4, 0 ),
				'sources'   => array(),
			);
		}
		$end  = $today->format( 'Y-m-d' );
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT day_key,outcome,category,provider,hits FROM %i WHERE day_key BETWEEN %s AND %s AND expires > %s', self::wbss_table(), key( $daily ), $end, $end ), ARRAY_A );
		if ( $wpdb->last_error ) {
			wp_send_json_error( null, 503 );
		}
		$catalog = array();
		foreach ( array(
			'ai'     => Wbss_Ai_Crawler_Catalog::get_catalogue(),
			'search' => Wbss_Search_Engine_Catalog::get_catalogue(),
		) as $type => $entries ) {
			foreach ( $entries as $entry ) {
				$catalog[ $type . ':' . $entry['id'] ] = $entry['name'];
			}
		}
		$groups = array(
			'ai'             => 0,
			'search'         => 1,
			'seo-monitoring' => 1,
			'social-preview' => 2,
		);
		foreach ( $rows as $row ) {
			$key                       = $row['day_key'];
			$hits                      = (int) $row['hits'];
			$daily[ $key ]['checked'] += $hits;
			if ( 'monitored' === $row['outcome'] ) {
				$daily[ $key ]['monitored'] += $hits;
			}
			if ( 'blocked' !== $row['outcome'] ) {
				continue;
			}
			$group                              = $groups[ $row['category'] ] ?? 3;
			$daily[ $key ]['blocked']          += $hits;
			$daily[ $key ]['groups'][ $group ] += $hits;
			if ( isset( $catalog[ $row['provider'] ] ) ) {
				$daily[ $key ]['sources'][] = array(
					'name'  => $catalog[ $row['provider'] ],
					'hits'  => $hits,
					'group' => $group,
				);
			}
		}
		$data['days'] = array_values( $daily );
		$now          = time();
		$events       = $wpdb->get_results( $wpdb->prepare( "SELECT logged,provider,path,category,outcome FROM %i WHERE logged > %d AND expires > %d AND outcome IN ('blocked','limited') ORDER BY logged DESC,id DESC LIMIT 5", Wbss_Activity_Log::wbss_table(), Wbss_Settings::wbss_event_cutoff( $now, $hours ), $now ), ARRAY_A );
		if ( $wpdb->last_error ) {
			wp_send_json_error( null, 503 );
		}
		foreach ( $events as $event ) {
			$data['events'][] = array(
				'time'   => wp_date( 'M j, H:i', (int) $event['logged'] ),
				'name'   => $event['provider'],
				'path'   => $event['path'],
				'reason' => 'limited' === $event['outcome'] ? 'Rate-limited' : ucfirst( str_replace( array( '-', '_' ), ' ', $event['category'] ) ) . ' block',
			);
		}
		wp_send_json_success( $data );
	}
}
