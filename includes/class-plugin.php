<?php
/**
 * Core plugin orchestrator.
 *
 * Loads translations, checks WooCommerce availability, and registers
 * admin/AJAX components.
 *
 * @package OrhanTekten\WCDraftMediaCleaner
 * @author  Orhan Tekten (https://orhantekten.com/)
 * @link    https://github.com/orhantekten/wc-draft-media-cleaner
 */

namespace OrhanTekten\WCDraftMediaCleaner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Usage detector instance.
	 *
	 * @var Usage_Detector
	 */
	private $usage_detector;

	/**
	 * Scanner instance.
	 *
	 * @var Scanner
	 */
	private $scanner;

	/**
	 * Cleaner instance.
	 *
	 * @var Cleaner
	 */
	private $cleaner;

	/**
	 * Report exporter instance.
	 *
	 * @var Report_Exporter
	 */
	private $exporter;

	/**
	 * Admin controller instance.
	 *
	 * @var Admin|null
	 */
	private $admin = null;

	/**
	 * AJAX handler instance.
	 *
	 * @var Ajax|null
	 */
	private $ajax = null;

	/**
	 * Retrieve singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Cached fallback translation messages for WordPress < 6.5.
	 *
	 * @var array<string, string>|null
	 */
	private static $fallback_messages = null;

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_filter( 'plugin_locale', array( $this, 'filter_plugin_locale' ), 10, 2 );
		add_filter( 'gettext', array( $this, 'filter_gettext_fallback' ), 10, 3 );
		add_action( 'init', array( $this, 'load_textdomain' ) );

		if ( ! $this->is_woocommerce_active() ) {
			add_action( 'admin_notices', array( $this, 'render_woocommerce_notice' ) );
			return;
		}

		$this->logger         = new Logger();
		$this->usage_detector = new Usage_Detector();
		$this->scanner        = new Scanner( $this->usage_detector );
		$this->cleaner        = new Cleaner( $this->scanner, $this->usage_detector, $this->logger );
		$this->exporter       = new Report_Exporter();

		if ( is_admin() ) {
			$this->admin = new Admin( $this->scanner, $this->logger );
			$this->ajax  = new Ajax( $this->scanner, $this->cleaner, $this->logger, $this->exporter );
		}
	}

	/**
	 * Scope custom language preference strictly to this plugin's text domain.
	 *
	 * @param string $locale Default locale resolved by WordPress.
	 * @param string $domain Translation text domain.
	 * @return string
	 */
	public function filter_plugin_locale( $locale, $domain ) {
		if ( WCDMC_TEXT_DOMAIN !== $domain ) {
			return $locale;
		}
		return self::get_effective_locale();
	}

	/**
	 * Fallback gettext loader so bundled .l10n.php catalogs also work on WordPress 6.0–6.4
	 * and when binary .mo files are not compiled.
	 *
	 * @param string $translation Current translated string.
	 * @param string $text        Source string.
	 * @param string $domain      Text domain.
	 * @return string
	 */
	public function filter_gettext_fallback( $translation, $text, $domain ) {
		if ( WCDMC_TEXT_DOMAIN !== $domain ) {
			return $translation;
		}

		$messages = self::get_fallback_messages();
		if ( isset( $messages[ $text ] ) && '' !== $messages[ $text ] ) {
			return $messages[ $text ];
		}

		return $translation;
	}

	/**
	 * Load static translation array for the active effective locale.
	 *
	 * Only reads a fixed allowlisted file inside this plugin's languages directory.
	 *
	 * @return array<string, string>
	 */
	private static function get_fallback_messages() {
		if ( null !== self::$fallback_messages ) {
			return self::$fallback_messages;
		}

		self::$fallback_messages = array();
		$locale                  = self::get_effective_locale();
		$allowed_files           = array(
			'tr_TR' => 'wc-draft-media-cleaner-tr_TR.l10n.php',
			'en_US' => 'wc-draft-media-cleaner-en_US.l10n.php',
		);

		$key = ( 0 === strpos( strtolower( $locale ), 'tr' ) ) ? 'tr_TR' : 'en_US';
		if ( ! isset( $allowed_files[ $key ] ) ) {
			return self::$fallback_messages;
		}

		$catalog_path = WCDMC_PATH . 'languages/' . $allowed_files[ $key ];
		if ( is_readable( $catalog_path ) ) {
			$data = include $catalog_path;
			if ( is_array( $data ) && isset( $data['messages'] ) && is_array( $data['messages'] ) ) {
				self::$fallback_messages = $data['messages'];
			}
		}

		return self::$fallback_messages;
	}

	/**
	 * Load plugin translation files (.l10n.php / .mo).
	 */
	public function load_textdomain() {
		self::$fallback_messages = null;
		unload_textdomain( WCDMC_TEXT_DOMAIN );
		// Required for the built-in Settings language switcher (auto / tr_TR / en_US) and WP 6.0–6.4 installs.
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound
		load_plugin_textdomain(
			WCDMC_TEXT_DOMAIN,
			false,
			dirname( WCDMC_BASENAME ) . '/languages'
		);
	}

	/**
	 * Check whether WooCommerce is active and initialized.
	 *
	 * @return bool
	 */
	public function is_woocommerce_active() {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' );
	}

	/**
	 * Display admin notice when WooCommerce is missing.
	 */
	public function render_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p><strong>%s:</strong> %s</p></div>',
			esc_html__( 'WC Draft Media Cleaner', 'wc-draft-media-cleaner' ),
			esc_html__( 'WooCommerce must be installed and active to use this plugin.', 'wc-draft-media-cleaner' )
		);
	}

	/**
	 * Get sanitized plugin settings merged with safe defaults.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$defaults = array(
			'batch_size'          => 10,
			'default_delete_mode' => 'trash',
			'plugin_language'     => 'auto',
			'scan_page_builders'  => 1,
			'scan_options_table'  => 1,
			'keep_log_entries'    => 100,
		);
		$saved    = get_option( 'wcdmc_settings', array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$allowed_langs                   = array( 'auto', 'tr_TR', 'en_US' );
		$settings                        = wp_parse_args( $saved, $defaults );
		$settings['batch_size']          = max( 1, min( 100, absint( $settings['batch_size'] ) ) );
		$settings['default_delete_mode'] = in_array( $settings['default_delete_mode'], array( 'trash', 'permanent' ), true ) ? $settings['default_delete_mode'] : 'trash';
		$settings['plugin_language']     = in_array( $settings['plugin_language'], $allowed_langs, true ) ? $settings['plugin_language'] : 'auto';
		$settings['scan_page_builders']  = empty( $settings['scan_page_builders'] ) ? 0 : 1;
		$settings['scan_options_table']  = empty( $settings['scan_options_table'] ) ? 0 : 1;
		$settings['keep_log_entries']    = max( 20, min( 500, absint( $settings['keep_log_entries'] ) ) );

		return $settings;
	}

	/**
	 * Resolve the active locale for this plugin (setting override or WordPress site locale).
	 *
	 * @return string
	 */
	public static function get_effective_locale() {
		$settings = self::get_settings();
		if ( 'auto' !== $settings['plugin_language'] ) {
			return $settings['plugin_language'];
		}
		return function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
	}

	/**
	 * Return the required confirmation keyword based on active plugin locale.
	 *
	 * Turkish locales require "SİL"; international/English locales require "DELETE".
	 *
	 * @return string
	 */
	public static function get_confirmation_keyword() {
		$locale = self::get_effective_locale();
		if ( 0 === strpos( strtolower( $locale ), 'tr' ) ) {
			return 'SİL';
		}
		return 'DELETE';
	}

	/**
	 * Check whether the current user has permission to manage cleanup operations.
	 *
	 * @return bool
	 */
	public static function current_user_can_manage() {
		return current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' );
	}
}
