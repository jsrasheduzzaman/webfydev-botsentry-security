<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Ip_Rules {

	const MAX_RULES       = 500;
	const MAX_NOTE_LENGTH = 200;
	const PRO_API_VERSION = 2;

	public static function get_list_options() {
		return array(
			'allow' => 'wbss_ip_allow_list',
			'block' => 'wbss_ip_block_list',
		);
	}

	public static function validate_ip( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}

		$ip = trim( sanitize_text_field( $value ) );
		$ip = strtok( $ip, '%' );
		$ip = strtolower( $ip );

		if ( '' === $ip || ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return '';
		}

		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$binary = inet_pton( $ip );
			if ( false !== $binary ) {
				$ip = inet_ntop( $binary );
			}
		}

		return $ip;
	}

	private static function get_stored_rules( $type ) {
		$options = self::get_list_options();
		if ( ! isset( $options[ $type ] ) ) {
			return array();
		}

		$stored = get_option( $options[ $type ], array() );
		if ( ! is_array( $stored ) ) {
			return array();
		}

		$rules = array();
		foreach ( $stored as $rule ) {
			if ( is_array( $rule ) && isset( $rule['id'], $rule['ip'] ) && is_string( $rule['id'] ) && is_string( $rule['ip'] ) ) {
				$rules[] = $rule;
			}
		}

		return $rules;
	}

	private static function get_expiry( $rule ) {
		if ( ! array_key_exists( 'expires', $rule ) ) {
			return 0;
		}

		if ( is_int( $rule['expires'] ) ) {
			return max( 0, $rule['expires'] );
		}

		if ( is_string( $rule['expires'] ) && preg_match( '/^\d{1,10}$/D', $rule['expires'] ) ) {
			return (int) $rule['expires'];
		}

		return null;
	}

	private static function normalize_expiration( $expires_at ) {
		if ( is_string( $expires_at ) && preg_match( '/^\d{1,10}$/D', $expires_at ) ) {
			$expires_at = (int) $expires_at;
		}
		if ( ! is_int( $expires_at ) || $expires_at < 0 ) {
			return null;
		}
		return $expires_at;
	}

	private static function normalize_note( $note ) {
		$note = is_string( $note ) ? sanitize_textarea_field( $note ) : '';
		if ( mb_strlen( $note ) > self::MAX_NOTE_LENGTH ) {
			$note = mb_substr( $note, 0, self::MAX_NOTE_LENGTH );
		}
		return $note;
	}

	public static function get_rules( $type, $include_expired = false ) {
		$options = self::get_list_options();
		if ( ! isset( $options[ $type ] ) ) {
			return array();
		}

		$now   = time();
		$rules = array();
		foreach ( self::get_stored_rules( $type ) as $rule ) {
			$expires = self::get_expiry( $rule );
			if ( null === $expires || ( ! $include_expired && $expires > 0 && $expires <= $now ) ) {
				continue;
			}

			$rules[] = $rule;
		}

		return $rules;
	}

	public static function count_rules( $type ) {
		return count( self::get_rules( $type ) );
	}

	public static function add_rule( $type, $ip, $note, $expires_at = 0, $source = 'manual' ) {
		$options = self::get_list_options();
		if ( ! isset( $options[ $type ] ) ) {
			return array(
				'success' => false,
				'error'   => 'invalid_list_type',
			);
		}

		$expires_at = self::normalize_expiration( $expires_at );
		if ( null === $expires_at || ( $expires_at > 0 && $expires_at <= time() ) ) {
			return array(
				'success' => false,
				'error'   => 'invalid_expiration',
			);
		}
		if ( ! in_array( $source, array( 'manual', 'automatic' ), true ) ) {
			return array(
				'success' => false,
				'error'   => 'invalid_source',
			);
		}

		$ip = self::validate_ip( $ip );
		if ( '' === $ip ) {
			return array(
				'success' => false,
				'error'   => 'invalid_ip',
			);
		}

		$note = self::normalize_note( $note );

		$rules = self::get_stored_rules( $type );
		$now   = time();
		foreach ( $rules as $index => $stored_rule ) {
			$expires = self::get_expiry( $stored_rule );
			if ( null !== $expires && $expires > 0 && $expires <= $now && self::validate_ip( $stored_rule['ip'] ) === $ip ) {
				unset( $rules[ $index ] );
				continue;
			}
		}
		$rules = array_values( $rules );

		foreach ( self::get_rules( $type ) as $rule ) {
			if ( self::validate_ip( $rule['ip'] ) === $ip ) {
				return array(
					'success' => false,
					'error'   => 'duplicate_ip',
				);
			}
		}

		if ( count( $rules ) >= self::MAX_RULES ) {
			$expired = array();
			foreach ( $rules as $index => $stored_rule ) {
				$expiry = self::get_expiry( $stored_rule );
				if ( null !== $expiry && $expiry > 0 && $expiry <= $now ) {
					$expired[ $index ] = isset( $stored_rule['created'] ) && is_numeric( $stored_rule['created'] ) ? (int) $stored_rule['created'] : 0;
				}
			}
			asort( $expired );
			foreach ( array_keys( $expired ) as $index ) {
				unset( $rules[ $index ] );
				if ( count( $rules ) < self::MAX_RULES ) {
					break;
				}
			}
			$rules = array_values( $rules );
		}

		if ( count( $rules ) >= self::MAX_RULES ) {
			return array(
				'success' => false,
				'error'   => 'rule_limit_reached',
			);
		}

		$rule = array(
			'id'      => 'wbss_ip_' . strtolower( wp_generate_password( 12, false, false ) ),
			'ip'      => $ip,
			'note'    => $note,
			'created' => time(),
		);
		if ( $expires_at > 0 ) {
			$rule['expires'] = $expires_at;
		}
		if ( 'manual' !== $source ) {
			$rule['source'] = $source;
		}

		$rules[] = $rule;
		update_option( $options[ $type ], $rules );

		if ( ! in_array( $rule['id'], array_column( self::get_rules( $type, true ), 'id' ), true ) ) {
			return array(
				'success' => false,
				'error'   => 'save_failed',
			);
		}

		return array(
			'success' => true,
			'rule'    => $rule,
		);
	}

	public static function update_rule( $type, $rule_id, $new_type, $ip, $note, $expires_at = 0, $source = 'manual' ) {
		$options = self::get_list_options();
		if ( ! is_string( $type ) || ! is_string( $new_type ) || ! isset( $options[ $type ], $options[ $new_type ] ) ) {
			return array(
				'success' => false,
				'error'   => 'invalid_list_type',
			);
		}
		if ( ! is_string( $rule_id ) || '' === $rule_id ) {
			return array(
				'success' => false,
				'error'   => 'rule_not_found',
			);
		}

		$expires_at = self::normalize_expiration( $expires_at );
		if ( null === $expires_at || ( $expires_at > 0 && $expires_at <= time() ) ) {
			return array(
				'success' => false,
				'error'   => 'invalid_expiration',
			);
		}
		if ( ! in_array( $source, array( 'manual', 'automatic' ), true ) ) {
			return array(
				'success' => false,
				'error'   => 'invalid_source',
			);
		}

		$ip = self::validate_ip( $ip );
		if ( '' === $ip ) {
			return array(
				'success' => false,
				'error'   => 'invalid_ip',
			);
		}

		$note       = self::normalize_note( $note );
		$rules      = self::get_stored_rules( $type );
		$index = null;
		if ( $type !== $new_type ) {
			foreach ( self::get_stored_rules( $new_type ) as $target_rule ) {
				if ( $target_rule['id'] === $rule_id ) {
					return array(
						'success' => false,
						'error'   => 'duplicate_rule_id',
					);
				}
			}
		}
		foreach ( $rules as $rule_index => $rule ) {
			if ( $rule['id'] === $rule_id ) {
				$index = $rule_index;
				break;
			}
		}
		if ( null === $index ) {
			return array(
				'success' => false,
				'error'   => 'rule_not_found',
			);
		}

		foreach ( self::get_rules( $new_type ) as $existing_rule ) {
			if ( $existing_rule['id'] !== $rule_id && self::validate_ip( $existing_rule['ip'] ) === $ip ) {
				return array(
					'success' => false,
					'error'   => 'duplicate_ip',
				);
			}
		}

		$rule         = $rules[ $index ];
		$rule['ip']   = $ip;
		$rule['note'] = $note;
		if ( $expires_at > 0 ) {
			$rule['expires'] = $expires_at;
		} else {
			unset( $rule['expires'] );
		}
		if ( 'automatic' === $source ) {
			$rule['source'] = $source;
		} else {
			unset( $rule['source'] );
		}

		if ( $type === $new_type ) {
			$rules[ $index ] = $rule;
			update_option( $options[ $type ], array_values( $rules ) );
		} else {
			$target_rules = self::get_stored_rules( $new_type );
			if ( count( self::get_rules( $new_type ) ) >= self::MAX_RULES ) {
				return array(
					'success' => false,
					'error'   => 'rule_limit_reached',
				);
			}

			if ( count( $target_rules ) >= self::MAX_RULES ) {
				$expired = array();
				foreach ( $target_rules as $target_index => $stored_rule ) {
					$expiry = self::get_expiry( $stored_rule );
					if ( null !== $expiry && $expiry > 0 && $expiry <= time() ) {
						$expired[ $target_index ] = isset( $stored_rule['created'] ) && is_numeric( $stored_rule['created'] ) ? (int) $stored_rule['created'] : 0;
					}
				}
				asort( $expired );
				foreach ( array_keys( $expired ) as $target_index ) {
					unset( $target_rules[ $target_index ] );
					if ( count( $target_rules ) < self::MAX_RULES ) {
						break;
					}
				}
				$target_rules = array_values( $target_rules );
			}
			if ( count( $target_rules ) >= self::MAX_RULES ) {
				return array(
					'success' => false,
					'error'   => 'rule_limit_reached',
				);
			}

			$target_rules[] = $rule;
			update_option( $options[ $new_type ], $target_rules );
			$target_saved = false;
			foreach ( self::get_stored_rules( $new_type ) as $saved_rule ) {
				if ( $saved_rule['id'] === $rule_id ) {
					$target_saved = $saved_rule['ip'] === $ip && $saved_rule['note'] === $note && self::get_expiry( $saved_rule ) === $expires_at;
					break;
				}
			}
			if ( ! $target_saved ) {
				$rollback = array_values(
					array_filter(
						self::get_stored_rules( $new_type ),
						static function ( $target_rule ) use ( $rule_id ) {
							return $target_rule['id'] !== $rule_id;
						}
					)
				);
				update_option( $options[ $new_type ], $rollback );
				foreach ( self::get_stored_rules( $new_type ) as $rollback_rule ) {
					if ( $rollback_rule['id'] === $rule_id ) {
						return array(
							'success' => false,
							'error'   => 'partial_update',
						);
					}
				}
				return array(
					'success' => false,
					'error'   => 'save_failed',
				);
			}

			unset( $rules[ $index ] );
			update_option( $options[ $type ], array_values( $rules ) );
			foreach ( self::get_stored_rules( $type ) as $saved_rule ) {
				if ( $saved_rule['id'] === $rule_id ) {
					$rollback = array_values(
						array_filter(
							self::get_stored_rules( $new_type ),
							static function ( $target_rule ) use ( $rule_id ) {
								return $target_rule['id'] !== $rule_id;
							}
						)
					);
					update_option( $options[ $new_type ], $rollback );
					foreach ( self::get_stored_rules( $new_type ) as $rollback_rule ) {
						if ( $rollback_rule['id'] === $rule_id ) {
							return array(
								'success' => false,
								'error'   => 'partial_update',
							);
						}
					}
					return array(
						'success' => false,
						'error'   => 'save_failed',
					);
				}
			}
		}

		foreach ( self::get_stored_rules( $new_type ) as $saved_rule ) {
			if ( $saved_rule['id'] === $rule_id && $saved_rule['ip'] === $ip && $saved_rule['note'] === $note && self::get_expiry( $saved_rule ) === $expires_at ) {
				return array(
					'success' => true,
					'rule'    => $saved_rule,
				);
			}
		}

		return array(
			'success' => false,
			'error'   => 'save_failed',
		);
	}

	public static function delete_rule( $type, $rule_id, $include_expired = false ) {
		$options = self::get_list_options();
		if ( ! isset( $options[ $type ] ) ) {
			return false;
		}

		$rules = self::get_stored_rules( $type );
		foreach ( $rules as $index => $rule ) {
			$expires = self::get_expiry( $rule );
			if ( ! $include_expired && null !== $expires && $expires > 0 && $expires <= time() ) {
				continue;
			}
			if ( $rule['id'] === $rule_id ) {
				unset( $rules[ $index ] );
				update_option( $options[ $type ], array_values( $rules ) );
				return true;
			}
		}

		return false;
	}

	public static function is_listed( $type, $ip ) {
		$ip = self::validate_ip( $ip );
		if ( '' === $ip ) {
			return false;
		}

		foreach ( self::get_rules( $type ) as $rule ) {
			if ( $rule['ip'] === $ip ) {
				return true;
			}
		}

		return false;
	}
}
