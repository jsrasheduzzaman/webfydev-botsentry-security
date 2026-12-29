<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Robots_Txt_Integration {

	const OPTION = 'wbss_robots_txt_settings';

	public static function init() {
		add_filter( 'robots_txt', array( __CLASS__, 'filter_robots_txt' ), 999, 2 );
	}

	public static function get_defaults() {
		return array(
			'enabled'                  => false,
			'include_ai'               => true,
			'include_search'           => true,
			'include_custom_ua'        => true,
			'include_allow_directives' => false,
		);
	}

	public static function get_settings() {
		$stored = get_option( self::OPTION, array() );
		return self::sanitize_settings( is_array( $stored ) ? $stored : array() );
	}

	public static function sanitize_settings( $input ) {
		$defaults = self::get_defaults();
		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		return array(
			'enabled'                  => ! empty( $input['enabled'] ),
			'include_ai'               => array_key_exists( 'include_ai', $input ) ? ! empty( $input['include_ai'] ) : $defaults['include_ai'],
			'include_search'           => array_key_exists( 'include_search', $input ) ? ! empty( $input['include_search'] ) : $defaults['include_search'],
			'include_custom_ua'        => array_key_exists( 'include_custom_ua', $input ) ? ! empty( $input['include_custom_ua'] ) : $defaults['include_custom_ua'],
			'include_allow_directives' => ! empty( $input['include_allow_directives'] ),
		);
	}

	public static function save_settings( $input ) {
		$clean = self::sanitize_settings( $input );
		update_option( self::OPTION, $clean );
		return $clean;
	}

	public static function is_enabled() {
		$settings = self::get_settings();
		return ! empty( $settings['enabled'] );
	}

	public static function filter_robots_txt( $output, $is_public ) {
		$settings = self::get_settings();
		if ( empty( $settings['enabled'] ) ) {
			return $output;
		}

		if ( '0' === (string) $is_public ) {
			return $output;
		}

		$merged = self::merge_directives( (string) $output, $settings );
		return $merged['output'];
	}

	public static function is_protected_agent( $agent ) {
		$normalized = strtolower( trim( (string) $agent ) );
		if ( '' === $normalized ) {
			return false;
		}

		foreach ( array( 'googlebot', 'bingbot', 'duckduckbot', 'slurp', 'yahoo-slurp' ) as $token ) {
			if ( false !== strpos( $normalized, $token ) ) {
				return true;
			}
		}

		return false;
	}

	public static function collect_directives( $settings = null ) {
		if ( null === $settings ) {
			$settings = self::get_settings();
		} else {
			$settings = self::sanitize_settings( $settings );
		}

		$map           = array();
		$include_allow = ! empty( $settings['include_allow_directives'] );

		if ( ! empty( $settings['include_ai'] ) && class_exists( 'Wbss_Ai_Crawler_Catalog' ) && class_exists( 'Wbss_Ai_Crawler_Policies' ) ) {
			if ( Wbss_Ai_Crawler_Policies::is_enabled() ) {
				foreach ( Wbss_Ai_Crawler_Catalog::get_catalogue() as $provider ) {
					$pid = isset( $provider['id'] ) ? (string) $provider['id'] : '';
					if ( '' === $pid || ! Wbss_Ai_Crawler_Policies::is_provider_enabled( $pid ) ) {
						continue;
					}
					$policy = Wbss_Ai_Crawler_Policies::get_action( $pid );
					if ( 'block' !== $policy && ( 'allow' !== $policy || ! $include_allow ) ) {
						continue;
					}
					$directive  = 'block' === $policy ? 'Disallow' : 'Allow';
					$signatures = isset( $provider['signatures'] ) && is_array( $provider['signatures'] ) ? $provider['signatures'] : array();
					foreach ( $signatures as $sig ) {
						$agent = self::sanitize_agent_token( $sig );
						if ( '' === $agent ) {
							continue;
						}
						if ( 'Disallow' === $directive && self::is_protected_agent( $agent ) ) {
							continue;
						}
						$key         = strtolower( $agent );
						$map[ $key ] = array(
							'agent'     => $agent,
							'directive' => $directive,
							'source'    => 'ai',
						);
					}
				}
			}
		}

		if ( ! empty( $settings['include_search'] ) && class_exists( 'Wbss_Search_Engine_Catalog' ) && class_exists( 'Wbss_Search_Engine_Policies' ) ) {
			if ( Wbss_Search_Engine_Policies::is_enabled() ) {
				foreach ( Wbss_Search_Engine_Catalog::get_catalogue() as $provider ) {
					$pid          = isset( $provider['id'] ) ? (string) $provider['id'] : '';
					$is_protected = ! empty( $provider['protected_core'] );
					if ( '' === $pid ) {
						continue;
					}
					if ( ! $is_protected && ! Wbss_Search_Engine_Policies::is_provider_enabled( $pid ) ) {
						continue;
					}
					$policy = $is_protected ? 'allow' : Wbss_Search_Engine_Policies::get_action( $pid );
					if ( 'block' !== $policy && ( 'allow' !== $policy || ! $include_allow ) ) {
						continue;
					}
					$directive  = ( ! $is_protected && 'block' === $policy ) ? 'Disallow' : 'Allow';
					$signatures = isset( $provider['signatures'] ) && is_array( $provider['signatures'] ) ? $provider['signatures'] : array();
					foreach ( $signatures as $sig ) {
						$agent = self::sanitize_agent_token( $sig );
						if ( '' === $agent ) {
							continue;
						}
						if ( 'Disallow' === $directive && ( $is_protected || self::is_protected_agent( $agent ) ) ) {
							continue;
						}
						$key         = strtolower( $agent );
						$map[ $key ] = array(
							'agent'     => $agent,
							'directive' => $directive,
							'source'    => 'search',
						);
					}
				}
			}
		}

		if ( ! empty( $settings['include_custom_ua'] ) && class_exists( 'Wbss_Custom_User_Agent_Rules' ) ) {
			foreach ( Wbss_Custom_User_Agent_Rules::get_rules() as $rule ) {
				if ( empty( $rule['enabled'] ) || empty( $rule['value'] ) || ! is_string( $rule['value'] ) ) {
					continue;
				}
				if ( Wbss_Custom_User_Agent_Rules::mentions_protected_crawler( $rule['value'] ) ) {
					continue;
				}
				$agent = self::sanitize_agent_token( $rule['value'] );
				if ( '' === $agent || self::is_protected_agent( $agent ) ) {
					continue;
				}
				$action = isset( $rule['action'] ) ? (string) $rule['action'] : 'monitor';
				$key    = strtolower( $agent );
				if ( 'block' === $action ) {
					$map[ $key ] = array(
						'agent'     => $agent,
						'directive' => 'Disallow',
						'source'    => 'custom',
					);
				} elseif ( 'allow' === $action ) {
					if ( $include_allow ) {
						$map[ $key ] = array(
							'agent'     => $agent,
							'directive' => 'Allow',
							'source'    => 'custom',
						);
					} else {
						unset( $map[ $key ] );
					}
				}
			}
		}

		return array_values( $map );
	}

	public static function parse_existing_user_agents( $output ) {
		$found = array();
		$lines = preg_split( '/\r\n|\r|\n/', (string) $output );
		if ( ! is_array( $lines ) ) {
			return $found;
		}

		foreach ( $lines as $line ) {
			$trimmed = trim( $line );
			if ( '' === $trimmed || '#' === $trimmed[0] ) {
				continue;
			}
			if ( preg_match( '/^user-agent\s*:\s*(.+)$/i', $trimmed, $matches ) ) {
				$token = strtolower( trim( preg_replace( '/\s*#.*$/', '', $matches[1] ) ) );
				if ( '' !== $token && '*' !== $token ) {
					$found[ $token ] = true;
				}
			}
		}

		return $found;
	}

	public static function merge_directives( $existing_output, $settings ) {
		$directives       = self::collect_directives( $settings );
		$existing_agents  = self::parse_existing_user_agents( $existing_output );
		$blocks           = array();
		$skipped_existing = array();

		foreach ( $directives as $item ) {
			$key = strtolower( $item['agent'] );
			if ( isset( $existing_agents[ $key ] ) ) {
				$skipped_existing[] = $item['agent'];
				continue;
			}
			$blocks[] = 'User-agent: ' . $item['agent'] . "\n" . $item['directive'] . ': /';
		}

		if ( empty( $blocks ) ) {
			return array(
				'output'           => (string) $existing_output,
				'bot_sentry_block' => '',
				'directive_count'  => 0,
				'skipped_existing' => $skipped_existing,
			);
		}

		$bot_sentry_block = "# BEGIN BotSentry\n" . implode( "\n\n", $blocks ) . "\n# END BotSentry\n";
		$trimmed_existing = rtrim( (string) $existing_output );
		$merged_output    = '' === $trimmed_existing ? $bot_sentry_block : $trimmed_existing . "\n\n" . $bot_sentry_block;

		return array(
			'output'           => $merged_output,
			'bot_sentry_block' => $bot_sentry_block,
			'directive_count'  => count( $blocks ),
			'skipped_existing' => $skipped_existing,
		);
	}

	public static function get_compatibility_status() {
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$physical_file       = file_exists( get_home_path() . 'robots.txt' );
		$blog_public         = '0' !== (string) get_option( 'blog_public', '1' );
		$other_filter_owners = self::detect_other_robots_filters();
		$ai_master           = class_exists( 'Wbss_Ai_Crawler_Policies' ) ? Wbss_Ai_Crawler_Policies::is_enabled() : false;
		$search_master       = class_exists( 'Wbss_Search_Engine_Policies' ) ? Wbss_Search_Engine_Policies::is_enabled() : false;

		return array(
			'physical_file'       => $physical_file,
			'blog_public'         => $blog_public,
			'other_filter_owners' => $other_filter_owners,
			'ai_master'           => $ai_master,
			'search_master'       => $search_master,
		);
	}

	public static function get_preview( $settings = null ) {
		if ( null === $settings ) {
			$settings = self::get_settings();
		} else {
			$settings = self::sanitize_settings( $settings );
		}

		$is_public   = (string) get_option( 'blog_public', '1' );
		$base_output = "User-agent: *\n";
		if ( '0' === $is_public ) {
			$base_output .= "Disallow: /\n";
		} else {
			$site_url     = wp_parse_url( site_url() );
			$path         = ( ! empty( $site_url['path'] ) ) ? $site_url['path'] : '';
			$base_output .= "Disallow: {$path}/wp-admin/\n";
			$base_output .= "Allow: {$path}/wp-admin/admin-ajax.php\n";
		}

		$was_hooked = has_filter( 'robots_txt', array( __CLASS__, 'filter_robots_txt' ) );
		if ( false !== $was_hooked ) {
			remove_filter( 'robots_txt', array( __CLASS__, 'filter_robots_txt' ), 999 );
		}
		$filtered_base = (string) apply_filters( 'robots_txt', $base_output, $is_public );
		if ( false !== $was_hooked ) {
			add_filter( 'robots_txt', array( __CLASS__, 'filter_robots_txt' ), 999, 2 );
		}

		if ( '0' === $is_public || ! $settings['enabled'] ) {
			return array(
				'output'           => $filtered_base,
				'bot_sentry_block' => '',
				'directive_count'  => 0,
				'skipped_existing' => array(),
				'blog_public_zero' => '0' === $is_public,
			);
		}

		$merged                     = self::merge_directives( $filtered_base, $settings );
		$merged['blog_public_zero'] = false;

		return $merged;
	}

	private static function sanitize_agent_token( $raw ) {
		if ( ! is_string( $raw ) ) {
			return '';
		}
		$clean = preg_replace( '/[\r\n\t\x00-\x1F\x7F]+/', ' ', $raw );
		$clean = trim( (string) $clean );
		if ( '' === $clean || strlen( $clean ) > 256 ) {
			return '';
		}
		return $clean;
	}

	private static function detect_other_robots_filters() {
		global $wp_filter;

		$owners = array();
		if ( ! isset( $wp_filter['robots_txt'] ) || ! ( $wp_filter['robots_txt'] instanceof WP_Hook ) ) {
			return $owners;
		}

		foreach ( $wp_filter['robots_txt']->callbacks as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$fn = isset( $callback['function'] ) ? $callback['function'] : null;
				if ( is_array( $fn ) && count( $fn ) === 2 ) {
					$target = is_object( $fn[0] ) ? get_class( $fn[0] ) : (string) $fn[0];
					if ( __CLASS__ === $target ) {
						continue;
					}
					$owners[ $target ] = true;
				} elseif ( is_string( $fn ) ) {
					if ( 0 === strpos( $fn, 'wp_' ) ) {
						continue;
					}
					$owners[ $fn ] = true;
				}
			}
		}

		return array_keys( $owners );
	}
}
