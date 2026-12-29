<?php
/**
 * Lightweight PSR-4 style autoloader following WordPress class filename conventions.
 *
 * Maps OrhanTekten\WCDraftMediaCleaner\Usage_Detector to includes/class-usage-detector.php.
 *
 * @package OrhanTekten\WCDraftMediaCleaner
 * @author  Orhan Tekten (https://orhantekten.com/)
 * @link    https://github.com/orhantekten/wc-draft-media-cleaner
 */

namespace OrhanTekten\WCDraftMediaCleaner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Autoloader {

	/**
	 * Namespace prefix.
	 *
	 * @var string
	 */
	private static $prefix = __NAMESPACE__ . '\\';

	/**
	 * Base includes directory path with trailing slash.
	 *
	 * @var string
	 */
	private static $base_dir = '';

	/**
	 * Register the SPL autoloader.
	 *
	 * @param string $base_dir Absolute path to includes directory.
	 */
	public static function register( $base_dir ) {
		self::$base_dir = trailingslashit( $base_dir );
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Load a class file when it belongs to this plugin's namespace.
	 *
	 * @param string $class Fully-qualified class name.
	 */
	public static function load( $class ) {
		if ( 0 !== strpos( $class, self::$prefix ) ) {
			return;
		}

		$relative = substr( $class, strlen( self::$prefix ) );
		$parts    = explode( '\\', $relative );
		$class_fn = array_pop( $parts );
		$file     = 'class-' . strtolower( str_replace( '_', '-', $class_fn ) ) . '.php';
		$subdir   = ! empty( $parts ) ? strtolower( implode( '/', $parts ) ) . '/' : '';
		$path     = self::$base_dir . $subdir . $file;

		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
}
