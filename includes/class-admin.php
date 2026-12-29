<?php
/**
 * WordPress admin panel controller.
 *
 * Registers submenu under WooCommerce / Tools, enqueues scoped CSS/JS assets,
 * adds plugin action links, and renders the read-only-by-default interface.
 *
 * @package OrhanTekten\WCDraftMediaCleaner
 * @author  Orhan Tekten (https://orhantekten.com/)
 * @link    https://github.com/orhantekten/wc-draft-media-cleaner
 */

namespace OrhanTekten\WCDraftMediaCleaner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Admin {

	/**
	 * Admin page slug.
	 */
	const PAGE_SLUG = 'wc-draft-media-cleaner';

	/**
	 * Scanner instance.
	 *
	 * @var Scanner
	 */
	private $scanner;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Hook suffix of our admin screen.
	 *
	 * @var string
	 */
	private $page_hook = '';

	/**
	 * Constructor.
	 *
	 * @param Scanner $scanner Scanner dependency.
	 * @param Logger  $logger  Logger dependency.
	 */
	public function __construct( Scanner $scanner, Logger $logger ) {
		$this->scanner = $scanner;
		$this->logger  = $logger;

		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . WCDMC_BASENAME, array( $this, 'add_plugin_action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'add_plugin_row_meta' ), 10, 2 );
		add_action( 'admin_post_wcdmc_save_settings', array( $this, 'handle_save_settings' ) );
	}

	/**
	 * Register submenu under Tools (consistent with WooCommerce utilities).
	 */
	public function register_menu() {
		$this->page_hook = add_management_page(
			__( 'Draft & Media Cleaner', 'wc-draft-media-cleaner' ),
			__( 'Draft Cleaner', 'wc-draft-media-cleaner' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Add quick Settings / Audit link on the Plugins list table.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function add_plugin_action_links( array $links ) {
		$url = admin_url( 'tools.php?page=' . self::PAGE_SLUG );
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( $url ),
				esc_html__( 'Open Report', 'wc-draft-media-cleaner' )
			)
		);
		return $links;
	}

	/**
	 * Add repository and developer links to the Plugins list row meta.
	 *
	 * @param string[] $links Existing row meta links.
	 * @param string   $file  Plugin basename.
	 * @return string[]
	 */
	public function add_plugin_row_meta( array $links, $file ) {
		if ( WCDMC_BASENAME !== $file ) {
			return $links;
		}

		$links[] = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			esc_url( 'https://github.com/orhantekten/wc-draft-media-cleaner' ),
			esc_html__( 'GitHub Repository', 'wc-draft-media-cleaner' )
		);
		$links[] = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			esc_url( 'https://orhantekten.com/' ),
			esc_html__( 'Developer Website', 'wc-draft-media-cleaner' )
		);

		return $links;
	}

	/**
	 * Enqueue CSS and vanilla ES6+ JavaScript strictly on our own admin page.
	 *
	 * @param string $hook Current admin screen hook suffix.
	 */
	public function enqueue_assets( $hook ) {
		if ( $hook !== $this->page_hook ) {
			return;
		}

		wp_enqueue_style(
			'wcdmc-admin',
			WCDMC_URL . 'assets/css/admin.css',
			array(),
			WCDMC_VERSION
		);

		wp_enqueue_script(
			'wcdmc-admin',
			WCDMC_URL . 'assets/js/admin.js',
			array(),
			WCDMC_VERSION,
			true
		);

		$settings = Plugin::get_settings();
		$keyword  = Plugin::get_confirmation_keyword();

		wp_localize_script(
			'wcdmc-admin',
			'wcdmcConfig',
			array(
				'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
				'nonce'           => wp_create_nonce( 'wcdmc_ajax_nonce' ),
				'confirmKeyword'  => $keyword,
				'batchSize'       => (int) $settings['batch_size'],
				'deleteMode'      => $settings['default_delete_mode'],
				'i18n'            => array(
					'scanning'         => __( 'Running read-only scan...', 'wc-draft-media-cleaner' ),
					'deleting'         => __( 'Please wait, cleanup is in progress...', 'wc-draft-media-cleaner' ),
					'processingBtn'    => __( 'Processing...', 'wc-draft-media-cleaner' ),
					'noSelection'      => __( 'Please select at least one draft product.', 'wc-draft-media-cleaner' ),
					'protectedLabel'   => __( 'Protected', 'wc-draft-media-cleaner' ),
					'deletableLabel'   => __( 'Safe to delete', 'wc-draft-media-cleaner' ),
					'modeTrash'        => __( 'Move products to Trash (images kept)', 'wc-draft-media-cleaner' ),
					'modePermanent'    => __( 'Permanent delete (products + unused images)', 'wc-draft-media-cleaner' ),
					'errorGeneric'     => __( 'An unexpected error occurred. No items were changed.', 'wc-draft-media-cleaner' ),
					'clearLogsConfirm' => __( 'Clear audit log history? This does not affect products or media.', 'wc-draft-media-cleaner' ),
					'noReasons'        => __( 'No external references found.', 'wc-draft-media-cleaner' ),
				),
			)
		);
	}

