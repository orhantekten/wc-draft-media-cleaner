<?php
/**
 * Lightweight audit logger for cleanup and scan events.
 *
 * Stores a bounded ring buffer inside a non-autoloaded WordPress option.
 *
 * @package OrhanTekten\WCDraftMediaCleaner
 * @author  Orhan Tekten (https://orhantekten.com/)
 * @link    https://github.com/orhantekten/wc-draft-media-cleaner
 */

namespace OrhanTekten\WCDraftMediaCleaner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Logger {

	/**
	 * Option name holding log entries.
	 */
	const OPTION_NAME = 'wcdmc_audit_log';

	/**
	 * Append an entry to the audit log.
	 *
	 * @param string $action  Short action identifier.
	 * @param array  $context Non-sensitive metadata payload.
	 */
	public function add( $action, array $context = array() ) {
		$settings = Plugin::get_settings();
		$limit    = absint( $settings['keep_log_entries'] );
		$entries  = $this->get_all();
		$user     = wp_get_current_user();

		$safe_context = array();
		foreach ( $context as $key => $value ) {
			$clean_key = sanitize_key( (string) $key );
			if ( is_array( $value ) ) {
				$safe_context[ $clean_key ] = array_map( 'absint', array_slice( $value, 0, 200 ) );
			} elseif ( is_int( $value ) || is_float( $value ) || is_bool( $value ) ) {
				$safe_context[ $clean_key ] = $value;
			} else {
				$safe_context[ $clean_key ] = sanitize_text_field( (string) $value );
			}
		}

		$entry = array(
			'timestamp' => current_time( 'mysql' ),
			'action'    => sanitize_key( $action ),
			'user_id'   => $user ? absint( $user->ID ) : 0,
			'user'      => $user && $user->user_login ? sanitize_user( $user->user_login ) : 'system',
			'context'   => $safe_context,
		);

		array_unshift( $entries, $entry );
		if ( count( $entries ) > $limit ) {
			$entries = array_slice( $entries, 0, $limit );
		}

		update_option( self::OPTION_NAME, $entries, false );
	}

	/**
	 * Retrieve all stored log entries (newest first).
	 *
	 * @return array
	 */
	public function get_all() {
		$entries = get_option( self::OPTION_NAME, array() );
		return is_array( $entries ) ? $entries : array();
	}

	/**
	 * Clear audit log entries.
	 */
	public function clear() {
		update_option( self::OPTION_NAME, array(), false );
	}
}
