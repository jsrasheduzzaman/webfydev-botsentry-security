<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Custom_User_Agent_Rules {

	const OPTION           = 'wbss_custom_user_agent_rules';
	const MAX_RULES        = 100;
	const MAX_NAME_LENGTH  = 100;
	const MAX_VALUE_LENGTH = 256;

	public static function get_protected_tokens() {
		return array( 'googlebot', 'bingbot', 'duckduckbot', 'slurp' );
	}

	public static function get_broad_tokens() {
		return array( 'bot', 'crawler', 'spider', 'mozilla', 'curl', 'wget', 'http' );
	}

	public static function get_match_types() {
		return array( 'contains', 'exact' );
	}

	public static function get_rules() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			return array();
		}

		$rules = array();
		foreach ( $stored as $rule ) {
			if ( is_array( $rule ) && isset( $rule['id'] ) ) {
				$rules[] = $rule;
			}
		}

		return $rules;
	}

	public static function get_rule( $rule_id ) {
		foreach ( self::get_rules() as $rule ) {
			if ( $rule['id'] === $rule_id ) {
				return $rule;
			}
		}

		return null;
	}

	public static function validate_and_sanitize( $input ) {
		$errors = array();

		$name = isset( $input['name'] ) && is_string( $input['name'] ) ? sanitize_text_field( $input['name'] ) : '';
		if ( '' === trim( $name ) ) {
			$errors[] = 'rule_name_required';
		}
		if ( mb_strlen( $name ) > self::MAX_NAME_LENGTH ) {
			$name = mb_substr( $name, 0, self::MAX_NAME_LENGTH );
		}

		$match_type = isset( $input['match_type'] ) && is_string( $input['match_type'] ) ? sanitize_key( $input['match_type'] ) : '';
		if ( ! in_array( $match_type, self::get_match_types(), true ) ) {
			$errors[]   = 'invalid_match_type';
			$match_type = 'contains';
		}

		$value = isset( $input['value'] ) && is_string( $input['value'] ) ? trim( sanitize_text_field( $input['value'] ) ) : '';
		if ( '' === $value ) {
			$errors[] = 'signature_required';
		} elseif ( mb_strlen( $value ) < 3 ) {
			$errors[] = 'signature_too_short';
		} elseif ( mb_strlen( $value ) > self::MAX_VALUE_LENGTH ) {
			$errors[] = 'signature_too_long';
		}
		if ( self::is_broad_signature( $value ) ) {
			$errors[] = 'signature_too_broad';
		}
		if ( '' !== $value && self::mentions_protected_crawler( $value ) ) {
			$errors[] = 'protected_crawler';
		}

		$action = isset( $input['action'] ) && is_string( $input['action'] ) ? sanitize_key( $input['action'] ) : '';
		if ( ! in_array( $action, Wbss_Ai_Crawler_Policies::get_actions(), true ) ) {
			$errors[] = 'invalid_action';
			$action   = 'monitor';
		}

		$note = isset( $input['note'] ) && is_string( $input['note'] ) ? sanitize_textarea_field( $input['note'] ) : '';
		if ( mb_strlen( $note ) > 200 ) {
			$note = mb_substr( $note, 0, 200 );
		}

		return array(
			'rule'   => array(
				'name'       => $name,
				'match_type' => $match_type,
				'value'      => $value,
				'action'     => $action,
				'note'       => $note,
			),
			'errors' => $errors,
		);
	}

	public static function mentions_protected_crawler( $value ) {
		$value = strtolower( $value );
		foreach ( self::get_protected_tokens() as $token ) {
			$token = strtolower( $token );
			if ( false !== strpos( $value, $token ) || false !== strpos( $token, $value ) ) {
				return true;
			}
		}

		return false;
	}

	public static function is_broad_signature( $value ) {
		$value = strtolower( trim( $value ) );
		foreach ( self::get_broad_tokens() as $token ) {
			$pattern = '/^' . preg_quote( $token, '/' ) . '(?:$|[\/\s._-])/';
			if ( 1 === preg_match( $pattern, $value ) ) {
				return true;
			}
		}

		return false;
	}

	public static function add_rule( $fields ) {
		$rules = self::get_rules();
		if ( count( $rules ) >= self::MAX_RULES ) {
			return false;
		}

		$rule            = $fields;
		$rule['id']      = 'wbss_ua_' . strtolower( wp_generate_password( 12, false, false ) );
		$rule['enabled'] = true;
		$rule['created'] = time();

		$rules[] = $rule;
		update_option( self::OPTION, $rules );
		if ( ! in_array( $rule['id'], array_column( self::get_rules(), 'id' ), true ) ) {
			return false;
		}

		return $rule['id'];
	}

	public static function update_rule( $rule_id, $fields ) {
		$rules = self::get_rules();
		foreach ( $rules as $index => $rule ) {
			if ( $rule['id'] === $rule_id ) {
				$rules[ $index ] = array_merge( $rule, $fields );
				update_option( self::OPTION, $rules );
				return get_option( self::OPTION, array() ) === $rules;
			}
		}

		return false;
	}

	public static function set_enabled( $rule_id, $enabled ) {
		$rules = self::get_rules();
		foreach ( $rules as $index => $rule ) {
			if ( $rule['id'] === $rule_id ) {
				$rules[ $index ]['enabled'] = (bool) $enabled;
				update_option( self::OPTION, $rules );
				return true;
			}
		}

		return false;
	}

	public static function delete_rule( $rule_id ) {
		$rules = self::get_rules();
		foreach ( $rules as $index => $rule ) {
			if ( $rule['id'] === $rule_id ) {
				unset( $rules[ $index ] );
				update_option( self::OPTION, array_values( $rules ) );
				return true;
			}
		}

		return false;
	}

	public static function match_user_agent( $user_agent ) {
		if ( ! is_string( $user_agent ) || '' === trim( $user_agent ) ) {
			return null;
		}

		$best       = null;
		$best_score = -1;
		foreach ( self::get_rules() as $rule ) {
			if ( empty( $rule['enabled'] ) || ! isset( $rule['value'] ) || ! is_string( $rule['value'] ) ) {
				continue;
			}
			if ( self::mentions_protected_crawler( $rule['value'] ) ) {
				continue;
			}

			$matched = false;
			$score   = strlen( $rule['value'] );
			if ( isset( $rule['match_type'] ) && 'exact' === $rule['match_type'] ) {
				$matched = 0 === strcasecmp( trim( $user_agent ), trim( $rule['value'] ) );
				$score  += 10000;
			} else {
				$matched = false !== stripos( $user_agent, $rule['value'] );
			}

			if ( $matched && $score > $best_score ) {
				$best       = $rule;
				$best_score = $score;
			}
		}

		return $best;
	}
}