	/**
	 * Handle settings save via admin-post.php.
	 */
	public function handle_save_settings() {
		if ( ! Plugin::current_user_can_manage() ) {
			wp_die( esc_html__( 'Permission denied.', 'wc-draft-media-cleaner' ) );
		}

		check_admin_referer( 'wcdmc_save_settings_nonce' );

		$batch_size = isset( $_POST['batch_size'] ) ? absint( wp_unslash( $_POST['batch_size'] ) ) : 10;
		$mode       = isset( $_POST['default_delete_mode'] ) ? sanitize_key( wp_unslash( $_POST['default_delete_mode'] ) ) : 'trash';
		$language   = isset( $_POST['plugin_language'] ) ? sanitize_text_field( wp_unslash( $_POST['plugin_language'] ) ) : 'auto';
		$keep_logs  = isset( $_POST['keep_log_entries'] ) ? absint( wp_unslash( $_POST['keep_log_entries'] ) ) : 100;

		$allowed_languages = array( 'auto', 'tr_TR', 'en_US' );

		$settings = array(
			'batch_size'          => max( 1, min( 100, $batch_size ) ),
			'default_delete_mode' => in_array( $mode, array( 'trash', 'permanent' ), true ) ? $mode : 'trash',
			'plugin_language'     => in_array( $language, $allowed_languages, true ) ? $language : 'auto',
			'scan_page_builders'  => isset( $_POST['scan_page_builders'] ) ? 1 : 0,
			'scan_options_table'  => isset( $_POST['scan_options_table'] ) ? 1 : 0,
			'keep_log_entries'    => max( 20, min( 500, $keep_logs ) ),
		);

		update_option( 'wcdmc_settings', $settings, false );
		delete_transient( 'wcdmc_last_scan_report' );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => self::PAGE_SLUG,
					'tab'     => 'settings',
					'updated' => '1',
				),
				admin_url( 'tools.php' )
			)
		);
		exit;
	}

	/**
	 * Render the admin page. First visit ALWAYS runs a read-only dry-run report.
	 */
	public function render_page() {
		if ( ! Plugin::current_user_can_manage() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'wc-draft-media-cleaner' ) );
		}

		$allowed_tabs = array( 'report', 'logs', 'settings' );
		$current_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'report'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $current_tab, $allowed_tabs, true ) ) {
			$current_tab = 'report';
		}

		$settings = Plugin::get_settings();
		$keyword  = Plugin::get_confirmation_keyword();
		$report   = $this->scanner->scan( null, (int) $settings['batch_size'], 0 );
		$logs     = $this->logger->get_all();
		$updated  = isset( $_GET['updated'] ) && '1' === wp_unslash( $_GET['updated'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		require WCDMC_PATH . 'templates/admin-page.php';
		require WCDMC_PATH . 'templates/confirm-modal.php';
	}
}
