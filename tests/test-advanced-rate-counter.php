<?php
define( 'ABSPATH', __DIR__ );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'DAY_IN_SECONDS', 86400 );

class WP_Error {
	private $code;

	public function __construct( $code, $message ) {
		$this->code = $code;
	}

	public function get_error_code() {
		return $this->code;
	}
}

class Test_Rate_Counter_DB {
	public $prefix = 'wp_';
	public $rows   = array();
	public $last_query = '';
	public $last_args  = array();
	public $last_insert_query = '';

	public function prepare( $query, ...$args ) {
		$this->last_query = $query;
		$this->last_args  = $args;
		return preg_replace_callback(
			'/%([ids])/',
			static function ( $matches ) use ( &$args ) {
				$value = array_shift( $args );
				if ( 'i' === $matches[1] ) {
					return '`' . str_replace( '`', '``', $value ) . '`';
				}
				if ( 'd' === $matches[1] ) {
					return (string) (int) $value;
				}
				return "'" . addslashes( (string) $value ) . "'";
			},
			$query
		);
	}

	public function query( $sql ) {
		if ( false !== strpos( $sql, 'INSERT INTO' ) ) {
			$this->last_insert_query = $sql;
			$args = $this->last_args;
			$key  = $args[1];
			$now  = $args[2];
			$row  = isset( $this->rows[ $key ] ) ? $this->rows[ $key ] : array(
				'window_start'   => $now,
				'hit_count'      => 1,
				'cooldown_until' => 0,
			);
			if ( isset( $this->rows[ $key ] ) ) {
				$active_cooldown = $row['cooldown_until'] > $args[3];
				if ( ! $active_cooldown ) {
					if ( $row['cooldown_until'] > 0 || $row['window_start'] <= $args[4] ) {
						$row['hit_count']    = 1;
						$row['window_start'] = $now;
					} else {
						++$row['hit_count'];
					}
					$row['cooldown_until'] = 0;
				}
			}
			$this->rows[ $key ] = $row;
			return 1;
		}
		if ( false !== strpos( $sql, 'UPDATE' ) ) {
			$args = $this->last_args;
			$key  = $args[2];
			if ( isset( $this->rows[ $key ] ) && $this->rows[ $key ]['cooldown_until'] <= $args[3] && $this->rows[ $key ]['hit_count'] > $args[4] ) {
				$this->rows[ $key ]['cooldown_until'] = $args[1];
				return 1;
			}
			return 0;
		}
		return 1;
	}

	public function get_row( $sql, $format ) {
		$key = $this->last_args[1];
		return isset( $this->rows[ $key ] ) ? $this->rows[ $key ] : null;
	}

	public function get_var( $sql ) {
		$key = $this->last_args[1];
		if ( ! isset( $this->rows[ $key ] ) ) {
			return null;
		}
		if ( false !== strpos( $this->last_query, 'SELECT cooldown_until' ) ) {
			return $this->rows[ $key ]['cooldown_until'];
		}
		return $this->rows[ $key ]['hit_count'];
	}
}

function __( $message ) {
	return $message;
}
function wp_rand( $minimum, $maximum ) {
	return $maximum;
}
function wp_salt( $scheme ) {
	return 'test-counter-salt';
}

$wpdb = new Test_Rate_Counter_DB();
require_once dirname( __DIR__ ) . '/includes/Policies/class-wbss-rate-limiting-counter-store.php';

function counter_expect( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$result = null;
for ( $index = 0; $index < 12; ++$index ) {
	$result = Wbss_Rate_Limiting_Counter_Store::record_advanced_hit( '198.51.100.23', 'global', 60, 10, 1, 30 );
}
counter_expect( is_array( $result ) && ! empty( $result['limited'] ), 'Requests above max plus burst should trigger the limit.' );
counter_expect( $result['count'] === 12 && $result['cooldown_until'] > time(), 'Exceeding the threshold should start an atomic cooldown.' );
counter_expect( false !== strpos( $wpdb->last_insert_query, 'ON DUPLICATE KEY UPDATE' ), 'Counter writes must use the concurrency-safe upsert.' );

$during_cooldown = Wbss_Rate_Limiting_Counter_Store::record_advanced_hit( '198.51.100.23', 'global', 60, 10, 1, 30 );
counter_expect( $during_cooldown['count'] === 12 && $during_cooldown['limited'], 'Requests during cooldown must remain limited without growing the counter.' );

$separate_bucket = Wbss_Rate_Limiting_Counter_Store::record_advanced_hit( '198.51.100.23', 'route:login', 60, 10, 1, 30 );
counter_expect( $separate_bucket['count'] === 1 && ! $separate_bucket['limited'], 'Independent policy buckets must not share counters.' );

$invalid = Wbss_Rate_Limiting_Counter_Store::record_advanced_hit( 'not-an-ip', 'global', 60, 10, 1, 30 );
counter_expect( $invalid instanceof WP_Error && 'invalid_counter_key' === $invalid->get_error_code(), 'Invalid IP keys must be rejected.' );
$invalid = Wbss_Rate_Limiting_Counter_Store::record_advanced_hit( '2001:db8::1', 'global', 9, 10, 1, 30 );
counter_expect( $invalid instanceof WP_Error && 'invalid_counter_limits' === $invalid->get_error_code(), 'Out-of-range counter windows must be rejected.' );

echo "Advanced rate-limit counter tests passed.\n";
